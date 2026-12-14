<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/** @experimental */
readonly class NextActionPredictionOptions implements Arrayable
{
    public function __construct(
        public ?bool $enabled = null,
        public ?bool $workIq = null,
        public ?bool $answerQuestions = null,
        public ?bool $applySteers = null,
        public ?bool $suggestReplies = null,
        public ?bool $suggestSteers = null,
        public ?bool $suggestRedrafts = null,
        public ?bool $suggestAnswers = null,
        public ?bool $suggestPlanReviews = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            enabled: $data['enabled'] ?? null,
            workIq: $data['workIq'] ?? null,
            answerQuestions: $data['answerQuestions'] ?? null,
            applySteers: $data['applySteers'] ?? null,
            suggestReplies: $data['suggestReplies'] ?? null,
            suggestSteers: $data['suggestSteers'] ?? null,
            suggestRedrafts: $data['suggestRedrafts'] ?? null,
            suggestAnswers: $data['suggestAnswers'] ?? null,
            suggestPlanReviews: $data['suggestPlanReviews'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'enabled' => $this->enabled,
            'workIq' => $this->workIq,
            'answerQuestions' => $this->answerQuestions,
            'applySteers' => $this->applySteers,
            'suggestReplies' => $this->suggestReplies,
            'suggestSteers' => $this->suggestSteers,
            'suggestRedrafts' => $this->suggestRedrafts,
            'suggestAnswers' => $this->suggestAnswers,
            'suggestPlanReviews' => $this->suggestPlanReviews,
        ], static fn ($value) => $value !== null);
    }
}
