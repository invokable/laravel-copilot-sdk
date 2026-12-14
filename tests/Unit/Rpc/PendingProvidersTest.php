<?php

declare(strict_types=1);

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingProviderModels;
use Revolution\Copilot\Rpc\PendingProviders;
use Revolution\Copilot\Types\Rpc\ModelProviderDiscoverRequest;
use Revolution\Copilot\Types\Rpc\ModelProviderInstanceReference;

describe('PendingProviders', function () {
    it('discovers a provider and prepares a model configuration with the session id', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.providers.discover', [
                'adapterId' => 'ollama',
                'input' => ['endpoint' => 'http://localhost:11434'],
                'sessionId' => 'session-1',
            ])
            ->andReturn(['instances' => [], 'outcome' => ['code' => 'absent']]);
        $client->shouldReceive('request')
            ->once()
            ->with('session.providers.models.prepareConfiguration', Mockery::on(
                fn (array $params) => $params['sessionId'] === 'session-1'
                    && $params['instance']['displayName'] === 'Local'
                    && $params['model']['id'] === 'model-x',
            ))
            ->andReturn([
                'provider' => ['name' => 'local'],
                'model' => ['id' => 'model-x'],
                'providerDisposition' => 'add',
                'modelDisposition' => 'add',
                'selectionId' => 'local/model-x',
            ]);

        $providers = new PendingProviders($client, 'session-1');
        $discovery = $providers->discover(new ModelProviderDiscoverRequest(
            adapterId: 'ollama',
            input: ['endpoint' => 'http://localhost:11434'],
        ));
        $plan = (new PendingProviderModels($client, 'session-1'))->prepareConfiguration(
            ['displayName' => 'Local', 'reference' => [
                'adapterId' => 'ollama',
                'id' => 'instance-1',
                'managementEndpoint' => 'http://localhost:11434',
                'providerKind' => 'ollama',
            ]],
            ['id' => 'model-x'],
        );

        expect($discovery->outcome?->code)->toBe('absent')
            ->and($plan->selectionId)->toBe('local/model-x');
    });

    it('sends provider instance references to status and model-list methods', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $reference = [
            'adapterId' => 'ollama',
            'id' => 'instance-1',
            'managementEndpoint' => 'http://localhost:11434',
            'providerKind' => 'ollama',
        ];
        $client->shouldReceive('request')
            ->once()
            ->with('session.providers.getStatus', [
                'sessionId' => 'session-2',
                'instance' => $reference,
            ])
            ->andReturn(['status' => 'ready', 'version' => '1.2']);
        $client->shouldReceive('request')
            ->once()
            ->with('session.providers.models.list', [
                'sessionId' => 'session-2',
                'instance' => $reference,
            ])
            ->andReturn(['models' => [['id' => 'model-x']]]);

        $providers = new PendingProviders($client, 'session-2');
        $providerReference = new ModelProviderInstanceReference(...$reference);
        $status = $providers->getStatus($providerReference);
        $models = $providers->models()->list($providerReference);

        expect($status->status)->toBe('ready')
            ->and($models->models[0]->id)->toBe('model-x');
    });
});
