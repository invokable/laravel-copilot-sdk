<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Proxy Basic authentication credentials returned to the runtime.
 *
 * @experimental
 */
readonly class NetworkAuthenticateBasicResult implements Arrayable
{
    public function __construct(
        public ?string $username = null,
        public ?string $password = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            username: isset($data['username']) ? Arr::string($data, 'username') : null,
            password: isset($data['password']) ? Arr::string($data, 'password') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'username' => $this->username,
            'password' => $this->password,
        ], fn ($value) => $value !== null);
    }
}
