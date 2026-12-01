<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Java: SessionToolsGetBuiltinDescriptorsParams.
 *
 * @experimental
 */
readonly class ToolsGetBuiltinDescriptorsRequest implements Arrayable
{
    public function __construct(
        public ?bool $reduceUserIntervention = null,
        public ?bool $includeAuthor = null,
        public ?bool $skillEmbeddingEnabled = null,
        public ToolsShellDescriptorConfig|array|null $shellConfig = null,
        public ?bool $shellSupportsPowerShell7Syntax = null,
        public int|float|null $shellTimeoutMs = null,
        public ?bool $backgroundTaskNotificationsEnabled = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            reduceUserIntervention: $data['reduceUserIntervention'] ?? null,
            includeAuthor: $data['includeAuthor'] ?? null,
            skillEmbeddingEnabled: $data['skillEmbeddingEnabled'] ?? null,
            shellConfig: isset($data['shellConfig']) ? ToolsShellDescriptorConfig::fromArray($data['shellConfig']) : null,
            shellSupportsPowerShell7Syntax: $data['shellSupportsPowerShell7Syntax'] ?? null,
            shellTimeoutMs: $data['shellTimeoutMs'] ?? null,
            backgroundTaskNotificationsEnabled: $data['backgroundTaskNotificationsEnabled'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'reduceUserIntervention' => $this->reduceUserIntervention,
            'includeAuthor' => $this->includeAuthor,
            'skillEmbeddingEnabled' => $this->skillEmbeddingEnabled,
            'shellConfig' => is_array($this->shellConfig) ? ToolsShellDescriptorConfig::fromArray($this->shellConfig)->toArray() : $this->shellConfig?->toArray(),
            'shellSupportsPowerShell7Syntax' => $this->shellSupportsPowerShell7Syntax,
            'shellTimeoutMs' => $this->shellTimeoutMs,
            'backgroundTaskNotificationsEnabled' => $this->backgroundTaskNotificationsEnabled,
        ], fn ($value) => $value !== null);
    }
}
