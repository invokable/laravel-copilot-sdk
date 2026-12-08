<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\SandboxRequirementFix;
use Revolution\Copilot\Enums\SandboxRequirementKind;
use Revolution\Copilot\Enums\SandboxRequirementStatus;

/** @experimental */
readonly class SandboxRequirement implements Arrayable
{
    public function __construct(
        public string $id,
        public string $label,
        public SandboxRequirementKind|string $kind,
        public SandboxRequirementStatus|string $status,
        public SandboxRequirementFix|string $fix,
        public ?string $expected = null,
        public ?string $actual = null,
        public ?string $package = null,
        public ?string $detail = null,
        public ?SandboxFixCommand $fixCommand = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $kind = Arr::string($data, 'kind', '');
        $status = Arr::string($data, 'status', '');
        $fix = Arr::string($data, 'fix', '');

        return new self(
            id: Arr::string($data, 'id', ''),
            label: Arr::string($data, 'label', ''),
            kind: SandboxRequirementKind::tryFrom($kind) ?? $kind,
            status: SandboxRequirementStatus::tryFrom($status) ?? $status,
            fix: SandboxRequirementFix::tryFrom($fix) ?? $fix,
            expected: isset($data['expected']) ? Arr::string($data, 'expected') : null,
            actual: isset($data['actual']) ? Arr::string($data, 'actual') : null,
            package: isset($data['package']) ? Arr::string($data, 'package') : null,
            detail: isset($data['detail']) ? Arr::string($data, 'detail') : null,
            fixCommand: isset($data['fixCommand']) ? SandboxFixCommand::fromArray($data['fixCommand']) : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'id' => $this->id,
            'label' => $this->label,
            'kind' => $this->kind instanceof SandboxRequirementKind ? $this->kind->value : $this->kind,
            'status' => $this->status instanceof SandboxRequirementStatus ? $this->status->value : $this->status,
            'expected' => $this->expected,
            'actual' => $this->actual,
            'fix' => $this->fix instanceof SandboxRequirementFix ? $this->fix->value : $this->fix,
            'package' => $this->package,
            'detail' => $this->detail,
            'fixCommand' => $this->fixCommand?->toArray(),
        ], fn ($value): bool => $value !== null);
    }
}
