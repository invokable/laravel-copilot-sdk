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
use Revolution\Copilot\Types\Rpc\ToolResultExpanded;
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

    it('restores schema object keywords recursively without rewriting arbitrary JSON arrays', function () {
        $json = <<<'JSON'
        {
          "type": "object",
          "properties": {
            "empty": {},
            "nested": {
              "type": "object",
              "properties": {},
              "patternProperties": {},
              "$defs": {"inner": {"properties": {}}},
              "additionalProperties": {},
              "required": [],
              "default": [],
              "enum": [[], {}]
            },
            "array": {
              "items": {"properties": {}},
              "prefixItems": [{}, {"properties": {}}],
              "allOf": [{}, {"not": {}}],
              "dependentRequired": {},
              "dependencies": {}
            }
          },
          "custom": []
        }
        JSON;
        $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $decoded['properties']['nested']['enum'][1] = (object) [];
        $actual = BuiltinToolInputSchema::fromArray($decoded)->toArray();

        expect(json_decode(json_encode($actual, JSON_THROW_ON_ERROR), flags: JSON_THROW_ON_ERROR))
            ->toEqual(json_decode($json, flags: JSON_THROW_ON_ERROR));
    });

    it('keeps ambiguous items and arbitrary JSON values unchanged', function () {
        $schema = BuiltinToolInputSchema::fromArray([
            'type' => 'object',
            'items' => [],
            'custom' => [],
            'default' => [],
            'required' => [],
        ])->toArray();

        expect($schema)->toBe(['type' => 'object', 'items' => [], 'custom' => [], 'default' => [], 'required' => []]);
    });

    it('preserves numeric object keys, schema lists and explicit JSON objects', function () {
        $explicitObject = (object) ['properties' => (object) [], 'default' => []];
        $schema = BuiltinToolInputSchema::fromArray([
            'type' => 'object',
            'properties' => [
                0 => ['properties' => [], 'required' => []],
                1 => [],
                2 => $explicitObject,
            ],
            'items' => [[], ['properties' => []]],
            'anyOf' => [],
            'enum' => [[], (object) []],
            'x-extension' => ['properties' => [], 'customArray' => []],
        ])->toArray();
        $json = json_decode(json_encode($schema, JSON_THROW_ON_ERROR), flags: JSON_THROW_ON_ERROR);

        expect($json->properties)->toBeInstanceOf(stdClass::class)
            ->and($json->properties->{'0'}->properties)->toEqual((object) [])
            ->and($json->properties->{'0'}->required)->toBe([])
            ->and($json->properties->{'1'})->toEqual((object) [])
            ->and($schema['properties']->{'2'})->toBe($explicitObject)
            ->and($json->items[0])->toEqual((object) [])
            ->and($json->items[1]->properties)->toEqual((object) [])
            ->and($json->anyOf)->toBe([])
            ->and($json->enum[0])->toBe([])
            ->and($json->enum[1])->toEqual((object) [])
            ->and($schema['x-extension'])->toBe(['properties' => [], 'customArray' => []]);
    });

    it('preserves empty result metadata as a JSON object for typed and array inputs', function (bool $typed) {
        $finalResult = ['textResultForLlm' => 'done', 'resultType' => 'success', 'mcpMeta' => []];
        $request = $typed
            ? new ToolsTaskCompleteEventDataRequest([], ToolResultExpanded::fromArray($finalResult))
            : ToolsTaskCompleteEventDataRequest::fromArray(['toolArgs' => [], 'finalResult' => $finalResult]);
        $encoded = json_encode($request->toArray(), JSON_THROW_ON_ERROR);

        expect($encoded)->toContain('"toolArgs":[]')
            ->toContain('"mcpMeta":{}');
    })->with([true, false]);

    it('preserves numeric metadata keys as object properties', function () {
        $request = ToolsTaskCompleteEventDataRequest::fromArray([
            'toolArgs' => null,
            'finalResult' => ['textResultForLlm' => 'done', 'resultType' => 'success', 'mcpMeta' => [0 => 'label']],
        ]);
        $json = json_decode(json_encode($request->toArray(), JSON_THROW_ON_ERROR), flags: JSON_THROW_ON_ERROR);

        expect($json->finalResult->mcpMeta)->toBeInstanceOf(stdClass::class)
            ->and($json->finalResult->mcpMeta->{'0'})->toBe('label');
    });

    it('accepts explicit metadata objects in a typed request containing an array result', function () {
        $request = new ToolsTaskCompleteEventDataRequest(null, [
            'textResultForLlm' => 'done', 'resultType' => 'success', 'mcpMeta' => (object) [],
        ]);

        expect(json_encode($request->toArray(), JSON_THROW_ON_ERROR))->toContain('"mcpMeta":{}');
    });

    it('preserves each arbitrary JSON tool argument value', function (mixed $args) {
        $data = ['toolArgs' => $args, 'finalResult' => ['textResultForLlm' => 'done', 'resultType' => 'success']];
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
