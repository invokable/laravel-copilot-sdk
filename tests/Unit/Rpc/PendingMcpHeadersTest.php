<?php

declare(strict_types=1);

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingMcpHeaders;
use Revolution\Copilot\Types\Rpc\McpHeadersHandlePendingHeadersRefreshRequest;
use Revolution\Copilot\Types\Rpc\McpHeadersHandlePendingHeadersRefreshRequestRequest;
use Revolution\Copilot\Types\Rpc\McpHeadersHandlePendingHeadersRefreshRequestResult;

describe('PendingMcpHeaders', function () {
    it('calls session.mcp.headers.handlePendingHeadersRefreshRequest with headers', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.mcp.headers.handlePendingHeadersRefreshRequest',
                Mockery::on(fn ($p) => $p['sessionId'] === 'session-abc'
                    && $p['requestId'] === 'refresh-req-1'
                    && $p['result']['kind'] === 'headers'
                    && $p['result']['headers']['Authorization'] === 'Bearer tok'),
            )
            ->andReturn(['success' => true]);

        $pending = new PendingMcpHeaders($client, 'session-abc');
        $result = $pending->handlePendingHeadersRefreshRequest(
            new McpHeadersHandlePendingHeadersRefreshRequestRequest(
                requestId: 'refresh-req-1',
                result: new McpHeadersHandlePendingHeadersRefreshRequest(
                    kind: 'headers',
                    headers: ['Authorization' => 'Bearer tok'],
                ),
            ),
        );

        expect($result)->toBeInstanceOf(McpHeadersHandlePendingHeadersRefreshRequestResult::class)
            ->and($result->success)->toBeTrue();
    });

    it('calls session.mcp.headers.handlePendingHeadersRefreshRequest with none', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.mcp.headers.handlePendingHeadersRefreshRequest',
                Mockery::on(fn ($p) => $p['result']['kind'] === 'none'),
            )
            ->andReturn(['success' => false]);

        $pending = new PendingMcpHeaders($client, 'session-abc');
        $result = $pending->handlePendingHeadersRefreshRequest([
            'requestId' => 'refresh-req-2',
            'result' => ['kind' => 'none'],
        ]);

        expect($result->success)->toBeFalse();
    });
});
