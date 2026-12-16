<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * One typed, caveated, ephemeral authority grant minted by the session's owning host.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class AuthorityGrant implements Arrayable
{
    /**
     * @param  string  $grantId  Unique host-issued identifier of 1..128 ASCII characters matching [A-Za-z0-9._:-].
     */
    public function __construct(
        public string $grantId,
        public GrantMatcher|array $matcher,
        public GrantCaveats|array $caveats,
        public GrantEffect|array $effect,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            grantId: Arr::string($data, 'grantId'),
            matcher: isset($data['matcher'])
                ? ($data['matcher'] instanceof GrantMatcher ? $data['matcher'] : GrantMatcher::fromArray($data['matcher']))
                : throw new \InvalidArgumentException('Authority grant matcher is required.'),
            caveats: isset($data['caveats'])
                ? ($data['caveats'] instanceof GrantCaveats ? $data['caveats'] : GrantCaveats::fromArray($data['caveats']))
                : throw new \InvalidArgumentException('Authority grant caveats are required.'),
            effect: isset($data['effect'])
                ? ($data['effect'] instanceof GrantEffect ? $data['effect'] : GrantEffect::fromArray($data['effect']))
                : throw new \InvalidArgumentException('Authority grant effect is required.'),
        );
    }

    public function toArray(): array
    {
        return [
            'grantId' => $this->grantId,
            'matcher' => is_array($this->matcher) ? GrantMatcher::fromArray($this->matcher)->toArray() : $this->matcher->toArray(),
            'caveats' => is_array($this->caveats) ? GrantCaveats::fromArray($this->caveats)->toArray() : $this->caveats->toArray(),
            'effect' => is_array($this->effect) ? GrantEffect::fromArray($this->effect)->toArray() : $this->effect->toArray(),
        ];
    }
}
