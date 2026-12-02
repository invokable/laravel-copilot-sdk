<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\AgentFileLocation;
use Revolution\Copilot\Enums\AgentToolCategoryId;
use Revolution\Copilot\Enums\SpawnAgentNameValidationReason;
use Revolution\Copilot\Enums\SpawnCwdValidationReason;
use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingProvider;
use Revolution\Copilot\Rpc\PendingProviderModels;
use Revolution\Copilot\Rpc\PendingProviders;
use Revolution\Copilot\Rpc\PendingServerAgents;
use Revolution\Copilot\Rpc\PendingServerInstructions;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Types\ProviderModelConfig;
use Revolution\Copilot\Types\Rpc\AgentDiscoveryPathList;
use Revolution\Copilot\Types\Rpc\AgentsCreateFileRequest;
use Revolution\Copilot\Types\Rpc\AgentsCustomAgentInitialModelDecisionRequest;
use Revolution\Copilot\Types\Rpc\AgentsGenerateFileContentRequest;
use Revolution\Copilot\Types\Rpc\AgentsGetAvailableBuiltinsRequest;
use Revolution\Copilot\Types\Rpc\AgentsGetBuiltinDefinitionRequest;
use Revolution\Copilot\Types\Rpc\AgentsGetBuiltinListingDefinitionRequest;
use Revolution\Copilot\Types\Rpc\AgentsGetDiscoveryPathsRequest;
use Revolution\Copilot\Types\Rpc\AgentsValidateNameRequest;
use Revolution\Copilot\Types\Rpc\AgentsValidateSpawnAgentNameRequest;
use Revolution\Copilot\Types\Rpc\AgentsValidateSpawnCwdRequest;
use Revolution\Copilot\Types\Rpc\InstructionDiscoveryPathList;
use Revolution\Copilot\Types\Rpc\InstructionsGetDiscoveryPathsRequest;
use Revolution\Copilot\Types\Rpc\ModelProviderDiscoverRequest;
use Revolution\Copilot\Types\Rpc\ModelProviderInstanceReference;
use Revolution\Copilot\Types\Rpc\ProviderEndpoint;
use Revolution\Copilot\Types\Rpc\ProviderGetEndpointRequest;
use Revolution\Copilot\Types\Rpc\ProviderStatus;
use Revolution\Copilot\Types\Rpc\SavedProviderConfigurationProviderInput;
use Revolution\Copilot\Types\Rpc\ServerAgentList;
use Revolution\Copilot\Types\Rpc\ServerInstructionSourceList;
use Revolution\Copilot\Types\Rpc\SessionProvidersModelsDiagnoseRequest;
use Revolution\Copilot\Types\Rpc\SessionProvidersModelsDiagnoseResult;
use Revolution\Copilot\Types\Rpc\SessionProvidersModelsListDiscoveredResult;
use Revolution\Copilot\Types\Rpc\SessionProviderUpdateModelRequest;
use Revolution\Copilot\Types\Rpc\SessionProviderUpdateProviderRequest;
use Revolution\Copilot\Types\Rpc\SpawnValidatableAgent;

