<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Revolution\Copilot\Client;
use Revolution\Copilot\Enums\UIAutoModeSwitchResponse;
use Revolution\Copilot\Events\Client\ToolCall;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Session;
use Revolution\Copilot\Support\CancellationToken;
use Revolution\Copilot\Types\ExitPlanModeRequest;
use Revolution\Copilot\Types\ExitPlanModeResult;
use Revolution\Copilot\Types\ToolResultObject;
use Revolution\Copilot\Types\UserInputRequest;
use Revolution\Copilot\Types\UserInputResponse;

function createHandlesServerRequestsTestClient(array $sessions = []): Client
{
    $client = new Client;
    (new ReflectionProperty(Client::class, 'sessions'))->setValue($client, $sessions);

    return $client;
}

function createHandlesServerRequestsTestSession(): Session
{
    return new Session('session-123', Mockery::mock(JsonRpcClient::class));
}

describe('HandlesServerRequests', function () {
    it('rejects invalid, unknown, and unsupported tool calls', function () {
        $client = createHandlesServerRequestsTestClient();
        $handle = new ReflectionMethod(Client::class, 'handleToolCall');

        expect($handle->invoke($client, []))->toBe(['result' => [
            'textResultForLlm' => 'Invalid tool call parameters',
            'resultType' => 'failure',
        ]])
            ->and($handle->invoke($client, ['sessionId' => 'missing', 'toolName' => 'search']))->toBe(['result' => [
                'textResultForLlm' => 'Unknown session: missing',
                'resultType' => 'failure',
            ]]);

        $session = createHandlesServerRequestsTestSession();
        $client = createHandlesServerRequestsTestClient(['session-123' => $session]);

        expect($handle->invoke($client, ['sessionId' => 'session-123', 'toolName' => 'search']))
            ->toBe(['result' => [
                'textResultForLlm' => 'Tool not supported by SDK client: search',
                'resultType' => 'rejected',
            ]]);
    });

    it('normalizes tool results and dispatches the tool call event', function () {
        Event::fake([ToolCall::class]);
        $session = createHandlesServerRequestsTestSession();
        $session->registerTools([[
            'name' => 'search',
            'handler' => fn (array $arguments, array $invocation): ToolResultObject => new ToolResultObject('Found'),
        ]]);
        $client = createHandlesServerRequestsTestClient(['session-123' => $session]);
        $params = [
            'sessionId' => 'session-123',
            'toolCallId' => 'call-1',
            'toolName' => 'search',
            'arguments' => ['query' => 'Laravel'],
        ];

        $result = (new ReflectionMethod(Client::class, 'handleToolCall'))->invoke($client, $params);

        expect($result)->toBe(['result' => [
            'textResultForLlm' => 'Found',
            'resultType' => 'success',
        ]]);

        Event::assertDispatched(ToolCall::class, fn (ToolCall $event): bool => $event->arguments === ['query' => 'Laravel']
            && $event->invocation['toolCallId'] === 'call-1'
            && $event->result === ['textResultForLlm' => 'Found', 'resultType' => 'success']
        );
    });

    it('returns a failure result when a tool handler throws', function () {
        $session = createHandlesServerRequestsTestSession();
        $session->registerTools([[
            'name' => 'search',
            'handler' => function (): never {
                throw new RuntimeException('Search failed');
            },
        ]]);
        $client = createHandlesServerRequestsTestClient(['session-123' => $session]);

        $result = (new ReflectionMethod(Client::class, 'handleToolCall'))->invoke($client, [
            'sessionId' => 'session-123',
            'toolName' => 'search',
        ]);

        expect($result)->toBe(['result' => [
            'textResultForLlm' => 'Tool execution failed: Search failed',
            'resultType' => 'failure',
            'error' => 'Search failed',
        ]]);
    });

    it('denies permission requests without a session and delegates valid requests', function () {
        $handle = new ReflectionMethod(Client::class, 'handlePermissionRequest');
        $client = createHandlesServerRequestsTestClient();

        expect($handle->invoke($client, []))->toBe(['result' => [
            'kind' => 'denied-no-approval-rule-and-could-not-request-from-user',
        ]])
            ->and($handle->invoke($client, ['sessionId' => 'missing']))->toBe(['result' => [
                'kind' => 'denied-no-approval-rule-and-could-not-request-from-user',
            ]]);

        $session = createHandlesServerRequestsTestSession();
        $permissionRequest = ['toolName' => 'search'];
        $session->registerPermissionHandler(function (array $request, array $context) use ($permissionRequest): array {
            expect($request)->toBe($permissionRequest)
                ->and($context['sessionId'])->toBe('session-123');

            return ['kind' => 'approved'];
        });
        $client = createHandlesServerRequestsTestClient(['session-123' => $session]);

        expect($handle->invoke($client, [
            'sessionId' => 'session-123',
            'permissionRequest' => $permissionRequest,
        ]))->toBe(['result' => ['kind' => 'approved']]);
    });

    it('validates user input requests and serializes the session response', function () {
        $handle = new ReflectionMethod(Client::class, 'handleUserInputRequest');
        $client = createHandlesServerRequestsTestClient();

        expect(fn () => $handle->invoke($client, ['sessionId' => 'session-123']))
            ->toThrow(InvalidArgumentException::class, 'Invalid user input request payload')
            ->and(fn () => $handle->invoke($client, ['sessionId' => 'missing', 'question' => 'Continue?']))
            ->toThrow(RuntimeException::class, 'Session not found: missing');

        $session = createHandlesServerRequestsTestSession();
        $session->registerUserInputHandler(function (UserInputRequest $request): UserInputResponse {
            expect($request->question)->toBe('Choose a framework')
                ->and($request->choices)->toBe(['Laravel', 'Symfony']);

            return new UserInputResponse('Laravel');
        });
        $client = createHandlesServerRequestsTestClient(['session-123' => $session]);

        expect($handle->invoke($client, [
            'sessionId' => 'session-123',
            'question' => 'Choose a framework',
            'choices' => ['Laravel', 'Symfony'],
        ]))->toBe(['answer' => 'Laravel', 'wasFreeform' => false]);
    });

    it('cancels malformed shell authentication requests and delegates valid ones', function () {
        $handle = new ReflectionMethod(Client::class, 'handleShellAuthenticationRequest');
        $client = createHandlesServerRequestsTestClient();

        expect($handle->invoke($client, [], new CancellationToken))->toBe(['action' => 'cancel']);

        $session = createHandlesServerRequestsTestSession();
        $session->registerShellAuthenticationHandler(fn (): array => ['action' => 'accept', 'value' => 'approved']);
        $client = createHandlesServerRequestsTestClient(['session-123' => $session]);

        expect($handle->invoke($client, [
            'sessionId' => 'session-123',
            'requestId' => 'request-1',
            'program' => 'ssh',
            'prompt' => 'Authenticate',
            'inputKind' => 'secret',
            'command' => 'ssh example.com',
            'cwd' => '/workspace',
        ], new CancellationToken))->toBe(['action' => 'accept', 'value' => 'approved']);
    });

    it('routes exit plan and auto mode switch requests to their session handlers', function () {
        $session = createHandlesServerRequestsTestSession();
        $session->registerExitPlanModeHandler(fn (ExitPlanModeRequest $request): ExitPlanModeResult => new ExitPlanModeResult(
            approved: false,
            selectedAction: $request->recommendedAction,
        ));
        $session->registerAutoModeSwitchHandler(fn (): UIAutoModeSwitchResponse => UIAutoModeSwitchResponse::YesAlways);
        $client = createHandlesServerRequestsTestClient(['session-123' => $session]);

        $exitResult = (new ReflectionMethod(Client::class, 'handleExitPlanModeRequest'))->invoke($client, [
            'sessionId' => 'session-123',
            'summary' => 'Update the plan',
            'actions' => ['revise'],
            'recommendedAction' => 'revise',
        ]);
        $autoResult = (new ReflectionMethod(Client::class, 'handleAutoModeSwitchRequest'))->invoke($client, [
            'sessionId' => 'session-123',
        ]);

        expect($exitResult)->toBe(['approved' => false, 'selectedAction' => 'revise'])
            ->and($autoResult)->toBe(['response' => 'yes_always']);
    });
});
