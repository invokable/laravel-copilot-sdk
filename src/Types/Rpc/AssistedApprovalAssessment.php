<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

/**
 * Advisory Assisted Permissions assessment.
 *
 * @experimental
 */
readonly class AssistedApprovalAssessment
{
    public static function fromArray(array $data): AssistedApprovalAssessmentUnavailable|AssistedApprovalAssessmentNotRun|AssistedApprovalAssessmentExcluded|AssistedApprovalAssessmentCompleted|AssistedApprovalAssessmentFailed
    {
        return match ($data['status'] ?? null) {
            'unavailable' => AssistedApprovalAssessmentUnavailable::fromArray($data),
            'not-run' => AssistedApprovalAssessmentNotRun::fromArray($data),
            'excluded' => AssistedApprovalAssessmentExcluded::fromArray($data),
            'completed' => AssistedApprovalAssessmentCompleted::fromArray($data),
            'failed' => AssistedApprovalAssessmentFailed::fromArray($data),
        };
    }
}
