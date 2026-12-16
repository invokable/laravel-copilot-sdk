<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\AttestationOrigin;

/**
 * Effect applied when an authority grant matches and its caveats hold.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class GrantEffect implements Arrayable
{
    /**
     * @param  string  $kind  Either allow (skip the judge for closed-world host-owned actions) or attest (provide a verified factual claim to the judge).
     * @param  AttestationOrigin|string|null  $origin  Required for attest; closed classification of how the user established this host-observed context.
     * @param  string|null  $actionLabel  Required for attest; a one-line factual label of 1..160 characters with no control characters.
     * @param  array<string, string>|null  $scopeData  Optional flat data-only metadata of at most 32 entries and 1 KiB serialized, without control characters.
     */
    public function __construct(
        public string $kind,
        public AttestationOrigin|string|null $origin = null,
        public ?string $actionLabel = null,
        public ?array $scopeData = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $origin = $data['origin'] ?? null;

        return new self(
            kind: Arr::string($data, 'kind'),
            origin: is_string($origin) ? (AttestationOrigin::tryFrom($origin) ?? $origin) : null,
            actionLabel: isset($data['actionLabel']) ? Arr::string($data, 'actionLabel') : null,
            scopeData: isset($data['scopeData']) ? Arr::array($data, 'scopeData') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'kind' => $this->kind,
            'origin' => $this->origin instanceof AttestationOrigin ? $this->origin->value : $this->origin,
            'actionLabel' => $this->actionLabel,
            'scopeData' => $this->scopeData,
        ], static fn ($value): bool => $value !== null);
    }
}
