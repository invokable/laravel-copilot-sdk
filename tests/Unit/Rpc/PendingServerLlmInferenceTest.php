<?php

declare(strict_types=1);

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingServerLlmInference;
use Revolution\Copilot\Types\Rpc\LlmInferenceHTTPResponseChunkRequest;
use Revolution\Copilot\Types\Rpc\LlmInferenceHTTPResponseChunkResult;
use Revolution\Copilot\Types\Rpc\LlmInferenceHTTPResponseStartRequest;
use Revolution\Copilot\Types\Rpc\LlmInferenceHTTPResponseStartResult;
use Revolution\Copilot\Types\Rpc\LlmInferenceSetProviderResult;

describe('PendingServerLlmInference', function () {
    it('calls llmInference.setProvider and returns result', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('llmInference.setProvider', [])
            ->andReturn(['success' => true]);

        $pending = new PendingServerLlmInference($client);
        $result = $pending->setProvider();

        expect($result)->toBeInstanceOf(LlmInferenceSetProviderResult::class)
            ->and($result->success)->toBeTrue();
    });

    it('calls llmInference.httpResponseStart with typed params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'llmInference.httpResponseStart',
                Mockery::on(fn ($p) => $p['requestId'] === 'req-1' && $p['status'] === 200),
            )
            ->andReturn(['accepted' => true]);

        $pending = new PendingServerLlmInference($client);
        $result = $pending->httpResponseStart(new LlmInferenceHTTPResponseStartRequest(
            headers: ['Content-Type' => ['application/json']],
            requestId: 'req-1',
            status: 200,
        ));

        expect($result)->toBeInstanceOf(LlmInferenceHTTPResponseStartResult::class)
            ->and($result->accepted)->toBeTrue();
    });

    it('calls llmInference.httpResponseStart with array params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'llmInference.httpResponseStart',
                Mockery::on(fn ($p) => $p['status'] === 404),
            )
            ->andReturn(['accepted' => false]);

        $pending = new PendingServerLlmInference($client);
        $result = $pending->httpResponseStart([
            'headers' => [],
            'requestId' => 'req-2',
            'status' => 404,
        ]);

        expect($result->accepted)->toBeFalse();
    });

    it('calls llmInference.httpResponseChunk with typed params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'llmInference.httpResponseChunk',
                Mockery::on(fn ($p) => $p['requestId'] === 'req-1' && $p['end'] === true),
            )
            ->andReturn(['accepted' => true]);

        $pending = new PendingServerLlmInference($client);
        $result = $pending->httpResponseChunk(new LlmInferenceHTTPResponseChunkRequest(
            data: 'final chunk',
            requestId: 'req-1',
            end: true,
        ));

        expect($result)->toBeInstanceOf(LlmInferenceHTTPResponseChunkResult::class)
            ->and($result->accepted)->toBeTrue();
    });

    it('calls llmInference.httpResponseChunk with array params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'llmInference.httpResponseChunk',
                Mockery::on(fn ($p) => $p['data'] === 'partial'),
            )
            ->andReturn(['accepted' => true]);

        $pending = new PendingServerLlmInference($client);
        $result = $pending->httpResponseChunk([
            'data' => 'partial',
            'requestId' => 'req-3',
        ]);

        expect($result->accepted)->toBeTrue();
    });
});
