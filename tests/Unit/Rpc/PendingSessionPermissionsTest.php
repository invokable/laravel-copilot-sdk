<?php

declare(strict_types=1);

use Revolt\EventLoop;
use Revolution\Copilot\Contracts\Transport;
use Revolution\Copilot\Enums\PermissionMode;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\JsonRpc\JsonRpcMessage;
use Revolution\Copilot\Rpc\PendingPermissions;
use Revolution\Copilot\Rpc\PendingPermissionsPaths;
use Revolution\Copilot\Rpc\PendingPermissionsUrls;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Types\Rpc\AuthorityGrant;
use Revolution\Copilot\Types\Rpc\AuthorityGrantsUpdate;
use Revolution\Copilot\Types\Rpc\DelegatedUserMessagesUpdate;
use Revolution\Copilot\Types\Rpc\GrantCaveats;
use Revolution\Copilot\Types\Rpc\GrantEffect;
use Revolution\Copilot\Types\Rpc\GrantMatcher;
use Revolution\Copilot\Types\Rpc\PendingPermissionRequestList;
use Revolution\Copilot\Types\Rpc\PermissionDecisionRequest;
use Revolution\Copilot\Types\Rpc\PermissionPathsAddParams;
use Revolution\Copilot\Types\Rpc\PermissionPathsAllowedCheckResult;
use Revolution\Copilot\Types\Rpc\PermissionPathsList;
use Revolution\Copilot\Types\Rpc\PermissionPathsUpdatePrimaryParams;
use Revolution\Copilot\Types\Rpc\PermissionPathsWorkspaceCheckResult;
use Revolution\Copilot\Types\Rpc\PermissionPromptShownNotification;
use Revolution\Copilot\Types\Rpc\PermissionRequestResult;
use Revolution\Copilot\Types\Rpc\PermissionsCapabilities;
use Revolution\Copilot\Types\Rpc\PermissionsClearResumeEscalationResult;
use Revolution\Copilot\Types\Rpc\PermissionsConfigureParams;
use Revolution\Copilot\Types\Rpc\PermissionsConfigureResult;
use Revolution\Copilot\Types\Rpc\PermissionsGetModeResult;
use Revolution\Copilot\Types\Rpc\PermissionsModifyRulesParams;
use Revolution\Copilot\Types\Rpc\PermissionsModifyRulesResult;
use Revolution\Copilot\Types\Rpc\PermissionsNotifyPromptShownResult;
use Revolution\Copilot\Types\Rpc\PermissionsPathsAddResult;
use Revolution\Copilot\Types\Rpc\PermissionsPathsUpdatePrimaryResult;
use Revolution\Copilot\Types\Rpc\PermissionsResetSessionApprovalsResult;
use Revolution\Copilot\Types\Rpc\PermissionsSetApproveAllRequest;
use Revolution\Copilot\Types\Rpc\PermissionsSetApproveAllResult;
use Revolution\Copilot\Types\Rpc\PermissionsSetModeRequest;
use Revolution\Copilot\Types\Rpc\PermissionsSetModeResult;
use Revolution\Copilot\Types\Rpc\PermissionsSetRequiredRequest;
use Revolution\Copilot\Types\Rpc\PermissionsSetRequiredResult;
use Revolution\Copilot\Types\Rpc\PermissionsUrlsSetUnrestrictedModeResult;
use Revolution\Copilot\Types\Rpc\PermissionUrlsSetUnrestrictedModeParams;
use Revolution\Copilot\Types\Rpc\SessionPermissionsCheckSamplingApprovalRequest;
use Revolution\Copilot\Types\Rpc\SessionPermissionsCheckSamplingApprovalResult;
use Revolution\Copilot\Types\Rpc\SessionPermissionsGetAllowAllResult;
use Revolution\Copilot\Types\Rpc\SessionPermissionsManagedReviewRequiredRequest;
use Revolution\Copilot\Types\Rpc\SessionPermissionsNotifyPendingPromptShownRequest;

