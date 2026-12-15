<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\TargetProvider;

/**
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class RepositoryTarget implements Arrayable
{
    public function __construct(
        public TargetProvider $provider,
        public string $host,
        public string $fullName,
        public ?string $url = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            provider: $data['provider'] instanceof TargetProvider ? $data['provider'] : TargetProvider::from(Arr::string($data, 'provider')),
            host: Arr::string($data, 'host'),
            fullName: Arr::string($data, 'fullName'),
            url: isset($data['url']) ? Arr::string($data, 'url') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'provider' => $this->provider->value,
            'host' => $this->host,
            'fullName' => $this->fullName,
            'url' => $this->url,
        ], fn ($value): bool => $value !== null);
    }
}