describe('PendingServerAgents', function () {
    it('calls agents.discover and returns ServerAgentList', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('agents.discover', Mockery::type('array'))
            ->andReturn(['agents' => []]);

        $pending = new PendingServerAgents($client);
        $result = $pending->discover();

        expect($result)->toBeInstanceOf(ServerAgentList::class);
    });

    it('calls agents.getDiscoveryPaths and returns AgentDiscoveryPathList', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'agents.getDiscoveryPaths',
                Mockery::type('array'),
            )
            ->andReturn(['paths' => []]);

        $pending = new PendingServerAgents($client);
        $result = $pending->getDiscoveryPaths();

        expect($result)->toBeInstanceOf(AgentDiscoveryPathList::class);
    });

    it('accepts AgentsGetDiscoveryPathsRequest object', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('agents.getDiscoveryPaths', Mockery::type('array'))
            ->andReturn(['paths' => []]);

        $pending = new PendingServerAgents($client);
        $req = new AgentsGetDiscoveryPathsRequest(excludeHostAgents: true);
        $result = $pending->getDiscoveryPaths($req);

        expect($result)->toBeInstanceOf(AgentDiscoveryPathList::class);
    });

    it('returns built-in agent metadata and applies custom-agent model decisions', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('agents.getBuiltins', [])
            ->andReturn([
                'names' => ['explore'],
                'disableableNames' => ['explore'],
                'yamlBasedNames' => ['explore'],
            ]);
        $client->shouldReceive('request')
            ->once()
            ->with('agents.getAvailableBuiltins', ['featureFlags' => ['flag' => true], 'context' => 'chat'])
            ->andReturn(['agents' => [['name' => 'explore', 'description' => 'Explore code']]]);
        $client->shouldReceive('request')
            ->once()
            ->with('agents.getBuiltinDefinition', ['name' => 'explore'])
            ->andReturn(['definitionJson' => '{"name":"explore"}']);
        $client->shouldReceive('request')
            ->once()
            ->with('agents.getBuiltinListingDefinition', ['name' => 'explore'])
            ->andReturn(['definitionJson' => '{"name":"explore"}']);
        $client->shouldReceive('request')
            ->once()
            ->with('agents.customAgentInitialModelDecision', [
                'agentModelsJson' => '["model-a","model-b"]',
                'availableModelsJson' => '[{"id":"model-b"}]',
            ])
            ->andReturn(['targetModel' => 'model-b', 'reasoningEffort' => 'high']);

        $pending = new PendingServerAgents($client);
        $builtins = $pending->getBuiltins();
        $available = $pending->getAvailableBuiltins(new AgentsGetAvailableBuiltinsRequest(
            featureFlags: ['flag' => true],
            context: 'chat',
        ));
        $definition = $pending->getBuiltinDefinition(new AgentsGetBuiltinDefinitionRequest('explore'));
        $listing = $pending->getBuiltinListingDefinition(new AgentsGetBuiltinListingDefinitionRequest('explore'));
        $decision = $pending->customAgentInitialModelDecision(new AgentsCustomAgentInitialModelDecisionRequest(
            agentModelsJson: '["model-a","model-b"]',
            availableModelsJson: '[{"id":"model-b"}]',
        ));

        expect($builtins->disableableNames)->toBe(['explore'])
            ->and($available->agents[0]->name)->toBe('explore')
            ->and($definition->definitionJson)->toBe('{"name":"explore"}')
            ->and($listing->definitionJson)->toBe('{"name":"explore"}')
            ->and($decision->targetModel)->toBe('model-b')
            ->and($decision->reasoningEffort)->toBe('high');
    });
});

