<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Account and workspace used to resolve an MCP registry policy.
 *
 * @experimental
 *
 * @internal Internal SDK API; not part of the public surface.
 */
readonly class McpRegistryResolvePolicyRequest implements Arrayable
{
    /** @param mixed $authInfo Opaque JSON authentication identity */
    public function __construct(
        public mixed $authInfo = null,
        public ?string $sessionId = null,
        public ?bool $mcp3pEnabled = null,
        public ?string $cwd = null,
        public ?string $userAgent = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            authInfo: $data['authInfo'] ?? null,
            sessionId: isset($data['sessionId']) ? Arr::string($data, 'sessionId') : null,
            mcp3pEnabled: isset($data['mcp3pEnabled']) ? Arr::boolean($data, 'mcp3pEnabled') : null,
            cwd: isset($data['cwd']) ? Arr::string($data, 'cwd') : null,
            userAgent: isset($data['userAgent']) ? Arr::string($data, 'userAgent') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'authInfo' => $this->authInfo,
            'sessionId' => $this->sessionId,
            'mcp3pEnabled' => $this->mcp3pEnabled,
            'cwd' => $this->cwd,
            'userAgent' => $this->userAgent,
        ], fn ($value) => $value !== null);
    }
}
