<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\AgentFileLocation;
use Revolution\Copilot\Enums\AgentToolCategoryId;
use Revolution\Copilot\Enums\SpawnAgentNameValidationReason;
use Revolution\Copilot\Enums\SpawnCwdValidationReason;
use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingServerAgents;
use Revolution\Copilot\Types\Rpc\AgentsCreateFileRequest;
use Revolution\Copilot\Types\Rpc\AgentsGenerateFileContentRequest;
use Revolution\Copilot\Types\Rpc\AgentsValidateNameRequest;
use Revolution\Copilot\Types\Rpc\AgentsValidateSpawnAgentNameRequest;
use Revolution\Copilot\Types\Rpc\AgentsValidateSpawnCwdRequest;
use Revolution\Copilot\Types\Rpc\SpawnValidatableAgent;

describe('PendingServerAgents spawn validation and agent file generation', function () {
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