/**
 * Build a started JsonRpcClient backed by a mock transport.
 * Captured outgoing messages are appended to $sentMessages.
 * Each request automatically receives a successful {"success":true} response.
 */
function makePermissionsClient(array &$sentMessages): JsonRpcClient
{
    $handler = null;

    $transport = Mockery::mock(Transport::class);
    $transport->shouldReceive('onReceive')->andReturnUsing(function ($callback) use (&$handler) {
        $handler = $callback;
    });
    $transport->shouldReceive('start')->once();
    $transport->shouldReceive('send')->andReturnUsing(function ($message) use (&$sentMessages, &$handler) {
        $sentMessages[] = $message;
        if (preg_match('/\{.*\}/s', $message, $matches)) {
            $request = json_decode($matches[0], true);
            if (isset($request['id'])) {
                $result = match ($request['method']) {
                    'session.permissions.pendingRequests' => ['items' => []],
                    'session.permissions.paths.list' => ['directories' => ['/workspace'], 'primary' => '/workspace'],
                    'session.permissions.paths.isPathWithinAllowedDirectories', 'session.permissions.paths.isPathWithinWorkspace' => ['allowed' => true],
                    'session.permissions.setMode' => ['success' => true, 'mode' => 'allow-all'],
                    'session.permissions.getMode' => ['mode' => 'manual'],
                    'session.permissions.getCapabilities' => ['assistedApproval' => true, 'bypassPermissions' => false, 'delegatedUserMessages' => true, 'boundTargets' => true, 'authorityGrants' => true],
                    'session.permissions.getAllowAll' => [
                        'active' => true,
                        'autoApproval' => true,
                        'storedAutoApproval' => false,
                        'runtimeOverride' => true,
                        'baseline' => ['tools' => false, 'paths' => true, 'urls' => false],
                    ],
                    'session.permissions.getRequired' => false,
                    'session.permissions.managedReviewRequired' => true,
                    'session.permissions.checkSamplingApproval' => ['approved' => $request['params']['serverName'] === 'approved-server'],
                    'session.permissions.notifyPendingPromptShown' => ['success' => $request['params']['requestId'] !== 'missing'],
                    default => ['success' => true],
                };
                $response = JsonRpcMessage::response($request['id'], $result);
                EventLoop::queue(function () use (&$handler, $response) {
                    if ($handler !== null) {
                        ($handler)($response->toJson());
                    }
                });
            }
        }
    });

    $client = new JsonRpcClient($transport);
    $client->start();

    return $client;
}

/**
 * Extract and decode the JSON payload from a Content-Length framed message.
 */
function decodePermissionsJsonMessage(string $message): array
{
    preg_match('/\{.*\}/s', $message, $matches);

    return json_decode($matches[0], true);
}

