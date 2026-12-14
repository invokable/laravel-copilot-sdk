<?php

declare(strict_types=1);

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingProvider;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Types\ProviderModelConfig;
use Revolution\Copilot\Types\Rpc\ProviderEndpoint;
use Revolution\Copilot\Types\Rpc\ProviderGetEndpointRequest;
use Revolution\Copilot\Types\Rpc\ProviderStatus;
use Revolution\Copilot\Types\Rpc\SavedProviderConfigurationProviderInput;
use Revolution\Copilot\Types\Rpc\SessionProviderUpdateModelRequest;
use Revolution\Copilot\Types\Rpc\SessionProviderUpdateProviderRequest;

describe('PendingProvider', function () {
    it('updates session provider settings using typed or array input without credentials', function () {
        $provider = new SavedProviderConfigurationProviderInput(
            name: 'example',
            baseUrl: 'https://example.test/v1',
            wireApi: 'chat',
            azure: ['apiVersion' => '2024-01-01'],
        );
        $payload = ['provider' => $provider->toArray()];
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->twice()
            ->with('session.provider.updateProvider', [...$payload, 'sessionId' => 'session-xyz'])
            ->andReturnNull();

        $rpc = (new SessionRpc($client, 'session-xyz'))->provider();
        $rpc->updateProvider(new SessionProviderUpdateProviderRequest($provider));
        $rpc->updateProvider([
            'provider' => [...$provider->toArray(), 'apiKey' => 'ignored', 'headers' => ['x-test' => 'ignored']],
            'credential' => 'ignored',
            'sessionId' => 'other-session',
        ]);

        expect(SessionProviderUpdateProviderRequest::fromArray($payload)->toArray())->toBe($payload)
            ->and(SessionProviderUpdateProviderRequest::fromArray(['provider' => $provider])->toArray())->toBe($payload);
    });

    it('updates a session model using typed or array input', function () {
        $modelPayload = [
            'id' => 'model',
            'provider' => 'example',
            'wireModel' => 'wire-model',
            'maxOutputTokens' => 100,
            'capabilities' => ['supports' => ['vision' => true]],
        ];
        $model = ProviderModelConfig::fromArray($modelPayload);
        $payload = ['model' => $modelPayload];
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->twice()
            ->with('session.provider.updateModel', [...$payload, 'sessionId' => 'session-xyz'])
            ->andReturnNull();

        $rpc = (new SessionRpc($client, 'session-xyz'))->provider();
        $rpc->updateModel(new SessionProviderUpdateModelRequest($model));
        $rpc->updateModel([...$payload, 'sessionId' => 'other-session']);

        expect(SessionProviderUpdateModelRequest::fromArray($payload)->toArray())->toBe($payload)
            ->and(SessionProviderUpdateModelRequest::fromArray(['model' => $model])->toArray())->toBe($payload);
    });

    it('calls session.provider.getStatus and returns ProviderStatus', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.provider.getStatus', ['sessionId' => 'session-xyz'])
            ->andReturn(['hasCustomProvider' => true]);

        $result = (new PendingProvider($client, 'session-xyz'))->getStatus();

        expect($result)->toBeInstanceOf(ProviderStatus::class)
            ->and($result->hasCustomProvider)->toBeTrue();
    });

    it('calls session.provider.getEndpoint and returns ProviderEndpoint', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.provider.getEndpoint',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-xyz'),
            )
            ->andReturn([
                'baseUrl' => 'https://api.openai.com/v1',
                'type' => 'openai',
                'headers' => [],
            ]);

        $pending = new PendingProvider($client, 'session-xyz');
        $result = $pending->getEndpoint();

        expect($result)->toBeInstanceOf(ProviderEndpoint::class)
            ->and($result->baseUrl)->toBe('https://api.openai.com/v1')
            ->and($result->type)->toBe('openai');
    });

    it('accepts ProviderGetEndpointRequest object', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.provider.getEndpoint',
                Mockery::on(fn ($params) => isset($params['sessionId']) && isset($params['modelId'])),
            )
            ->andReturn([
                'baseUrl' => 'https://api.example.com',
                'type' => 'custom',
                'headers' => [],
            ]);

        $pending = new PendingProvider($client, 'session-abc');
        $req = new ProviderGetEndpointRequest(modelId: 'gpt-5');
        $result = $pending->getEndpoint($req);

        expect($result)->toBeInstanceOf(ProviderEndpoint::class);
    });

    it('accepts array params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.provider.getEndpoint',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-def'),
            )
            ->andReturn(['baseUrl' => 'https://api.example.com', 'type' => 'custom', 'headers' => []]);

        $pending = new PendingProvider($client, 'session-def');
        $result = $pending->getEndpoint(['model' => 'claude-3']);

        expect($result)->toBeInstanceOf(ProviderEndpoint::class);
    });
});
