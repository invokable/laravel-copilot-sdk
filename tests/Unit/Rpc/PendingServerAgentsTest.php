<?php

declare(strict_types=1);

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingServerAgents;
use Revolution\Copilot\Types\Rpc\AgentDiscoveryPathList;
use Revolution\Copilot\Types\Rpc\AgentsCustomAgentInitialModelDecisionRequest;
use Revolution\Copilot\Types\Rpc\AgentsGetAvailableBuiltinsRequest;
use Revolution\Copilot\Types\Rpc\AgentsGetBuiltinDefinitionRequest;
use Revolution\Copilot\Types\Rpc\AgentsGetBuiltinListingDefinitionRequest;
use Revolution\Copilot\Types\Rpc\AgentsGetDiscoveryPathsRequest;
use Revolution\Copilot\Types\Rpc\ServerAgentList;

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
