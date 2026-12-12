<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types;

use Closure;
use Illuminate\Contracts\Support\Arrayable;
use InvalidArgumentException;

/**
 * Host application's Microsoft Entra registration.
 */
readonly class EntraAuthConfig implements Arrayable
{
    /**
     * @param  string  $clientId  Application (client) ID of the host's Microsoft Entra registration.
     * @param  ?string  $matsAppName  Application name reported to MATS.
     * @param  ?string  $oneAuthApplicationId  Native OneAuth application descriptor ID.
     * @param  ?Closure  $tokenProvider  Host-owned Entra identity and token provider.
     *
     * @throws InvalidArgumentException When the client ID is blank.
     */
    public function __construct(
        public string $clientId,
        public ?string $matsAppName = null,
        public ?string $oneAuthApplicationId = null,
        public ?Closure $tokenProvider = null,
    ) {
        if (trim($this->clientId) === '') {
            throw new InvalidArgumentException('entra.clientId must be a non-empty string.');
        }
    }

    public static function fromArray(array $data): self
    {
        $clientId = $data['clientId'] ?? null;

        if (! is_string($clientId)) {
            throw new InvalidArgumentException('entra.clientId must be a non-empty string.');
        }

        foreach (['matsAppName', 'oneAuthApplicationId'] as $name) {
            if (isset($data[$name]) && ! is_string($data[$name])) {
                throw new InvalidArgumentException("entra.$name must be a string.");
            }
        }

        $tokenProvider = $data['tokenProvider'] ?? null;
        if ($tokenProvider !== null && ! is_callable($tokenProvider)) {
            throw new InvalidArgumentException('entra.tokenProvider must be callable.');
        }

        return new self(
            clientId: $clientId,
            matsAppName: $data['matsAppName'] ?? null,
            oneAuthApplicationId: $data['oneAuthApplicationId'] ?? null,
            tokenProvider: $tokenProvider === null ? null : Closure::fromCallable($tokenProvider),
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'clientId' => $this->clientId,
            'matsAppName' => $this->matsAppName,
            'oneAuthApplicationId' => $this->oneAuthApplicationId,
        ], fn ($value) => $value !== null);
    }
}
