<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class AuthenticatedAuthorityGrant implements Arrayable
{
    /**
     * @param  list<string>  $statements
     * @param  list<string>|null  $userMessages
     */
    public function __construct(
        public string $source,
        public string $grantId,
        public string $expiresAt,
        public array $statements,
        public mixed $scope,
        public ?array $userMessages = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            source: Arr::string($data, 'source'),
            grantId: Arr::string($data, 'grantId'),
            expiresAt: Arr::string($data, 'expiresAt'),
            statements: Arr::array($data, 'statements'),
            scope: $data['scope'],
            userMessages: isset($data['userMessages']) ? Arr::array($data, 'userMessages') : null,
        );
    }

    public function toArray(): array
    {
        $data = [
            'source' => $this->source,
            'grantId' => $this->grantId,
            'expiresAt' => $this->expiresAt,
            'statements' => $this->statements,
            'scope' => $this->scope,
        ];

        if ($this->userMessages !== null) {
            $data['userMessages'] = $this->userMessages;
        }

        return $data;
    }
}
