<?php

declare(strict_types=1);

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;
use Revolution\Copilot\Client;
use Revolution\Copilot\Enums\ConnectionState;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Process\ProcessManager;
use Revolution\Copilot\Protocol;
use Revolution\Copilot\Transport\StdioTransport;
use Revolution\Copilot\Types\ModelInfo;
use Revolution\Copilot\Types\Rpc\DecisionModelInfo;

function createConnectedManagesModelsClient(JsonRpcClient $rpcClient, array $options = []): Client
{
    $client = new Client($options);

    (new ReflectionProperty(Client::class, 'rpcClient'))->setValue($client, $rpcClient);
    (new ReflectionProperty(Client::class, 'state'))->setValue($client, ConnectionState::CONNECTED);

    return $client;
}

describe('ManagesModels', function () {
    it('returns RPC models as model information objects', function () {
        $rpcClient = Mockery::mock(JsonRpcClient::class);
        $rpcClient->shouldReceive('request')
            ->once()
            ->with('models.list')
            ->andReturn(['models' => [[
                'id' => 'gpt-4.1',
                'name' => 'GPT-4.1',
                'capabilities' => [
                    'supports' => ['vision' => true],
                    'limits' => ['max_context_window_tokens' => 100000],
                ],
            ]]]);
        $lock = Mockery::mock(Lock::class);
        $lock->shouldReceive('block')
            ->once()
            ->with(5, Mockery::type(Closure::class))
            ->andReturnUsing(fn (int $seconds, Closure $callback): array => $callback());
        Cache::shouldReceive('lock')
            ->once()
            ->with('copilot-models-lock', 10)
            ->andReturn($lock);
        Cache::shouldReceive('remember')
            ->once()
            ->withArgs(fn (string $key, DateTimeInterface $expiration, Closure $callback): bool => str_starts_with($key, 'copilot-models-cache:'))
            ->andReturnUsing(fn (string $key, DateTimeInterface $expiration, Closure $callback): array => $callback());
        Cache::shouldReceive('forget')->zeroOrMoreTimes();

        $client = createConnectedManagesModelsClient($rpcClient, ['model' => 'gpt-4.1']);
        $models = $client->listModels();

        expect($models)->toHaveCount(1)
            ->and($models[0])->toBeInstanceOf(ModelInfo::class)
            ->and($models[0]->id)->toBe('gpt-4.1')
            ->and($models[0]->capabilities->supportsVision())->toBeTrue();
    });

    it('returns an empty list when the RPC response has no models', function () {
        $rpcClient = Mockery::mock(JsonRpcClient::class);
        $rpcClient->shouldReceive('request')
            ->once()
            ->with('models.list')
            ->andReturn([]);
        $lock = Mockery::mock(Lock::class);
        $lock->shouldReceive('block')
            ->once()
            ->with(5, Mockery::type(Closure::class))
            ->andReturnUsing(fn (int $seconds, Closure $callback): array => $callback());
        Cache::shouldReceive('lock')
            ->once()
            ->with('copilot-models-lock', 10)
            ->andReturn($lock);
        Cache::shouldReceive('remember')
            ->once()
            ->withArgs(fn (string $key, DateTimeInterface $expiration, Closure $callback): bool => str_starts_with($key, 'copilot-models-cache:'))
            ->andReturnUsing(fn (string $key, DateTimeInterface $expiration, Closure $callback): array => $callback());
        Cache::shouldReceive('forget')->zeroOrMoreTimes();

        $client = createConnectedManagesModelsClient($rpcClient);

        expect($client->listModels())->toBeEmpty();
    });

    it('returns decision models from the runtime as decision model information objects', function () {
        $rpcClient = Mockery::mock(JsonRpcClient::class);
        $rpcClient->shouldReceive('request')
            ->once()
            ->with('models.list')
            ->andReturn(['decisionModels' => [[
                'id' => 'decision-model',
                'name' => 'Decision Model',
                'isDefault' => true,
                'limits' => ['max_input_tokens' => 1000],
                'supportsRefusals' => true,
            ]]]);

        $client = createConnectedManagesModelsClient($rpcClient);

        $models = $client->listDecisionModels();

        expect($models)->toHaveCount(1)
            ->and($models[0])->toBeInstanceOf(DecisionModelInfo::class)
            ->and($models[0]->id)->toBe('decision-model')
            ->and($models[0]->isDefault)->toBeTrue();
    });

    it('returns an empty decision model list when the runtime omits decisionModels', function () {
        $rpcClient = Mockery::mock(JsonRpcClient::class);
        $rpcClient->shouldReceive('request')
            ->once()
            ->with('models.list')
            ->andReturn(['models' => []]);

        $client = createConnectedManagesModelsClient($rpcClient);

        expect($client->listDecisionModels())->toBeEmpty();
    });

    it('queries the runtime for decision models even when a list models handler is set', function () {
        $rpcClient = Mockery::mock(JsonRpcClient::class);
        $rpcClient->shouldReceive('request')
            ->once()
            ->with('models.list')
            ->andReturn(['decisionModels' => [[
                'id' => 'decision-model',
                'name' => 'Decision Model',
                'isDefault' => false,
                'limits' => [],
                'supportsRefusals' => false,
            ]]]);

        $client = createConnectedManagesModelsClient($rpcClient);
        $client->listModelsUsing(fn () => []);

        expect($client->listDecisionModels()[0]->id)->toBe('decision-model');
    });

    it('starts a disconnected client before listing decision models even with a handler', function () {
        $processManager = Mockery::mock(ProcessManager::class);
        $processManager->shouldReceive('start')->once()->ordered();
        $processManager->shouldReceive('getStdioTransport')->once()->andReturn(Mockery::mock(StdioTransport::class));

        $rpcClient = Mockery::mock(JsonRpcClient::class);
        $rpcClient->shouldReceive('start')->once();
        $rpcClient->shouldReceive('setNotificationHandler')->once();
        $rpcClient->shouldReceive('setRequestHandler')->times(35);
        $rpcClient->shouldReceive('request')
            ->once()
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->ordered()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);
        $rpcClient->shouldReceive('request')
            ->once()
            ->with('models.list')
            ->ordered()
            ->andReturn(['decisionModels' => [[
                'id' => 'decision-model',
                'name' => 'Decision Model',
                'isDefault' => true,
                'limits' => [],
                'supportsRefusals' => false,
            ]]]);

        $this->app->bind(ProcessManager::class, fn () => $processManager);
        $this->app->bind(JsonRpcClient::class, fn () => $rpcClient);

        $client = new Client(['builtin_plugin_directories' => []]);
        $client->listModelsUsing(fn () => []);

        expect($client->listDecisionModels()[0]->id)->toBe('decision-model')
            ->and($client->getState())->toBe(ConnectionState::CONNECTED);
    });

    it('propagates startup failures without requesting decision models', function () {
        $processManager = Mockery::mock(ProcessManager::class);
        $processManager->shouldReceive('start')->once()->andThrow(new RuntimeException('Startup failed'));
        $this->app->bind(ProcessManager::class, fn () => $processManager);

        $client = new Client;

        expect(fn () => $client->listDecisionModels())
            ->toThrow(RuntimeException::class, 'Startup failed')
            ->and($client->getState())->toBe(ConnectionState::ERROR);
    });

    it('can list decision models from within a list models handler', function () {
        $rpcClient = Mockery::mock(JsonRpcClient::class);
        $rpcClient->shouldReceive('request')
            ->once()
            ->with('models.list')
            ->andReturn(['decisionModels' => [[
                'id' => 'decision-model',
                'name' => 'Decision Model',
                'isDefault' => false,
                'limits' => [],
                'supportsRefusals' => false,
            ]]]);

        $client = createConnectedManagesModelsClient($rpcClient);
        $decisionModels = [];
        $client->listModelsUsing(function () use ($client, &$decisionModels): array {
            $decisionModels = $client->listDecisionModels();

            return [];
        });

        expect($client->listModels())->toBeEmpty()
            ->and($decisionModels)->toHaveCount(1)
            ->and($decisionModels[0])->toBeInstanceOf(DecisionModelInfo::class);
    });
});
