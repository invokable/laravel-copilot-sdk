<?php

declare(strict_types=1);

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingPlan;
use Revolution\Copilot\Types\Rpc\PlanReadResult;
use Revolution\Copilot\Types\Rpc\PlanReadSqlTodosResult;
use Revolution\Copilot\Types\Rpc\PlanReadSqlTodosWithDependenciesResult;
use Revolution\Copilot\Types\Rpc\PlanSqlTodoDependency;
use Revolution\Copilot\Types\Rpc\PlanSqlTodosRow;
use Revolution\Copilot\Types\Rpc\PlanUpdateRequest;

describe('PendingPlan', function () {
    it('calls session.plan.read and returns result', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.plan.read',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-plan'),
            )
            ->andReturn([
                'exists' => true,
                'content' => '# My Plan',
                'path' => '/workspace/plan.md',
            ]);

        $pending = new PendingPlan($client, 'session-plan');
        $result = $pending->read();

        expect($result)->toBeInstanceOf(PlanReadResult::class)
            ->and($result->exists)->toBeTrue()
            ->and($result->content)->toBe('# My Plan')
            ->and($result->path)->toBe('/workspace/plan.md');
    });

    it('calls session.plan.read when plan does not exist', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.plan.read', Mockery::any())
            ->andReturn(['exists' => false]);

        $pending = new PendingPlan($client, 'session-plan');
        $result = $pending->read();

        expect($result)->toBeInstanceOf(PlanReadResult::class)
            ->and($result->exists)->toBeFalse()
            ->and($result->content)->toBeNull()
            ->and($result->path)->toBeNull();
    });

    it('calls session.plan.update with typed params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.plan.update',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-plan'
                    && $params['content'] === '# Updated Plan'),
            )
            ->andReturn(['updated' => true]);

        $pending = new PendingPlan($client, 'session-plan');
        $result = $pending->update(new PlanUpdateRequest(content: '# Updated Plan'));

        expect($result)->toBe(['updated' => true]);
    });

    it('calls session.plan.update with array params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.plan.update',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-plan'
                    && $params['content'] === '# Plan v2'),
            )
            ->andReturn([]);

        $pending = new PendingPlan($client, 'session-plan');
        $result = $pending->update(['content' => '# Plan v2']);

        expect($result)->toBe([]);
    });

    it('calls session.plan.readSqlTodos and maps rows', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.plan.readSqlTodos',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-plan'),
            )
            ->andReturn([
                'rows' => [
                    ['id' => 'todo-1', 'title' => 'First', 'status' => 'pending', 'description' => 'Do it', 'createdAt' => '2026-01-01'],
                ],
            ]);

        $pending = new PendingPlan($client, 'session-plan');
        $result = $pending->readSqlTodos();

        expect($result)->toBeInstanceOf(PlanReadSqlTodosResult::class)
            ->and($result->rows)->toHaveCount(1)
            ->and($result->rows[0])->toBeInstanceOf(PlanSqlTodosRow::class)
            ->and($result->rows[0]->id)->toBe('todo-1')
            ->and($result->rows[0]->title)->toBe('First')
            ->and($result->rows[0]->status)->toBe('pending');
    });

    it('calls session.plan.readSqlTodos and returns empty rows when no database', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.plan.readSqlTodos', Mockery::any())
            ->andReturn([]);

        $pending = new PendingPlan($client, 'session-plan');
        $result = $pending->readSqlTodos();

        expect($result->rows)->toBe([]);
    });

    it('calls session.plan.readSqlTodosWithDependencies and maps rows and dependencies', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.plan.readSqlTodosWithDependencies',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-plan'),
            )
            ->andReturn([
                'rows' => [
                    ['id' => 'api-routes', 'title' => 'API', 'status' => 'blocked'],
                ],
                'dependencies' => [
                    ['todoId' => 'api-routes', 'dependsOn' => 'user-model'],
                ],
            ]);

        $pending = new PendingPlan($client, 'session-plan');
        $result = $pending->readSqlTodosWithDependencies();

        expect($result)->toBeInstanceOf(PlanReadSqlTodosWithDependenciesResult::class)
            ->and($result->rows[0])->toBeInstanceOf(PlanSqlTodosRow::class)
            ->and($result->rows[0]->id)->toBe('api-routes')
            ->and($result->dependencies)->toHaveCount(1)
            ->and($result->dependencies[0])->toBeInstanceOf(PlanSqlTodoDependency::class)
            ->and($result->dependencies[0]->todoId)->toBe('api-routes')
            ->and($result->dependencies[0]->dependsOn)->toBe('user-model');
    });

    it('calls session.plan.delete and returns result', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.plan.delete',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-plan'),
            )
            ->andReturn(['deleted' => true]);

        $pending = new PendingPlan($client, 'session-plan');
        $result = $pending->delete();

        expect($result)->toBe(['deleted' => true]);
    });
});
