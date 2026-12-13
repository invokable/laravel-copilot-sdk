<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Inbound request for proxy Basic authentication credentials.
 *
 * @experimental
 */
readonly class NetworkAuthenticateBasicRequest implements Arrayable
{
    public function __construct(
        public string $proxy,
        public ?string $realm,
        public bool $previousRejected,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            proxy: Arr::string($data, 'proxy'),
            realm: isset($data['realm']) ? Arr::string($data, 'realm') : null,
            previousRejected: Arr::boolean($data, 'previousRejected'),
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'proxy' => $this->proxy,
            'realm' => $this->realm,
            'previousRejected' => $this->previousRejected,
        ], fn ($value) => $value !== null);
    }
}
