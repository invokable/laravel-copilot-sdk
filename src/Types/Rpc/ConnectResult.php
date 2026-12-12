<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Connection handshake result.
 *
 * @internal This type is part of the SDK's internal surface.
 */
readonly class ConnectResult implements Arrayable
{
    /**
     * @param  bool  $ok  Always true on success
     * @param  int  $protocolVersion  Server protocol version number
     * @param  string  $version  Server package version
     * @param  ?bool  $entraTokenProvider  Whether host-owned Entra token acquisition is supported.
     */
    public function __construct(
        public bool $ok,
        public int $protocolVersion,
        public string $version,
        public ?bool $entraTokenProvider = null,
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            ok: Arr::boolean($data, 'ok', false),
            protocolVersion: Arr::integer($data, 'protocolVersion', 0),
            version: (string) ($data['version'] ?? ''),
            entraTokenProvider: is_bool($data['entraTokenProvider'] ?? null) ? $data['entraTokenProvider'] : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'ok' => $this->ok,
            'protocolVersion' => $this->protocolVersion,
            'version' => $this->version,
            'entraTokenProvider' => $this->entraTokenProvider,
        ], fn ($value) => $value !== null);
    }
}
