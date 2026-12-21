<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\TrustedRootScope;

/**
 * Declares an explicit local directory root trusted by a session.
 */
readonly class TrustedRoot implements Arrayable
{
    /**
     * @param  TrustedRootScope|string  $scope  Lifetime of this trust grant.
     */
    public function __construct(
        public string $path,
        public TrustedRootScope|string $scope,
    ) {}

    /**
     * @param  array{path: string, scope: TrustedRootScope|string}  $data
     */
    public static function fromArray(array $data): self
    {
        $scope = $data['scope'] ?? '';

        if (! $scope instanceof TrustedRootScope) {
            $scopeString = Arr::string($data, 'scope');
            $scope = TrustedRootScope::tryFrom($scopeString) ?? $scopeString;
        }

        return new self(
            path: Arr::string($data, 'path'),
            scope: $scope,
        );
    }

    /**
     * @return array{path: string, scope: string}
     */
    public function toArray(): array
    {
        return [
            'path' => $this->path,
            'scope' => $this->scope instanceof TrustedRootScope ? $this->scope->value : $this->scope,
        ];
    }
}
