<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\SendMessageLifetime;
use Revolution\Copilot\Enums\SendMessagePosition;
use Revolution\Copilot\Enums\SendMessageRole;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingAgent;
use Revolution\Copilot\Rpc\PendingAutopilotObjective;
use Revolution\Copilot\Rpc\PendingCommands;
use Revolution\Copilot\Rpc\PendingEventLog;
use Revolution\Copilot\Rpc\PendingExtensions;
use Revolution\Copilot\Rpc\PendingFleet;
use Revolution\Copilot\Rpc\PendingHistory;
use Revolution\Copilot\Rpc\PendingInstructions;
use Revolution\Copilot\Rpc\PendingLimitPrediction;
use Revolution\Copilot\Rpc\PendingLog;
use Revolution\Copilot\Rpc\PendingMcp;
use Revolution\Copilot\Rpc\PendingMetadata;
use Revolution\Copilot\Rpc\PendingMode;
use Revolution\Copilot\Rpc\PendingModel;
use Revolution\Copilot\Rpc\PendingName;
use Revolution\Copilot\Rpc\PendingPermissions;
use Revolution\Copilot\Rpc\PendingPlan;
use Revolution\Copilot\Rpc\PendingPlugins;
use Revolution\Copilot\Rpc\PendingQueue;
use Revolution\Copilot\Rpc\PendingSandbox;
use Revolution\Copilot\Rpc\PendingSchedule;
use Revolution\Copilot\Rpc\PendingSessionContentExclusion;
use Revolution\Copilot\Rpc\PendingSessionDynamicContext;
use Revolution\Copilot\Rpc\PendingSessionTelemetry;
use Revolution\Copilot\Rpc\PendingSkills;
use Revolution\Copilot\Rpc\PendingTasks;
use Revolution\Copilot\Rpc\PendingTools;
use Revolution\Copilot\Rpc\PendingUi;
use Revolution\Copilot\Rpc\PendingWorkspaces;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Transport\StdioTransport;
use Revolution\Copilot\Types\Rpc\InterruptMainTurnRequest;
use Revolution\Copilot\Types\Rpc\InterruptMainTurnResult;
use Revolution\Copilot\Types\Rpc\SendMessageItem;
use Revolution\Copilot\Types\Rpc\SendMessagesRequest;
use Revolution\Copilot\Types\Rpc\SessionEscalateRequest;
use Revolution\Copilot\Types\Rpc\SessionEscalateResult;
use Revolution\Copilot\Types\Rpc\SessionSuspendRequest;

