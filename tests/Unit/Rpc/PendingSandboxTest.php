<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\SandboxConfigSource;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingSandbox;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Types\Rpc\SandboxConfig;
use Revolution\Copilot\Types\Rpc\SandboxCredentialSuggestionsResult;
use Revolution\Copilot\Types\Rpc\SandboxEnforcementStatus;
use Revolution\Copilot\Types\Rpc\SandboxGrantPathForRequestRequest;
use Revolution\Copilot\Types\Rpc\SandboxGrantPathForRequestResult;
use Revolution\Copilot\Types\Rpc\SessionSandboxGetRemoteMcpEgressRequest;
use Revolution\Copilot\Types\Rpc\SessionSandboxGetRemoteMcpEgressResult;
use Revolution\Copilot\Types\Rpc\SessionSandboxGetStateResult;
use Revolution\Copilot\Types\Rpc\SessionSandboxResetSessionChoicesRequest;
use Revolution\Copilot\Types\Rpc\SessionSandboxResetSessionChoicesResult;

describe('PendingSandbox', function () {
    it('returns the effective sandbox state for the current session', function () {
        $data = [
            'incarnation' => 1,
            'revision' => 3,
            'config' => ['enabled' => true],
            'configSource' => 'repository_policy',
            'disabledForSession' => false,
            'autoApproveBypass' => false,
            'sessionOverride' => null,
        ];
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('session.sandbox.getState', ['sessionId' => 'session-abc'])
            ->andReturn($data);

        $result = (new SessionRpc($client, 'session-abc'))->sandbox()->getState();

        expect($result)->toBeInstanceOf(SessionSandboxGetStateResult::class)
            ->and($result->configSource)->toBe(SandboxConfigSource::REPOSITORY_POLICY)
            ->and($result->toArray())->toBe($data);
    });

    it('resets session choices using a typed saved preference', function () {
        $data = [
            'incarnation' => 1,
            'revision' => 4,
            'config' => ['enabled' => true],
            'configSource' => 'user_enabled',
            'disabledForSession' => false,
            'autoApproveBypass' => false,
            'sessionOverride' => null,
        ];
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('session.sandbox.resetSessionChoices', [
                'config' => ['enabled' => true],
                'configSource' => 'user_enabled',
                'sessionId' => 'session-abc',
            ])->andReturn($data);

        $result = (new SessionRpc($client, 'session-abc'))->sandbox()->resetSessionChoices(
            new SessionSandboxResetSessionChoicesRequest(new SandboxConfig(enabled: true), SandboxConfigSource::USER_ENABLED),
        );

        expect($result)->toBeInstanceOf(SessionSandboxResetSessionChoicesResult::class)
            ->and($result->toArray())->toBe($data);
    });

    it('resets array preferences with the current session id and preserves null config', function () {
        $data = [
            'incarnation' => 2,
            'revision' => 1,
            'config' => null,
            'configSource' => 'future_source',
            'disabledForSession' => true,
            'autoApproveBypass' => true,
            'sessionOverride' => false,
        ];
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('session.sandbox.resetSessionChoices', [
                'config' => null,
                'configSource' => 'user_disabled',
                'sessionId' => 'session-abc',
            ])->andReturn($data);

        $result = (new SessionRpc($client, 'session-abc'))->sandbox()->resetSessionChoices([
            'config' => null,
            'configSource' => 'user_disabled',
            'sessionId' => 'another-session',
        ]);

        expect($result->configSource)->toBe('future_source')
            ->and($result->toArray())->toBe($data);
    });

    it('returns sandbox enforcement status', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.sandbox.getEnforcementStatus', ['sessionId' => 'session-abc'])
            ->andReturn([
                'required' => true,
                'blocked' => false,
            ]);

        $status = (new PendingSandbox($client, 'session-abc'))->getEnforcementStatus();

        expect($status)->toBeInstanceOf(SandboxEnforcementStatus::class)
            ->and($status->required)->toBeTrue()
            ->and($status->blocked)->toBeFalse()
            ->and($status->reason)->toBeNull();
    });

    it('returns credential suggestions for the session without exposing secret values', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.sandbox.getCredentialSuggestions', ['sessionId' => 'session-abc'])
            ->andReturn([
                'suggestions' => [
                    ['name' => 'API_TOKEN', 'suggestedInjectHosts' => ['api.example.com']],
                ],
            ]);

        $result = (new PendingSandbox($client, 'session-abc'))->getCredentialSuggestions();

        expect($result)->toBeInstanceOf(SandboxCredentialSuggestionsResult::class)
            ->and($result->suggestions)->toHaveCount(1)
            ->and($result->suggestions[0]->name)->toBe('API_TOKEN')
            ->and($result->suggestions[0]->suggestedInjectHosts)->toBe(['api.example.com']);
    });

    it('checks whether sandbox enforcement is available for a new admission', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.sandbox.ensureEnforcementAvailable', ['sessionId' => 'session-abc'])
            ->andReturn(null);

        $result = (new PendingSandbox($client, 'session-abc'))->ensureEnforcementAvailable();

        expect($result)->toBeNull();
    });

    it('returns remote MCP egress using a typed request and result', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.sandbox.getRemoteMcpEgress', [
                'secretConfigDir' => '/tmp/mcp-secrets',
                'url' => 'https://mcp.example.com',
                'sessionId' => 'session-abc',
            ])
            ->andReturn([
                'proxyUrl' => 'https://proxy.example.com',
            ]);

        $result = (new PendingSandbox($client, 'session-abc'))->getRemoteMcpEgress(
            new SessionSandboxGetRemoteMcpEgressRequest(
                secretConfigDir: '/tmp/mcp-secrets',
                url: 'https://mcp.example.com',
            ),
        );

        expect($result)->toBeInstanceOf(SessionSandboxGetRemoteMcpEgressResult::class)
            ->and($result->deniedReason)->toBeNull()
            ->and($result->proxyUrl)->toBe('https://proxy.example.com');
    });

    it('returns a remote MCP egress denial for array input', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.sandbox.getRemoteMcpEgress', [
                'url' => 'https://mcp.example.com',
                'sessionId' => 'session-abc',
            ])
            ->andReturn([
                'deniedReason' => 'Endpoint is not allowed',
            ]);

        $result = (new PendingSandbox($client, 'session-abc'))->getRemoteMcpEgress([
            'url' => 'https://mcp.example.com',
        ]);

        expect($result)->toBeInstanceOf(SessionSandboxGetRemoteMcpEgressResult::class)
            ->and($result->deniedReason)->toBe('Endpoint is not allowed')
            ->and($result->proxyUrl)->toBeNull();
    });

    it('grants the sandbox path for a pending request with a typed request object', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.sandbox.grantPathForRequest', [
                'requestId' => 'req-1',
                'sessionId' => 'session-abc',
            ])
            ->andReturn([
                'success' => true,
            ]);

        $result = (new PendingSandbox($client, 'session-abc'))->grantPathForRequest(
            new SandboxGrantPathForRequestRequest(requestId: 'req-1'),
        );

        expect($result)->toBeInstanceOf(SandboxGrantPathForRequestResult::class)
            ->and($result->success)->toBeTrue();
    });

    it('grants the sandbox path for a pending request with array input', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.sandbox.grantPathForRequest', [
                'requestId' => 'req-2',
                'sessionId' => 'session-abc',
            ])
            ->andReturn([
                'success' => false,
            ]);

        $result = (new PendingSandbox($client, 'session-abc'))->grantPathForRequest([
            'requestId' => 'req-2',
        ]);

        expect($result)->toBeInstanceOf(SandboxGrantPathForRequestResult::class)
            ->and($result->success)->toBeFalse();
    });

    it('grants a sandbox path without rerunning the blocked command with a typed request', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.sandbox.grantPathWithoutRerunForRequest', [
                'requestId' => 'req-3',
                'sessionId' => 'session-abc',
            ])
            ->andReturn([
                'success' => true,
            ]);

        $result = (new PendingSandbox($client, 'session-abc'))->grantPathWithoutRerunForRequest(
            new SandboxGrantPathForRequestRequest(requestId: 'req-3'),
        );

        expect($result)->toBeInstanceOf(SandboxGrantPathForRequestResult::class)
            ->and($result->success)->toBeTrue();
    });

    it('grants a sandbox path without rerunning the blocked command with array input', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.sandbox.grantPathWithoutRerunForRequest', [
                'requestId' => 'req-4',
                'sessionId' => 'session-abc',
            ])
            ->andReturn([
                'success' => true,
            ]);

        $result = (new PendingSandbox($client, 'session-abc'))->grantPathWithoutRerunForRequest([
            'requestId' => 'req-4',
            'sessionId' => 'another-session',
        ]);

        expect($result)->toBeInstanceOf(SandboxGrantPathForRequestResult::class)
            ->and($result->success)->toBeTrue();
    });

    it('returns false when the request is no longer pending or has no sandbox path grant', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.sandbox.grantPathWithoutRerunForRequest', [
                'requestId' => 'req-5',
                'sessionId' => 'session-abc',
            ])
            ->andReturn([
                'success' => false,
            ]);

        $result = (new PendingSandbox($client, 'session-abc'))->grantPathWithoutRerunForRequest([
            'requestId' => 'req-5',
        ]);

        expect($result)->toBeInstanceOf(SandboxGrantPathForRequestResult::class)
            ->and($result->success)->toBeFalse();
    });
});
