<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Filtered MCP configuration and policy decisions.
 *
 * @experimental
 *
 * @internal Internal SDK API; not part of the public surface.
 */
readonly class McpRegistryFilterConfigResult implements Arrayable
{
    /**
     * @param  mixed  $config  Opaque JSON MCP configuration
     * @param  list<McpFilteredServer>  $filteredServers
     * @param  list<McpAllowedServer>  $allowedServers
     * @param  list<McpRegistryPolicyLog>  $logs
     */
    public function __construct(
        public mixed $config,
        public array $filteredServers,
        public array $allowedServers,
        public array $logs,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            config: $data['config'] ?? null,
            filteredServers: array_map(fn (array $server) => McpFilteredServer::fromArray($server), Arr::array($data, 'filteredServers')),
            allowedServers: array_map(fn (array $server) => McpAllowedServer::fromArray($server), Arr::array($data, 'allowedServers')),
            logs: array_map(fn (array $log) => McpRegistryPolicyLog::fromArray($log), Arr::array($data, 'logs')),
        );
    }

    public function toArray(): array
    {
        return [
            'config' => $this->config,
            'filteredServers' => array_map(fn (McpFilteredServer $server) => $server->toArray(), $this->filteredServers),
            'allowedServers' => array_map(fn (McpAllowedServer $server) => $server->toArray(), $this->allowedServers),
            'logs' => array_map(fn (McpRegistryPolicyLog $log) => $log->toArray(), $this->logs),
        ];
    }
}
