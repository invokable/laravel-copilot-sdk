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

    it('propagates RPC exceptions from each operation', function (string $method) {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()->andThrow(new JsonRpcException(-32000, 'failed'));
        $tools = new PendingTools($client, 'actual');
        match ($method) {
            'getBuiltinDescriptors' => $tools->getBuiltinDescriptors(),
            'getBuiltinAgentFlagOverrides' => $tools->getBuiltinAgentFlagOverrides(),
            'taskCompleteEventData' => $tools->taskCompleteEventData(['toolArgs' => null, 'finalResult' => ['textResultForLlm' => 'done']]),
        };
    })->with(['getBuiltinDescriptors', 'getBuiltinAgentFlagOverrides', 'taskCompleteEventData'])->throws(JsonRpcException::class, 'failed');
});
