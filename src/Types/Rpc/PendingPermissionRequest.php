<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Pending permission request reconstructed from session event history.
 */
readonly class PendingPermissionRequest implements Arrayable
{
    /**
     * @param  string  $requestId  Unique identifier for the pending permission request
     * @param  array  $request  Permission prompt payload
     * @param  AssistedApprovalAssessmentUnavailable|AssistedApprovalAssessmentNotRun|AssistedApprovalAssessmentExcluded|AssistedApprovalAssessmentCompleted|AssistedApprovalAssessmentFailed|null  $assistedApprovalAssessment  Advisory assessment
     * @param  string|null  $commandSummary  Display-only command summary
     * @param  string|null  $recoveryEpisodeId  Recovery episode identifier
     */
    public function __construct(
        public string $requestId,
        public array $request,
        public AssistedApprovalAssessmentUnavailable|AssistedApprovalAssessmentNotRun|AssistedApprovalAssessmentExcluded|AssistedApprovalAssessmentCompleted|AssistedApprovalAssessmentFailed|null $assistedApprovalAssessment = null,
        public ?string $commandSummary = null,
        public ?string $recoveryEpisodeId = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            requestId: Arr::string($data, 'requestId'),
            request: Arr::array($data, 'request'),
            assistedApprovalAssessment: isset($data['assistedApprovalAssessment']) ? AssistedApprovalAssessment::fromArray($data['assistedApprovalAssessment']) : null,
            commandSummary: isset($data['commandSummary']) ? Arr::string($data, 'commandSummary') : null,
            recoveryEpisodeId: isset($data['recoveryEpisodeId']) ? Arr::string($data, 'recoveryEpisodeId') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'requestId' => $this->requestId,
            'request' => $this->request,
            'assistedApprovalAssessment' => $this->assistedApprovalAssessment?->toArray(),
            'commandSummary' => $this->commandSummary,
            'recoveryEpisodeId' => $this->recoveryEpisodeId,
        ], fn ($value) => $value !== null);
    }
}