describe('PendingServerAgents file creation', function () {
    it('validates spawn names using typed and array parameters', function () {
        $params = ['name' => 'review', 'customAgents' => [['name' => 'review', 'id' => 'team/review']], 'builtinNames' => ['explore']];
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->twice()
            ->with('agents.validateSpawnAgentName', $params)
            ->andReturn(['ok' => true], ['ok' => false, 'reason' => 'unknown-agent', 'message' => 'Unknown agent']);
        $agents = new PendingServerAgents($client);

        $success = $agents->validateSpawnAgentName(new AgentsValidateSpawnAgentNameRequest(
            'review', [new SpawnValidatableAgent('review', 'team/review')], ['explore'],
        ));
        $failure = $agents->validateSpawnAgentName($params);

        expect($success->toArray())->toBe(['ok' => true])
            ->and($failure->ok)->toBeFalse()
            ->and($failure->reason)->toBe(SpawnAgentNameValidationReason::UnknownAgent)
            ->and($failure->message)->toBe('Unknown agent');
    });

    it('validates spawn directories using typed and array parameters', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->twice()
            ->with('agents.validateSpawnCwd', ['cwd' => '/workspace'])
            ->andReturn(['ok' => true], ['ok' => false, 'reason' => 'cwd-not-found', 'message' => 'Not found']);
        $agents = new PendingServerAgents($client);

        $success = $agents->validateSpawnCwd(new AgentsValidateSpawnCwdRequest('/workspace'));
        $failure = $agents->validateSpawnCwd(['cwd' => '/workspace']);

        expect($success->toArray())->toBe(['ok' => true])
            ->and($failure->ok)->toBeFalse()
            ->and($failure->reason)->toBe(SpawnCwdValidationReason::CwdNotFound)
            ->and($failure->message)->toBe('Not found');
    });

    it('propagates spawn validation RPC errors', function (string $method, string $wireMethod, array $params) {
        $exception = new JsonRpcException(-32603, 'RPC failed');
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()->with($wireMethod, $params)->andThrow($exception);

        try {
            (new PendingServerAgents($client))->$method($params);
            $this->fail('Expected the RPC exception.');
        } catch (JsonRpcException $caught) {
            expect($caught)->toBe($exception);
        }
    })->with([
        ['validateSpawnAgentName', 'agents.validateSpawnAgentName', ['name' => 'review', 'customAgents' => [], 'builtinNames' => []]],
        ['validateSpawnCwd', 'agents.validateSpawnCwd', ['cwd' => '/workspace']],
    ]);

    it('validates a proposed agent name', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('agents.validateName', ['name' => 'Code Review'])
            ->andReturn(['valid' => true]);

        $result = (new PendingServerAgents($client))->validateName(
            new AgentsValidateNameRequest('Code Review'),
        );

        expect($result->valid)->toBeTrue();
    });

    it('returns typed selectable tool categories', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('agents.listToolCategories', [])
            ->andReturn(['categories' => [[
                'id' => 'shell',
                'label' => 'Shell',
                'tools' => ['run'],
            ]]]);

        $result = (new PendingServerAgents($client))->listToolCategories();

        expect($result->categories[0]->id)->toBe(AgentToolCategoryId::Shell)
            ->and($result->categories[0]->tools)->toBe(['run']);
    });

    it('generates agent definition Markdown', function () {
        $request = new AgentsGenerateFileContentRequest(
            name: 'Code Review',
            description: 'Reviews changes',
            tools: ['read_file'],
            instructions: 'Review the code.',
        );
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('agents.generateFileContent', [
                'name' => 'Code Review',
                'description' => 'Reviews changes',
                'tools' => ['read_file'],
                'instructions' => 'Review the code.',
            ])
            ->andReturn(['content' => "---\nname: Code Review\n---"]);

        $result = (new PendingServerAgents($client))->generateFileContent($request);

        expect($result->content)->toBe("---\nname: Code Review\n---");
    });

    it('creates an agent definition file', function () {
        $request = new AgentsCreateFileRequest(
            name: 'Code Review',
            description: 'Reviews changes',
            instructions: 'Review the code.',
            enabledCategories: [AgentToolCategoryId::Read, AgentToolCategoryId::Edit],
            location: AgentFileLocation::Project,
            projectPath: '/workspace',
            userConfigDir: '/home/user/.copilot',
        );
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('agents.createFile', [
                'name' => 'Code Review',
                'description' => 'Reviews changes',
                'instructions' => 'Review the code.',
                'enabledCategories' => ['read', 'edit'],
                'location' => 'project',
                'projectPath' => '/workspace',
                'userConfigDir' => '/home/user/.copilot',
            ])
            ->andReturn(['kind' => 'success', 'filePath' => '/workspace/.github/agents/code-review.md']);

        $result = (new PendingServerAgents($client))->createFile($request);

        expect($result->kind->value)->toBe('success')
            ->and($result->filePath)->toBe('/workspace/.github/agents/code-review.md');
    });
});

describe('PendingServerInstructions', function () {
    it('calls instructions.discover and returns ServerInstructionSourceList', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('instructions.discover', Mockery::type('array'))
            ->andReturn(['sources' => []]);

        $pending = new PendingServerInstructions($client);
        $result = $pending->discover();

        expect($result)->toBeInstanceOf(ServerInstructionSourceList::class);
    });

    it('calls instructions.getDiscoveryPaths and returns InstructionDiscoveryPathList', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'instructions.getDiscoveryPaths',
                Mockery::type('array'),
            )
            ->andReturn(['paths' => []]);

        $pending = new PendingServerInstructions($client);
        $result = $pending->getDiscoveryPaths();

        expect($result)->toBeInstanceOf(InstructionDiscoveryPathList::class);
    });

    it('accepts InstructionsGetDiscoveryPathsRequest object', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('instructions.getDiscoveryPaths', Mockery::type('array'))
            ->andReturn(['paths' => []]);

        $pending = new PendingServerInstructions($client);
        $req = new InstructionsGetDiscoveryPathsRequest(excludeHostInstructions: true);
        $result = $pending->getDiscoveryPaths($req);

        expect($result)->toBeInstanceOf(InstructionDiscoveryPathList::class);
    });
});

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