describe('PendingSessionPermissions', function () {
    it('sends correct method name for handlePendingPermissionRequest', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $pending = new PendingPermissions($client, 'session-abc');
        $pending->handlePendingPermissionRequest(new PermissionDecisionRequest(
            requestId: 'req-1',
            result: ['kind' => 'approve-once'],
        ));

        expect($sentMessages)->toHaveCount(1)
            ->and($sentMessages[0])->toContain('"method":"session.permissions.handlePendingPermissionRequest"');
    });

    it('injects sessionId into request params', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $pending = new PendingPermissions($client, 'session-abc');
        $pending->handlePendingPermissionRequest(new PermissionDecisionRequest(
            requestId: 'req-1',
            result: ['kind' => 'approve-once'],
        ));

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($decoded['params']['sessionId'])->toBe('session-abc');
    });

    it('includes requestId and result in request params', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $pending = new PendingPermissions($client, 'session-abc');
        $pending->handlePendingPermissionRequest(new PermissionDecisionRequest(
            requestId: 'perm-req-42',
            result: ['kind' => 'reject'],
        ));

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($decoded['params']['requestId'])->toBe('perm-req-42')
            ->and($decoded['params']['result'])->toBe(['kind' => 'reject']);
    });

    it('maps the response to PermissionRequestResult', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $pending = new PendingPermissions($client, 'session-abc');
        $result = $pending->handlePendingPermissionRequest(new PermissionDecisionRequest(
            requestId: 'req-1',
            result: ['kind' => 'approve-once'],
        ));

        expect($result)->toBeInstanceOf(PermissionRequestResult::class)
            ->and($result->success)->toBeTrue();
    });

    it('accepts array params instead of class instance', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $pending = new PendingPermissions($client, 'session-xyz');
        $result = $pending->handlePendingPermissionRequest([
            'requestId' => 'req-array',
            'result' => ['kind' => 'approve-once'],
        ]);

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionRequestResult::class)
            ->and($decoded['params']['sessionId'])->toBe('session-xyz')
            ->and($decoded['params']['requestId'])->toBe('req-array');
    });

    it('setApproveAll sends correct method and returns result', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $pending = new PendingPermissions($client, 'session-abc');
        $result = $pending->setApproveAll(new PermissionsSetApproveAllRequest(enabled: true));

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionsSetApproveAllResult::class)
            ->and($decoded['method'])->toBe('session.permissions.setApproveAll')
            ->and($decoded['params']['sessionId'])->toBe('session-abc')
            ->and($decoded['params']['enabled'])->toBeTrue();
    });

    it('setApproveAll accepts array params', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $pending = new PendingPermissions($client, 'session-abc');
        $result = $pending->setApproveAll(['enabled' => false]);

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionsSetApproveAllResult::class)
            ->and($decoded['params']['enabled'])->toBeFalse();
    });

    it('setMode sends correct method and returns result', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $pending = new PendingPermissions($client, 'session-abc');
        $result = $pending->setMode(new PermissionsSetModeRequest(mode: PermissionMode::AllowAll));

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionsSetModeResult::class)
            ->and($result->mode)->toBe(PermissionMode::AllowAll)
            ->and($decoded['method'])->toBe('session.permissions.setMode')
            ->and($decoded['params']['sessionId'])->toBe('session-abc')
            ->and($decoded['params']['mode'])->toBe('allow-all');
    });

    it('setMode accepts array params', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $pending = new PendingPermissions($client, 'session-abc');
        $result = $pending->setMode(['mode' => 'assisted']);

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionsSetModeResult::class)
            ->and($decoded['params']['mode'])->toBe('assisted');
    });

    it('getMode sends correct method and maps result', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $pending = new PendingPermissions($client, 'session-abc');
        $result = $pending->getMode();

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionsGetModeResult::class)
            ->and($result->mode)->toBe(PermissionMode::Manual)
            ->and($decoded['method'])->toBe('session.permissions.getMode')
            ->and($decoded['params']['sessionId'])->toBe('session-abc');
    });

    it('getCapabilities sends correct method and maps result', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $pending = new PendingPermissions($client, 'session-abc');
        $result = $pending->getCapabilities();

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionsCapabilities::class)
            ->and($result->assistedApproval)->toBeTrue()
            ->and($result->bypassPermissions)->toBeFalse()
            ->and($result->delegatedUserMessages)->toBeTrue()
            ->and($result->boundTargets)->toBeTrue()
            ->and($result->authorityGrants)->toBeTrue()
            ->and($decoded['method'])->toBe('session.permissions.getCapabilities')
            ->and($decoded['params']['sessionId'])->toBe('session-abc');
    });

    it('reads allow-all state and its launch baseline', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $result = (new PendingPermissions($client, 'session-abc'))->getAllowAll();
        $decoded = decodePermissionsJsonMessage($sentMessages[0]);

        expect($result)->toBeInstanceOf(SessionPermissionsGetAllowAllResult::class)
            ->and($result->active)->toBeTrue()
            ->and($result->autoApproval)->toBeTrue()
            ->and($result->storedAutoApproval)->toBeFalse()
            ->and($result->runtimeOverride)->toBeTrue()
            ->and($result->baseline->toArray())->toBe(['tools' => false, 'paths' => true, 'urls' => false]);

        expect($decoded['method'])->toBe('session.permissions.getAllowAll')
            ->and($decoded['params'])->toBe(['sessionId' => 'session-abc']);
    });

    it('reads whether permission events are required as a boolean', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $result = (new PendingPermissions($client, 'session-abc'))->getRequired();
        $decoded = decodePermissionsJsonMessage($sentMessages[0]);

        expect($result)->toBeFalse();

        expect($decoded['method'])->toBe('session.permissions.getRequired')
            ->and($decoded['params'])->toBe(['sessionId' => 'session-abc']);
    });

    it('checks managed review requirements for the supplied permission request', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);
        $pending = new PendingPermissions($client, 'session-abc');

        $request = ['kind' => 'tool', 'toolName' => 'bash'];
        $typedResult = $pending->managedReviewRequired(new SessionPermissionsManagedReviewRequiredRequest(
            request: $request,
        ));
        $arrayResult = $pending->managedReviewRequired([
            'request' => $request,
        ]);
        $typedDecoded = decodePermissionsJsonMessage($sentMessages[0]);
        $arrayDecoded = decodePermissionsJsonMessage($sentMessages[1]);

        expect($typedResult)->toBeTrue()
            ->and($arrayResult)->toBeTrue();

        expect($typedDecoded['method'])->toBe('session.permissions.managedReviewRequired')
            ->and($typedDecoded['params'])->toBe([
                'request' => $request,
                'sessionId' => 'session-abc',
            ]);

        expect($arrayDecoded['method'])->toBe('session.permissions.managedReviewRequired')
            ->and($arrayDecoded['params'])->toBe([
                'request' => $request,
                'sessionId' => 'session-abc',
            ]);
    });

    it('checks standing sampling approval with typed and array parameters', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);
        $pending = (new SessionRpc($client, 'session-abc'))->permissions();

        $approved = $pending->checkSamplingApproval(new SessionPermissionsCheckSamplingApprovalRequest(
            serverName: 'approved-server',
        ));
        $denied = $pending->checkSamplingApproval([
            'serverName' => 'other-server',
            'sessionId' => 'other-session',
        ]);
        $typedDecoded = decodePermissionsJsonMessage($sentMessages[0]);
        $arrayDecoded = decodePermissionsJsonMessage($sentMessages[1]);

        expect($approved)->toBeInstanceOf(SessionPermissionsCheckSamplingApprovalResult::class)
            ->and($approved->approved)->toBeTrue()
            ->and($denied)->toBeInstanceOf(SessionPermissionsCheckSamplingApprovalResult::class)
            ->and($denied->approved)->toBeFalse();

        expect($typedDecoded['method'])->toBe('session.permissions.checkSamplingApproval')
            ->and($typedDecoded['params'])->toBe(['serverName' => 'approved-server', 'sessionId' => 'session-abc']);
        expect($arrayDecoded['method'])->toBe('session.permissions.checkSamplingApproval')
            ->and($arrayDecoded['params'])->toBe(['serverName' => 'other-server', 'sessionId' => 'session-abc']);
    });

    it('resetSessionApprovals sends correct method and returns result', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $pending = new PendingPermissions($client, 'session-abc');
        $result = $pending->resetSessionApprovals();

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionsResetSessionApprovalsResult::class)
            ->and($decoded['method'])->toBe('session.permissions.resetSessionApprovals')
            ->and($decoded['params']['sessionId'])->toBe('session-abc');
    });

    it('clearResumeEscalation sends the session id and maps its result', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $result = (new PendingPermissions($client, 'session-abc'))->clearResumeEscalation();
        $decoded = decodePermissionsJsonMessage($sentMessages[0]);

        expect($result)->toBeInstanceOf(PermissionsClearResumeEscalationResult::class)
            ->and($result->success)->toBeTrue()
            ->and($decoded['method'])->toBe('session.permissions.clearResumeEscalation')
            ->and($decoded['params'])->toBe(['sessionId' => 'session-abc']);
    });

    it('returns nested permissions paths and urls RPC handlers', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);
        $pending = new PendingPermissions($client, 'session-abc');

        expect($pending->paths())->toBeInstanceOf(PendingPermissionsPaths::class)
            ->and($pending->urls())->toBeInstanceOf(PendingPermissionsUrls::class);
    });

    it('configure sends method and returns result', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);
        $pending = new PendingPermissions($client, 'session-abc');

        $result = $pending->configure(new PermissionsConfigureParams(
            approveAllToolPermissionRequests: true,
        ));

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionsConfigureResult::class)
            ->and($decoded['method'])->toBe('session.permissions.configure')
            ->and($decoded['params']['sessionId'])->toBe('session-abc')
            ->and($decoded['params']['approveAllToolPermissionRequests'])->toBeTrue()
            ->and($decoded['params'])->not->toHaveKeys(['approveReadOnlyShellPermissionRequests', 'delegatedUserMessages', 'assistedApprovalInstructions', 'assistedApprovalContext', 'authenticatedAuthority', 'hostPolicyPermissionHandler', 'boundTargets', 'authorityGrants']);
    });

    it('sends typed and array authority grant updates without converting empty grants to an object', function () {
        $sentMessages = [];
        $pending = new PendingPermissions(makePermissionsClient($sentMessages), 'session-abc');
        $update = new AuthorityGrantsUpdate(
            revision: 1,
            grants: [
                new AuthorityGrant(
                    grantId: 'host-grant',
                    matcher: new GrantMatcher(kind: 'tool_args', toolName: 'create_pull_request'),
                    caveats: new GrantCaveats(expiresAt: '2030-01-01T00:00:00Z'),
                    effect: new GrantEffect(kind: 'allow'),
                ),
            ],
        );
        $arrayUpdate = [
            'revision' => 2,
            'grants' => [
                [
                    'grantId' => 'host-grant-array',
                    'matcher' => ['kind' => 'shell_programs', 'programs' => ['git']],
                    'caveats' => ['expiresAt' => '2030-01-01T00:00:00Z'],
                    'effect' => ['kind' => 'attest', 'origin' => 'user_enabled_workflow', 'actionLabel' => 'Workflow enabled'],
                ],
            ],
        ];

        $pending->configure(new PermissionsConfigureParams(authorityGrants: $update));
        $pending->configure(['authorityGrants' => $arrayUpdate]);
        $pending->configure(['authorityGrants' => ['revision' => 3, 'grants' => []]]);

        expect(decodePermissionsJsonMessage($sentMessages[0])['params'])->toBe([
            'authorityGrants' => $update->toArray(),
            'sessionId' => 'session-abc',
        ])->and(decodePermissionsJsonMessage($sentMessages[1])['params'])->toBe([
            'authorityGrants' => $arrayUpdate,
            'sessionId' => 'session-abc',
        ])->and(decodePermissionsJsonMessage($sentMessages[2])['params'])->toBe([
            'authorityGrants' => ['revision' => 3, 'grants' => []],
            'sessionId' => 'session-abc',
        ])->and(str_contains($sentMessages[2], '"grants":[]'))->toBeTrue();
    });

    it('sends assisted permission configuration and preserves clear values on the wire', function () {
        $sentMessages = [];
        $pending = new PendingPermissions(makePermissionsClient($sentMessages), 'session-abc');
        $data = [
            'assistedApprovalInstructions' => 'Review carefully',
            'assistedApprovalContext' => ['source' => 'host', 'value' => ['ticket' => '123']],
            'authenticatedAuthority' => [
                'revision' => 1,
                'source' => 'host',
                'grant' => ['source' => 'host', 'grantId' => 'g', 'expiresAt' => '2030-01-01T00:00:00Z', 'statements' => ['Review'], 'scope' => ['repo' => 'owner/repo']],
            ],
            'hostPolicyPermissionHandler' => true,
            'boundTargets' => ['targets' => ['pullRequest' => ['repository' => ['provider' => 'github', 'host' => 'github.com', 'fullName' => 'owner/repo'], 'number' => 42]]],
        ];
        $clears = [
            'assistedApprovalInstructions' => '',
            'assistedApprovalContext' => ['source' => 'host', 'value' => null],
            'authenticatedAuthority' => ['revision' => 2, 'source' => 'host', 'grant' => null],
            'hostPolicyPermissionHandler' => false,
            'boundTargets' => ['targets' => null],
        ];

        $pending->configure(PermissionsConfigureParams::fromArray($data));
        $pending->configure($data);
        $pending->configure($clears);
        $pending->configure(['boundTargets' => ['targets' => []]]);

        expect(decodePermissionsJsonMessage($sentMessages[0])['params'])->toBe([...$data, 'sessionId' => 'session-abc'])
            ->and(decodePermissionsJsonMessage($sentMessages[1])['params'])->toBe([...$data, 'sessionId' => 'session-abc'])
            ->and(decodePermissionsJsonMessage($sentMessages[2])['params'])->toBe([...$clears, 'sessionId' => 'session-abc']);
        preg_match('/\{.*\}/s', $sentMessages[3], $matches);
        expect(json_decode($matches[0])->params->boundTargets->targets)->toBeInstanceOf(stdClass::class);
    });

    it('sends shell approval and delegated messages in separate configure calls', function () {
        $sentMessages = [];
        $pending = new PendingPermissions(makePermissionsClient($sentMessages), 'session-abc');

        $pending->configure(new PermissionsConfigureParams(approveReadOnlyShellPermissionRequests: false));
        $pending->configure(['approveReadOnlyShellPermissionRequests' => true]);
        $pending->configure(new PermissionsConfigureParams(
            delegatedUserMessages: new DelegatedUserMessagesUpdate(1, ['First', 'Second']),
        ));
        $pending->configure(['delegatedUserMessages' => ['revision' => 2, 'messages' => []]]);

        $params = array_map(fn ($message) => decodePermissionsJsonMessage($message)['params'], $sentMessages);
        expect($params)->toBe([
            ['approveReadOnlyShellPermissionRequests' => false, 'sessionId' => 'session-abc'],
            ['approveReadOnlyShellPermissionRequests' => true, 'sessionId' => 'session-abc'],
            ['delegatedUserMessages' => ['revision' => 1, 'messages' => ['First', 'Second']], 'sessionId' => 'session-abc'],
            ['delegatedUserMessages' => ['revision' => 2, 'messages' => []], 'sessionId' => 'session-abc'],
        ]);
    });

    it('pendingRequests sends method and maps list result', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);
        $pending = new PendingPermissions($client, 'session-abc');

        $result = $pending->pendingRequests();

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PendingPermissionRequestList::class)
            ->and($decoded['method'])->toBe('session.permissions.pendingRequests')
            ->and($decoded['params']['sessionId'])->toBe('session-abc')
            ->and($result->items)->toBe([]);
    });

    it('modifyRules sends method and maps result', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);
        $pending = new PendingPermissions($client, 'session-abc');

        $result = $pending->modifyRules(new PermissionsModifyRulesParams(scope: 'session', removeAll: true));

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionsModifyRulesResult::class)
            ->and($decoded['method'])->toBe('session.permissions.modifyRules')
            ->and($decoded['params']['scope'])->toBe('session')
            ->and($decoded['params']['removeAll'])->toBeTrue()
            ->and($decoded['params']['sessionId'])->toBe('session-abc');
    });

    it('setRequired sends method and maps result', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);
        $pending = new PendingPermissions($client, 'session-abc');

        $result = $pending->setRequired(new PermissionsSetRequiredRequest(required: true));

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionsSetRequiredResult::class)
            ->and($decoded['method'])->toBe('session.permissions.setRequired')
            ->and($decoded['params']['required'])->toBeTrue()
            ->and($decoded['params']['sessionId'])->toBe('session-abc');
    });

    it('notifyPromptShown sends method and maps result', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);
        $pending = new PendingPermissions($client, 'session-abc');

        $result = $pending->notifyPromptShown(new PermissionPromptShownNotification(message: 'Prompt was shown'));

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionsNotifyPromptShownResult::class)
            ->and($decoded['method'])->toBe('session.permissions.notifyPromptShown')
            ->and($decoded['params']['message'])->toBe('Prompt was shown')
            ->and($decoded['params']['sessionId'])->toBe('session-abc');
    });

    it('notifies that a pending prompt was shown using typed parameters', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $result = (new SessionRpc($client, 'session-abc'))->permissions()->notifyPendingPromptShown(
            new SessionPermissionsNotifyPendingPromptShownRequest(requestId: 'req-1'),
        );

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionsNotifyPromptShownResult::class)
            ->and($result->success)->toBeTrue()
            ->and($decoded['method'])->toBe('session.permissions.notifyPendingPromptShown')
            ->and($decoded['params'])->toBe(['requestId' => 'req-1', 'sessionId' => 'session-abc']);
    });

    it('uses the current session for an array notification and maps a missing request', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);

        $result = (new SessionRpc($client, 'session-abc'))->permissions()->notifyPendingPromptShown([
            'requestId' => 'missing',
            'sessionId' => 'another-session',
        ]);

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionsNotifyPromptShownResult::class)
            ->and($result->success)->toBeFalse()
            ->and($result->toArray())->toBe(['success' => false])
            ->and($decoded['method'])->toBe('session.permissions.notifyPendingPromptShown')
            ->and($decoded['params'])->toBe(['requestId' => 'missing', 'sessionId' => 'session-abc']);
    });

    it('paths list/add/update/check methods send correct RPC methods', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);
        $paths = (new PendingPermissions($client, 'session-abc'))->paths();

        $list = $paths->list();
        $add = $paths->add(new PermissionPathsAddParams(path: '/tmp/workspace'));
        $update = $paths->updatePrimary(new PermissionPathsUpdatePrimaryParams(path: '/tmp/workspace'));
        $allowed = $paths->isPathWithinAllowedDirectories(['path' => '/tmp/workspace/file.txt']);
        $workspace = $paths->isPathWithinWorkspace(['path' => '/tmp/workspace/file.txt']);

        expect($list)->toBeInstanceOf(PermissionPathsList::class)
            ->and($add)->toBeInstanceOf(PermissionsPathsAddResult::class)
            ->and($update)->toBeInstanceOf(PermissionsPathsUpdatePrimaryResult::class)
            ->and($allowed)->toBeInstanceOf(PermissionPathsAllowedCheckResult::class)
            ->and($workspace)->toBeInstanceOf(PermissionPathsWorkspaceCheckResult::class)
            ->and(array_map(
                fn (string $message): string => decodePermissionsJsonMessage($message)['method'],
                $sentMessages,
            ))->toBe([
                'session.permissions.paths.list',
                'session.permissions.paths.add',
                'session.permissions.paths.updatePrimary',
                'session.permissions.paths.isPathWithinAllowedDirectories',
                'session.permissions.paths.isPathWithinWorkspace',
            ]);
    });

    it('urls setUnrestrictedMode sends correct method and maps result', function () {
        $sentMessages = [];
        $client = makePermissionsClient($sentMessages);
        $urls = (new PendingPermissions($client, 'session-abc'))->urls();

        $result = $urls->setUnrestrictedMode(new PermissionUrlsSetUnrestrictedModeParams(enabled: true));

        $decoded = decodePermissionsJsonMessage($sentMessages[0]);
        expect($result)->toBeInstanceOf(PermissionsUrlsSetUnrestrictedModeResult::class)
            ->and($decoded['method'])->toBe('session.permissions.urls.setUnrestrictedMode')
            ->and($decoded['params']['enabled'])->toBeTrue()
            ->and($decoded['params']['sessionId'])->toBe('session-abc');
    });
});
