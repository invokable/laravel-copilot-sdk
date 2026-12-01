<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\PermissionRecoveryReason;
use Revolution\Copilot\Enums\TaskBlockerKind;
use Revolution\Copilot\Enums\TaskBlockerReason;
use Revolution\Copilot\Enums\TaskCompletionOutcome;
use Revolution\Copilot\Types\Rpc\BuiltinToolDescriptor;
use Revolution\Copilot\Types\Rpc\BuiltinToolFormat;
use Revolution\Copilot\Types\Rpc\BuiltinToolInputSchema;
use Revolution\Copilot\Types\Rpc\BuiltinToolSafeTelemetryFields;
use Revolution\Copilot\Types\Rpc\TaskCompleteData;
use Revolution\Copilot\Types\Rpc\ToolsGetBuiltinAgentFlagOverridesResult;
use Revolution\Copilot\Types\Rpc\ToolsGetBuiltinDescriptorsRequest;
use Revolution\Copilot\Types\Rpc\ToolsGetBuiltinDescriptorsResult;
use Revolution\Copilot\Types\Rpc\ToolsTaskCompleteEventDataRequest;

describe('built-in tool types', function () {
    it('round trips every request option including fractional timeouts and shell settings', function () {
        $data = [
            'reduceUserIntervention' => false,
            'includeAuthor' => true,
            'skillEmbeddingEnabled' => false,
            'shellConfig' => [
                'shellType' => 'bash', 'displayName' => 'Bash', 'shellToolName' => 'bash',
                'readShellToolName' => 'read', 'stopShellToolName' => 'stop',
                'listShellsToolName' => 'list', 'descriptionLines' => ['line', 'another'],
            ],
            'shellSupportsPowerShell7Syntax' => false,
            'shellTimeoutMs' => 12.5,
            'backgroundTaskNotificationsEnabled' => true,
        ];

        expect(ToolsGetBuiltinDescriptorsRequest::fromArray($data)->toArray())->toBe($data)
            ->and((new ToolsGetBuiltinDescriptorsRequest)->toArray())->toBe([]);
    });

    it('round trips descriptors, arbitrary schema properties, grammar, and telemetry policies', function () {
        $schema = ['type' => 'object', 'properties' => ['foo' => ['type' => 'string']], 'required' => ['foo'], 'extra' => (object) []];
        $tool = [
            'name' => 'sample', 'title' => null, 'description' => 'A tool',
            'inputSchema' => $schema, 'instructions' => null, 'type' => null,
            'format' => ['type' => 'grammar', 'syntax' => 'lark', 'definition' => 'start: X'],
            'safeForTelemetry' => ['name' => false, 'inputsNames' => true],
            'isTerminal' => false, 'hasSummariseIntention' => true,
        ];
        $result = ToolsGetBuiltinDescriptorsResult::fromArray(['tools' => [$tool]]);

        expect($result->tools[0])->toBeInstanceOf(BuiltinToolDescriptor::class)
            ->and($result->tools[0]->inputSchema)->toBeInstanceOf(BuiltinToolInputSchema::class)
            ->and($result->tools[0]->format)->toBeInstanceOf(BuiltinToolFormat::class)
            ->and($result->tools[0]->safeForTelemetry)->toBeInstanceOf(BuiltinToolSafeTelemetryFields::class)
            ->and($result->toArray())->toEqual(['tools' => [$tool]])
            ->and(ToolsGetBuiltinAgentFlagOverridesResult::fromArray(['removeTaskSubagent' => false])->toArray())->toBe(['removeTaskSubagent' => false]);
    });

    it('preserves required nullable fields and the empty telemetry object', function () {
        $tool = [
            'name' => 'tool', 'title' => null, 'description' => 'test',
            'inputSchema' => null, 'instructions' => null, 'type' => null, 'format' => null,
            'safeForTelemetry' => [], 'isTerminal' => false, 'hasSummariseIntention' => false,
        ];
        $roundtrip = BuiltinToolDescriptor::fromArray($tool)->toArray();
        $tool['safeForTelemetry'] = (object) [];

        expect($roundtrip)->toEqual($tool)
            ->and(json_encode($roundtrip))->toContain('"safeForTelemetry":{}');

        $tool['safeForTelemetry'] = false;
        expect(BuiltinToolDescriptor::fromArray($tool)->toArray())->toBe($tool);
    });

    it('preserves each arbitrary JSON tool argument value', function (mixed $args) {
        $data = ['toolArgs' => $args, 'finalResult' => ['textResultForLlm' => 'done']];
        expect(ToolsTaskCompleteEventDataRequest::fromArray($data)->toArray())->toBe($data);
    })->with([[null], [[]], [(object) []], [['x' => [1, false]]], ['string'], [3], [false]]);
});

describe('task completion types', function () {
    it('round trips complete recovery state and known enums', function () {
        $recovery = [
            'attempts' => [['attemptId' => 'a', 'disposition' => 'deferred', 'future' => ['x' => 1]]],
            'episodeId' => 'e', 'maxAttempts' => 2, 'onBlocked' => 'fail',
            'reason' => 'attempts_exhausted', 'status' => 'blocked',
            'ownerAgentId' => 'agent', 'ownerSessionId' => 'session',
            'runState' => ['consecutiveBlockedEpisodes' => 1, 'terminalOutcomeClaimed' => false, 'totalDenialDispositions' => 2, 'future' => 'retained'],
        ];
        $data = [
            'blockedActions' => [['episodeId' => 'e', 'permissionKind' => 'shell', 'recoveryReason' => 'permission_denied', 'toolCallId' => 't']],
            'blocker' => ['kind' => 'permission_recovery', 'permissionRecovery' => $recovery, 'reason' => 'permission_recovery_run_limit', 'resumable' => false],
            'objectiveId' => 42, 'outcome' => 'blocked', 'reason' => 'needs help', 'success' => false, 'summary' => 'blocked',
        ];
        $result = TaskCompleteData::fromArray($data);
        expect($result->outcome)->toBe(TaskCompletionOutcome::Blocked)
            ->and($result->blockedActions[0]->recoveryReason)->toBe(PermissionRecoveryReason::PermissionDenied)
            ->and($result->blocker->kind)->toBe(TaskBlockerKind::PermissionRecovery)
            ->and($result->blocker->reason)->toBe(TaskBlockerReason::PermissionRecoveryRunLimit)
            ->and($result->blocker->permissionRecovery->reason)->toBe(PermissionRecoveryReason::AttemptsExhausted)
            ->and($result->toArray())->toBe($data)
            ->and(TaskCompleteData::fromArray([])->toArray())->toBe([]);
    });

    it('preserves unknown enum strings at every level', function () {
        $data = [
            'outcome' => 'future_outcome',
            'blockedActions' => [['episodeId' => 'e', 'permissionKind' => 'tool', 'recoveryReason' => 'future_reason']],
            'blocker' => [
                'kind' => 'future_kind',
                'permissionRecovery' => ['attempts' => [], 'episodeId' => 'e', 'maxAttempts' => 0, 'onBlocked' => 'future_policy', 'reason' => 'future_reason', 'status' => 'future_status'],
                'reason' => 'future_blocker_reason', 'resumable' => false,
            ],
        ];
        expect(TaskCompleteData::fromArray($data)->toArray())->toEqual($data);
    });
});
