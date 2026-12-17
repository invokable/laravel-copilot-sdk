<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\EscalationTarget;
use Revolution\Copilot\Types\Rpc\EscalationTargetStep;
use Revolution\Copilot\Types\Rpc\SessionEscalateRequest;
use Revolution\Copilot\Types\Rpc\SessionEscalateResult;

describe('session escalation types', function () {
    it('round trips optional request guidance', function () {
        expect(SessionEscalateRequest::fromArray(['userMessage' => 'Try another approach'])->toArray())
            ->toBe(['userMessage' => 'Try another approach'])
            ->and(SessionEscalateRequest::fromArray([])->toArray())->toBe([])
            ->and(SessionEscalateRequest::fromArray(['userMessage' => ''])->toArray())->toBe(['userMessage' => '']);
    });

    it('round trips a Fusion plan with unknown values and typed steps', function () {
        $data = [
            'fromModel' => 'auto',
            'target' => [
                'modelId' => 'fusion',
                'pattern' => 'future-pattern',
                'reasoningEffort' => 'future-effort',
                'steps' => [
                    ['modelId' => 'model-a', 'role' => 'future-role', 'reasoningEffort' => 'future-effort'],
                    ['modelId' => 'model-b', 'role' => 'judge'],
                ],
            ],
            'messageId' => 'message-1',
        ];

        $result = SessionEscalateResult::fromArray($data);

        expect($result->target)->toBeInstanceOf(EscalationTarget::class)
            ->and($result->target->steps[0])->toBeInstanceOf(EscalationTargetStep::class)
            ->and($result->toArray())->toBe($data);
    });

    it('preserves missing optional fields and an empty steps list', function () {
        $single = ['fromModel' => 'auto', 'target' => ['modelId' => 'model-a']];
        $emptySteps = ['modelId' => 'fusion', 'steps' => []];

        expect(SessionEscalateResult::fromArray($single)->toArray())->toBe($single)
            ->and(EscalationTarget::fromArray($emptySteps)->toArray())->toBe($emptySteps)
            ->and(EscalationTargetStep::fromArray(['modelId' => 'm', 'role' => 'repair'])->toArray())
            ->toBe(['modelId' => 'm', 'role' => 'repair']);
    });
});
