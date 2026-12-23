<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\TaskAgentProgress;
use Revolution\Copilot\Types\Rpc\TaskClientProgress;
use Revolution\Copilot\Types\Rpc\TasksGetProgressResult;
use Revolution\Copilot\Types\Rpc\TaskShellProgress;

describe('TasksGetProgressResult', function () {
    it('round-trips each progress variant', function (array $progress, string $type) {
        $result = TasksGetProgressResult::fromArray(['progress' => $progress]);

        expect($result->progress)->toBeInstanceOf($type)
            ->and($result->toArray())->toBe(['progress' => $progress]);
    })->with([
        'agent' => [['type' => 'agent', 'recentActivity' => [], 'latestIntent' => 'Inspecting'], TaskAgentProgress::class],
        'client' => [['type' => 'client', 'status' => 'running', 'sequence' => 2, 'updatedAt' => '2026-01-01T00:00:00Z', 'phase' => 'working', 'recentActivity' => []], TaskClientProgress::class],
        'shell' => [['type' => 'shell', 'recentOutput' => 'Running', 'pid' => 123], TaskShellProgress::class],
    ]);

    it('omits progress when the field is absent', function () {
        $result = TasksGetProgressResult::fromArray([]);

        expect($result->progress)->toBeNull()
            ->and($result->toArray())->toBe([]);
    });

    it('preserves explicit null progress', function () {
        $result = TasksGetProgressResult::fromArray(['progress' => null]);

        expect($result->progress)->toBeNull()
            ->and($result->toArray())->toBe(['progress' => null]);
    });

    it('includes null progress by default when constructed directly', function () {
        expect((new TasksGetProgressResult)->toArray())->toBe(['progress' => null]);
    });
});
