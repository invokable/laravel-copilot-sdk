<?php

declare(strict_types=1);

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingUsage;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Types\Rpc\UsageSetCodeChangesRequest;

it('sends absolute code-change totals', function () {
    $client = Mockery::mock(JsonRpcClient::class);
    $client->shouldReceive('request')
        ->once()
        ->with('session.usage.setCodeChanges', [
            'linesAdded' => 12,
            'linesRemoved' => 3,
            'filesCount' => 2,
            'sessionId' => 'session-1',
        ])
        ->andReturn(null);

    $session = new SessionRpc($client, 'session-1');
    $usage = $session->usage();
    $usage->setCodeChanges(new UsageSetCodeChangesRequest(12, 3, 2));

    expect($usage)->toBeInstanceOf(PendingUsage::class);
});
