<?php

declare(strict_types=1);

use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingTools;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Types\Rpc\TaskCompleteData;
use Revolution\Copilot\Types\Rpc\ToolResultExpanded;
use Revolution\Copilot\Types\Rpc\ToolsGetBuiltinAgentFlagOverridesResult;
use Revolution\Copilot\Types\Rpc\ToolsGetBuiltinDescriptorsRequest;
use Revolution\Copilot\Types\Rpc\ToolsGetBuiltinDescriptorsResult;
use Revolution\Copilot\Types\Rpc\ToolsTaskCompleteEventDataRequest;

describe('built-in session tool RPCs', function () {
    it('sends descriptor options from typed and array parameters with the session scope', function (bool $typed) {
        $options = [
            'reduceUserIntervention' => false, 'includeAuthor' => true, 'skillEmbeddingEnabled' => true,
            'shellConfig' => [
                'shellType' => 'bash', 'displayName' => 'Bash', 'shellToolName' => 'bash',
                'readShellToolName' => 'read', 'stopShellToolName' => 'stop',
                'listShellsToolName' => 'list', 'descriptionLines' => ['line'],
            ],
            'shellSupportsPowerShell7Syntax' => false, 'shellTimeoutMs' => 3.5,
            'backgroundTaskNotificationsEnabled' => false,
        ];
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('session.tools.getBuiltinDescriptors', [...$options, 'sessionId' => 'actual'])
            ->andReturn(['tools' => []]);
        $params = $typed ? ToolsGetBuiltinDescriptorsRequest::fromArray($options) : [...$options, 'sessionId' => 'wrong'];
        $result = (new SessionRpc($client, 'actual'))->tools()->getBuiltinDescriptors($params);
        expect($result)->toBeInstanceOf(ToolsGetBuiltinDescriptorsResult::class)
            ->and($result->tools)->toBe([]);
    })->with([true, false]);

    it('defaults descriptor parameters and retrieves agent flag overrides', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()->with('session.tools.getBuiltinDescriptors', ['sessionId' => 'actual'])->andReturn(['tools' => []]);
        $client->shouldReceive('request')->once()->with('session.tools.getBuiltinAgentFlagOverrides', ['sessionId' => 'actual'])->andReturn(['removeTaskSubagent' => true]);
        $tools = new PendingTools($client, 'actual');

        expect($tools->getBuiltinDescriptors())->toBeInstanceOf(ToolsGetBuiltinDescriptorsResult::class)
            ->and($tools->getBuiltinAgentFlagOverrides())->toBeInstanceOf(ToolsGetBuiltinAgentFlagOverridesResult::class)
            ->removeTaskSubagent->toBeTrue();
    });

    it('projects task completion with typed and array parameters and preserves JSON values', function (bool $typed, mixed $args) {
        $finalResult = ['textResultForLlm' => 'done', 'resultType' => 'success'];
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('session.tools.taskCompleteEventData', ['toolArgs' => $args, 'finalResult' => $finalResult, 'sessionId' => 'actual'])
            ->andReturn(['success' => true, 'summary' => 'done']);
        $params = $typed
            ? new ToolsTaskCompleteEventDataRequest($args, ToolResultExpanded::fromArray($finalResult))
            : ['toolArgs' => $args, 'finalResult' => $finalResult, 'sessionId' => 'wrong'];
        $result = (new PendingTools($client, 'actual'))->taskCompleteEventData($params);
        expect($result)->toBeInstanceOf(TaskCompleteData::class)
            ->and($result->toArray())->toBe(['success' => true, 'summary' => 'done']);
    })->with([[true, []], [false, (object) []], [false, null], [true, ['x' => 1]]]);

    it('sends an empty mcpMeta object rather than an array', function (bool $typed) {
        $finalResult = ['textResultForLlm' => 'done', 'resultType' => 'success', 'mcpMeta' => []];
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('session.tools.taskCompleteEventData', Mockery::on(function (array $params): bool {
                $json = json_encode($params, JSON_THROW_ON_ERROR);

                return str_contains($json, '"toolArgs":[]')
                    && str_contains($json, '"mcpMeta":{}')
                    && $params['sessionId'] === 'actual';
            }))
            ->andReturn([]);
        $params = $typed
            ? new ToolsTaskCompleteEventDataRequest([], ToolResultExpanded::fromArray($finalResult))
            : ['toolArgs' => [], 'finalResult' => $finalResult];

        expect((new PendingTools($client, 'actual'))->taskCompleteEventData($params))->toBeInstanceOf(TaskCompleteData::class);
    })->with([true, false]);

    it('accepts explicit metadata objects in array parameters', function (stdClass $metadata) {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('session.tools.taskCompleteEventData', Mockery::on(function (array $params) use ($metadata): bool {
                return json_encode($params['finalResult']['mcpMeta'], JSON_THROW_ON_ERROR) === json_encode($metadata, JSON_THROW_ON_ERROR);
            }))
            ->andReturn([]);

        expect((new PendingTools($client, 'actual'))->taskCompleteEventData([
            'toolArgs' => null,
            'finalResult' => ['textResultForLlm' => 'done', 'resultType' => 'success', 'mcpMeta' => $metadata],
        ]))->toBeInstanceOf(TaskCompleteData::class);
    })->with([[(object) []], [(object) ['nested' => (object) [], 'list' => []]], [(object) ['0' => 'label']]]);

    it('propagates RPC exceptions from each operation', function (string $method) {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()->andThrow(new JsonRpcException(-32000, 'failed'));
        $tools = new PendingTools($client, 'actual');
        match ($method) {
            'getBuiltinDescriptors' => $tools->getBuiltinDescriptors(),
            'getBuiltinAgentFlagOverrides' => $tools->getBuiltinAgentFlagOverrides(),
            'taskCompleteEventData' => $tools->taskCompleteEventData(['toolArgs' => null, 'finalResult' => ['textResultForLlm' => 'done', 'resultType' => 'success']]),
        };
    })->with(['getBuiltinDescriptors', 'getBuiltinAgentFlagOverrides', 'taskCompleteEventData'])->throws(JsonRpcException::class, 'failed');
});
