<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\SandboxCheckRequirementsResult;
use Revolution\Copilot\Types\Rpc\SandboxHostSupport;
use Revolution\Copilot\Types\Rpc\SandboxPathGrantWarningParams;
use Revolution\Copilot\Types\Rpc\SandboxPathGrantWarningResult;
use Revolution\Copilot\Types\Rpc\SandboxVerifyRequirementsResult;

/**
 * Pending server-scoped sandbox RPC operations.
 *
 * @experimental This API group is experimental and may change or be removed.
 */
class PendingServerSandbox
{
    public function __construct(
        protected JsonRpcClient $client,
    ) {}

    /**
     * Check whether the host can run the command sandbox.
     *
     * @experimental This API is experimental and may change or be removed.
     */
    public function getHostSupport(): SandboxHostSupport
    {
        return SandboxHostSupport::fromArray(
            $this->client->request('sandbox.getHostSupport', []),
        );
    }

    /**
     * Inspect host sandbox dependencies without modifying the host.
     *
     * @experimental
     *
     * @since 1.0.0
     */
    public function checkRequirements(): SandboxCheckRequirementsResult
    {
        return SandboxCheckRequirementsResult::fromArray(
            $this->client->request('sandbox.checkRequirements', (object) []),
        );
    }

    /**
     * Verify sandbox operation; this may take tens of seconds.
     *
     * @experimental
     *
     * @since 1.0.0
     */
    public function verifyRequirements(): SandboxVerifyRequirementsResult
    {
        return SandboxVerifyRequirementsResult::fromArray(
            $this->client->request('sandbox.verifyRequirements', (object) [], null),
        );
    }

    /**
     * Get the runtime's advice for a sandbox path grant.
     *
     * @experimental
     */
    public function getPathGrantWarning(SandboxPathGrantWarningParams|array $params): SandboxPathGrantWarningResult
    {
        $paramsArray = ($params instanceof SandboxPathGrantWarningParams
            ? $params
            : SandboxPathGrantWarningParams::fromArray($params))->toArray();

        return SandboxPathGrantWarningResult::fromArray(
            $this->client->request('sandbox.getPathGrantWarning', $paramsArray),
        );
    }
}
