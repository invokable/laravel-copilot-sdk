<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Resolved MCP registry policy and its telemetry and logs.
 *
 * @experimental
 *
 * @internal Internal SDK API; not part of the public surface.
 */
readonly class McpRegistryResolvePolicyResult implements Arrayable
{
    /** @param list<McpRegistryPolicyLog> $logs */
    public function __construct(
        public McpRegistryPolicy $policy,
        public bool $hasGitHubToken,
        public int|float $durationMs,
        public array $logs,
        public ?int $registryCount = null,
        public ?int $orgCount = null,
        public ?string $errorType = null,
        public ?int $statusCode = null,
        public ?string $errorMessage = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            policy: McpRegistryPolicy::fromArray(Arr::array($data, 'policy')),
            hasGitHubToken: Arr::boolean($data, 'hasGitHubToken'),
            durationMs: $data['durationMs'],
            logs: array_map(fn (array $log) => McpRegistryPolicyLog::fromArray($log), Arr::array($data, 'logs')),
            registryCount: isset($data['registryCount']) ? Arr::integer($data, 'registryCount') : null,
            orgCount: isset($data['orgCount']) ? Arr::integer($data, 'orgCount') : null,
            errorType: isset($data['errorType']) ? Arr::string($data, 'errorType') : null,
            statusCode: isset($data['statusCode']) ? Arr::integer($data, 'statusCode') : null,
            errorMessage: isset($data['errorMessage']) ? Arr::string($data, 'errorMessage') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'policy' => $this->policy->toArray(),
            'hasGitHubToken' => $this->hasGitHubToken,
            'registryCount' => $this->registryCount,
            'orgCount' => $this->orgCount,
            'durationMs' => $this->durationMs,
            'errorType' => $this->errorType,
            'statusCode' => $this->statusCode,
            'errorMessage' => $this->errorMessage,
            'logs' => array_map(fn (McpRegistryPolicyLog $log) => $log->toArray(), $this->logs),
        ], fn ($value) => $value !== null);
    }
}
