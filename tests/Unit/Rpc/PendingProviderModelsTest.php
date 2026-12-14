<?php

declare(strict_types=1);

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingProviderModels;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Types\Rpc\SessionProvidersModelsDiagnoseRequest;
use Revolution\Copilot\Types\Rpc\SessionProvidersModelsDiagnoseResult;
use Revolution\Copilot\Types\Rpc\SessionProvidersModelsListDiscoveredResult;

describe('PendingProviderModels', function () {
    it('lists discovered model selection ids for the session', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.providers.models.listDiscovered', ['sessionId' => 'session-3'])
            ->andReturn(['selectionIds' => ['ollama/model-b', 'ollama/model-a']]);

        $result = (new SessionRpc($client, 'session-3'))->providers()->models()->listDiscovered();

        expect($result)->toBeInstanceOf(SessionProvidersModelsListDiscoveredResult::class)
            ->and($result->selectionIds)->toBe(['ollama/model-b', 'ollama/model-a']);
    });

    it('diagnoses cached model availability with the session and provider ids', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.providers.models.diagnose', [
                'selectionId' => 'ollama/model-x',
                'providerId' => 'ollama',
                'sessionId' => 'session-3',
            ])
            ->andReturn(['available' => true]);

        $result = (new PendingProviderModels($client, 'session-3'))->diagnose(
            new SessionProvidersModelsDiagnoseRequest(
                selectionId: 'ollama/model-x',
                providerId: 'ollama',
            ),
        );

        expect($result)->toBeInstanceOf(SessionProvidersModelsDiagnoseResult::class)
            ->and($result->available)->toBeTrue();
    });

    it('omits the provider id and returns null availability when no cached row exists', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.providers.models.diagnose', [
                'selectionId' => 'ollama/model-x',
                'sessionId' => 'session-4',
            ])
            ->andReturn([]);

        $result = (new PendingProviderModels($client, 'session-4'))->diagnose([
            'selectionId' => 'ollama/model-x',
        ]);

        expect($result->available)->toBeNull()
            ->and($result->toArray())->toBe([]);
    });

    it('preserves false availability when serializing the result', function () {
        $result = SessionProvidersModelsDiagnoseResult::fromArray(['available' => false]);

        expect($result->available)->toBeFalse()
            ->and($result->toArray())->toBe(['available' => false]);
    });
});
