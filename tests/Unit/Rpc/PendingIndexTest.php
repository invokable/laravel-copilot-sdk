<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\IndexKind;
use Revolution\Copilot\Enums\IndexRequestOutcome;
use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingIndex;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Types\Rpc\SessionIndexRequestRequest;
use Revolution\Copilot\Types\Rpc\SessionIndexRequestResult;

describe('Session index request', function () {
    it('sends the index and session ID and returns the outcome', function (bool $typed) {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('session.index.request', ['index' => 'remote', 'sessionId' => 'session-1'])
            ->andReturn(['outcome' => 'queued', 'repository' => 'owner/name']);

        $index = (new SessionRpc($client, 'session-1'))->index();
        $result = $index->request($typed
            ? new SessionIndexRequestRequest(IndexKind::Remote)
            : ['index' => 'remote', 'sessionId' => 'other-session']);

        expect($index)->toBeInstanceOf(PendingIndex::class)
            ->and($result)->toBeInstanceOf(SessionIndexRequestResult::class)
            ->and($result->outcome)->toBe(IndexRequestOutcome::Queued)
            ->and($result->repository)->toBe('owner/name');
    })->with([true, false]);

    it('propagates JSON-RPC errors', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('session.index.request', ['index' => 'remote', 'sessionId' => 'session-1'])
            ->andThrow(new JsonRpcException(-32000, 'Index request failed'));

        (new SessionRpc($client, 'session-1'))->index()->request(['index' => 'remote']);
    })->throws(JsonRpcException::class, 'Index request failed');
});
