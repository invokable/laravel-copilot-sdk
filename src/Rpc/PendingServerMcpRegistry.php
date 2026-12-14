<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\McpRegistryCancelRequest;
use Revolution\Copilot\Types\Rpc\McpRegistryCancelResult;
use Revolution\Copilot\Types\Rpc\McpRegistryFilterConfigRequest;
use Revolution\Copilot\Types\Rpc\McpRegistryFilterConfigResult;
use Revolution\Copilot\Types\Rpc\McpRegistryRequestIdResult;
use Revolution\Copilot\Types\Rpc\McpRegistryResolvePolicyRequest;
use Revolution\Copilot\Types\Rpc\McpRegistryResolvePolicyResult;
use Revolution\Copilot\Types\Rpc\McpRegistrySearchRequest;
use Revolution\Copilot\Types\Rpc\McpRegistrySearchResult;

/**
 * Internal MCP registry RPC operations.
 *
 * @experimental
 *
 * @internal Internal SDK API; not part of the public surface.
 */
class PendingServerMcpRegistry
{
    public function __construct(
        protected JsonRpcClient $client,
    ) {}

    /** Allocate an ID for one cancellable registry search. */
    public function allocateRequestId(): McpRegistryRequestIdResult
    {
        return McpRegistryRequestIdResult::fromArray(
            $this->client->request('mcp.registry.allocateRequestId', []),
        );
    }

    /** Search the MCP registry using an allocated request ID. */
    public function search(McpRegistrySearchRequest|array $params): McpRegistrySearchResult
    {
        $paramsArray = ($params instanceof McpRegistrySearchRequest
            ? $params
            : McpRegistrySearchRequest::fromArray($params))->toArray();

        return McpRegistrySearchResult::fromArray(
            $this->client->request('mcp.registry.search', $paramsArray),
        );
    }

    /** Cancel a running registry search or release an unused request ID. */
    public function cancel(McpRegistryCancelRequest|array $params): McpRegistryCancelResult
    {
        $paramsArray = ($params instanceof McpRegistryCancelRequest
            ? $params
            : McpRegistryCancelRequest::fromArray($params))->toArray();

        return McpRegistryCancelResult::fromArray(
            $this->client->request('mcp.registry.cancel', $paramsArray),
        );
    }

    /** Resolve the MCP registry policy for an account and workspace. */
    public function resolvePolicy(McpRegistryResolvePolicyRequest|array $params = []): McpRegistryResolvePolicyResult
    {
        $paramsArray = ($params instanceof McpRegistryResolvePolicyRequest
            ? $params
            : McpRegistryResolvePolicyRequest::fromArray($params))->toArray();

        return McpRegistryResolvePolicyResult::fromArray(
            $this->client->request('mcp.registry.resolvePolicy', $paramsArray),
        );
    }

    /** Filter MCP configuration using a resolved registry policy. */
    public function filterConfig(McpRegistryFilterConfigRequest|array $params): McpRegistryFilterConfigResult
    {
        $paramsArray = ($params instanceof McpRegistryFilterConfigRequest
            ? $params
            : McpRegistryFilterConfigRequest::fromArray($params))->toArray();

        return McpRegistryFilterConfigResult::fromArray(
            $this->client->request('mcp.registry.filterConfig', $paramsArray),
        );
    }
}