describe('SessionRpc', function () {
    it('returns PendingModel from model()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->model())->toBeInstanceOf(PendingModel::class);
    });

    it('returns PendingMode from mode()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->mode())->toBeInstanceOf(PendingMode::class);
    });

    it('returns PendingPlan from plan()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->plan())->toBeInstanceOf(PendingPlan::class);
    });

    it('returns PendingName from name()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->name())->toBeInstanceOf(PendingName::class);
    });

    it('returns PendingWorkspaces from workspaces()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->workspaces())->toBeInstanceOf(PendingWorkspaces::class);
    });

    it('returns PendingAutopilotObjective from autopilotObjective()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->autopilotObjective())->toBeInstanceOf(PendingAutopilotObjective::class);
    });

    it('returns PendingFleet from fleet()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->fleet())->toBeInstanceOf(PendingFleet::class);
    });

    it('returns PendingAgent from agent()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->agent())->toBeInstanceOf(PendingAgent::class);
    });

    it('returns PendingHistory from history()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->history())->toBeInstanceOf(PendingHistory::class);
    });

    it('returns PendingSessionTools from tools()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->tools())->toBeInstanceOf(PendingTools::class);
    });

    it('returns PendingSessionPermissions from permissions()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->permissions())->toBeInstanceOf(PendingPermissions::class);
    });

    it('returns PendingLog from log()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->log())->toBeInstanceOf(PendingLog::class);
    });

    it('returns PendingMetadata from metadata()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->metadata())->toBeInstanceOf(PendingMetadata::class);
    });

    it('returns PendingSessionContentExclusion from contentExclusion()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->contentExclusion())->toBeInstanceOf(PendingSessionContentExclusion::class);
    });

    it('returns PendingSessionDynamicContext from dynamicContext()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->dynamicContext())->toBeInstanceOf(PendingSessionDynamicContext::class);
    });

    it('returns PendingEventLog from eventLog()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->eventLog())->toBeInstanceOf(PendingEventLog::class);
    });

    it('returns PendingSkills from skills()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->skills())->toBeInstanceOf(PendingSkills::class);
    });

    it('returns PendingMcp from mcp()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->mcp())->toBeInstanceOf(PendingMcp::class);
    });

    it('returns PendingPlugins from plugins()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->plugins())->toBeInstanceOf(PendingPlugins::class);
    });

    it('returns PendingExtensions from extensions()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->extensions())->toBeInstanceOf(PendingExtensions::class);
    });

    it('returns PendingCommands from commands()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->commands())->toBeInstanceOf(PendingCommands::class);
    });

    it('returns PendingSandbox from sandbox()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->sandbox())->toBeInstanceOf(PendingSandbox::class);
    });

    it('returns PendingUi from ui()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->ui())->toBeInstanceOf(PendingUi::class);
    });

    it('returns PendingInstructions from instructions()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->instructions())->toBeInstanceOf(PendingInstructions::class);
    });

    it('returns PendingTasks from tasks()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->tasks())->toBeInstanceOf(PendingTasks::class);
    });

    it('returns PendingQueue from queue()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->queue())->toBeInstanceOf(PendingQueue::class);
    });

    it('returns PendingSchedule from schedule()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->schedule())->toBeInstanceOf(PendingSchedule::class);
    });

    it('returns PendingLimitPrediction from limitPrediction()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->limitPrediction())->toBeInstanceOf(PendingLimitPrediction::class);
    });

    it('returns PendingSessionTelemetry from telemetry()', function () {
        $rpc = new SessionRpc(createMockSessionRpcClient(), 'test-session');

        expect($rpc->telemetry())->toBeInstanceOf(PendingSessionTelemetry::class);
    });

    it('calls session.suspend via suspend()', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.suspend', ['sessionId' => 'test-session'])
            ->andReturn([]);

        $rpc = new SessionRpc($client, 'test-session');
        $rpc->suspend();
    });

    it('suspends with typed permission preservation options', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.suspend', [
                'preservePendingPermissions' => true,
                'sessionId' => 'test-session',
            ])
            ->andReturn([]);

        (new SessionRpc($client, 'test-session'))->suspend(
            new SessionSuspendRequest(preservePendingPermissions: true),
        );
    });

    it('uses the scoped session ID when suspending with array options', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.suspend', [
                'preservePendingPermissions' => true,
                'sessionId' => 'test-session',
            ])
            ->andReturn([]);

        (new SessionRpc($client, 'test-session'))->suspend([
            'preservePendingPermissions' => true,
            'sessionId' => 'other-session',
        ]);
    });

    it('interrupts the main turn while preserving queued prompts when requested', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.interruptMainTurn', [
                'flushQueued' => true,
                'sessionId' => 'test-session',
            ])
            ->andReturn(['interrupted' => true]);

        $result = (new SessionRpc($client, 'test-session'))->interruptMainTurn(
            new InterruptMainTurnRequest(flushQueued: true),
        );

        expect($result)->toBeInstanceOf(InterruptMainTurnResult::class)
            ->and($result->interrupted)->toBeTrue();
    });

    it('sends message roles, lifetimes, and positions with typed or array requests', function (SendMessagesRequest|array $params) {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.sendMessages', [
                'messages' => [
                    ['prompt' => 'Instruction', 'role' => 'developer', 'lifetime' => 'turn', 'position' => 'start'],
                    ['prompt' => 'Hello'],
                ],
                'sessionId' => 'test-session',
            ])
            ->andReturn(['messageIds' => ['one', 'two']]);

        $result = (new SessionRpc($client, 'test-session'))->sendMessages($params);

        expect($result->messageIds)->toBe(['one', 'two']);
    })->with([
        [new SendMessagesRequest(messages: [
            new SendMessageItem(
                prompt: 'Instruction',
                role: SendMessageRole::Developer,
                lifetime: SendMessageLifetime::Turn,
                position: SendMessagePosition::Start,
            ),
            new SendMessageItem(prompt: 'Hello'),
        ])],
        [['messages' => [
            ['prompt' => 'Instruction', 'role' => 'developer', 'lifetime' => 'turn', 'position' => 'start'],
            ['prompt' => 'Hello'],
        ]]],
    ]);

    it('escalates with typed, array, or omitted parameters', function (mixed $params, array $expected) {
        $client = Mockery::mock(JsonRpcClient::class);
        $response = [
            'fromModel' => 'auto',
            'target' => ['modelId' => 'stronger-model'],
        ];
        $client->shouldReceive('request')
            ->once()
            ->with('session.escalate', $expected)
            ->andReturn($response);

        $rpc = new SessionRpc($client, 'test-session');
        $result = $params === null ? $rpc->escalate() : $rpc->escalate($params);

        expect($result)->toBeInstanceOf(SessionEscalateResult::class)
            ->and($result->target->modelId)->toBe('stronger-model')
            ->and($result->toArray())->toBe($response);
    })->with([
        [new SessionEscalateRequest(userMessage: 'Try again'), ['userMessage' => 'Try again', 'sessionId' => 'test-session']],
        [['userMessage' => 'Help', 'sessionId' => 'other-session'], ['userMessage' => 'Help', 'sessionId' => 'test-session']],
        [null, ['sessionId' => 'test-session']],
    ]);

    it('cancels all background agents and returns the cancellation count', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.cancelAllBackgroundAgents', [
                'sessionId' => 'test-session',
            ])
            ->andReturn(3);

        $result = (new SessionRpc($client, 'test-session'))->cancelAllBackgroundAgents();

        expect($result)->toBe(3);
    });
});

function createMockSessionRpcClient(): JsonRpcClient
{
    $transport = new StdioTransport(
        fopen('php://memory', 'r'),
        fopen('php://memory', 'w'),
    );

    return new JsonRpcClient($transport);
}
