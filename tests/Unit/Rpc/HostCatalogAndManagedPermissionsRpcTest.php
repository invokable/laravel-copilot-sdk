<?php

declare(strict_types=1);

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingServerHost;
use Revolution\Copilot\Rpc\ServerRpc;
use Revolution\Copilot\Types\Rpc\HostListSessionsRequest;
use Revolution\Copilot\Types\Rpc\ManagedSettingsPermissionsEvaluateRequest;

it('exposes host catalog and managed permission RPCs with typed results', function () {
    $client = Mockery::mock(JsonRpcClient::class);
    $client->shouldReceive('request')
        ->once()
        ->with('host.listSessions', ['hostId' => 'host-1'])
        ->andReturn(['sessions' => []]);
    $client->shouldReceive('request')
        ->once()
        ->with('managedSettings.permissions.evaluate', [
            'context' => ['failClosed' => true],
            'operations' => [['url' => 'https://example.com', 'kind' => 'url']],
        ])
        ->andReturn(['results' => [], 'failClosed' => true]);

    $server = new ServerRpc($client);
    $host = $server->host();
    $permissions = $server->managedSettings()->evaluatePermissions(
        new ManagedSettingsPermissionsEvaluateRequest(
            context: ['failClosed' => true],
            operations: [['url' => 'https://example.com', 'kind' => 'url']],
        ),
    );

    expect($host)->toBeInstanceOf(PendingServerHost::class)
        ->and($host->listSessions(new HostListSessionsRequest('host-1'))->sessions)->toBeEmpty()
        ->and($permissions->failClosed)->toBeTrue();
});
