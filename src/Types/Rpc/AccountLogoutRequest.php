<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * User to log out.
 */
readonly class AccountLogoutRequest implements Arrayable
{
    /**
     * @param  AuthIdentity  $authInfo  Credential-free authentication identity for the user to log out.
     */
    public function __construct(
        public AuthIdentity $authInfo,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            authInfo: AuthIdentity::fromArray($data['authInfo'] ?? []),
        );
    }

    public function toArray(): array
    {
        return [
            'authInfo' => $this->authInfo->toArray(),
        ];
    }
}
