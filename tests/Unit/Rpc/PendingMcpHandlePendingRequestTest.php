<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\McpOauthPendingRequestResponseKind;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingMcp;
use Revolution\Copilot\Types\Rpc\McpOauthHandlePendingRequest;
use Revolution\Copilot\Types\Rpc\McpOauthHandlePendingResult;
use Revolution\Copilot\Types\Rpc\McpOauthPendingRequestResponse;

describe('PendingMcp handlePendingRequest', function () {
    it('calls session.mcp.oauth.handlePendingRequest with typed params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.mcp.oauth.handlePendingRequest',
                Mockery::on(fn ($p) => $p['sessionId'] === 'session-abc'
                    && $p['requestId'] === 'oauth-req-1'
                    && $p['result']['kind'] === 'token'),
            )
            ->andReturn(['success' => true]);

        $pending = new PendingMcp($client, 'session-abc');
        $result = $pending->handlePendingRequest(new McpOauthHandlePendingRequest(
            requestId: 'oauth-req-1',
            result: new McpOauthPendingRequestResponse(
                kind: McpOauthPendingRequestResponseKind::Token,
                accessToken: 'tok_abc',
            ),
        ));

        expect($result)->toBeInstanceOf(McpOauthHandlePendingResult::class)
            ->and($result->success)->toBeTrue();
    });

    it('calls session.mcp.oauth.handlePendingRequest with array params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.mcp.oauth.handlePendingRequest',
                Mockery::on(fn ($p) => $p['requestId'] === 'oauth-req-2'
                    && $p['result']['kind'] === 'cancelled'),
            )
            ->andReturn(['success' => false]);

        $pending = new PendingMcp($client, 'session-abc');
        $result = $pending->handlePendingRequest([
            'requestId' => 'oauth-req-2',
            'result' => ['kind' => 'cancelled'],
        ]);

        expect($result)->toBeInstanceOf(McpOauthHandlePendingResult::class)
            ->and($result->success)->toBeFalse();
    });
});
