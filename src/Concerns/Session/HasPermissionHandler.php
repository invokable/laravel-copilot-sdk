<?php

declare(strict_types=1);

namespace Revolution\Copilot\Concerns\Session;

use Closure;
use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\Support\CancellationToken;
use Revolution\Copilot\Support\PermissionDecision;
use Revolution\Copilot\Types\Rpc\HostPolicyPreCheckRequest;
use Revolution\Copilot\Types\Rpc\HostPolicyPreCheckResult;
use Revolution\Copilot\Types\Rpc\PermissionDecisionContext;
use Revolution\Copilot\Types\Rpc\PermissionDecisionRequest;
use RuntimeException;
use Throwable;

/**
 * Manages permission request handler registration and execution.
 *
 * @internal
 */
trait HasPermissionHandler
{
    /**
     * Permission handler.
     *
     * @var Closure(array, array): array|null
     */
    protected ?Closure $permissionHandler = null;

    protected ?Closure $hostPolicyPreCheckHandler = null;

    /** @var array<int, CancellationToken> */
    protected array $pendingHostPolicyPreChecks = [];

    /**
     * @param  Closure(HostPolicyPreCheckRequest, array{signal: CancellationToken}): HostPolicyPreCheckResult|array  $handler
     *
     * @internal
     */
    public function registerHostPolicyPreCheckHandler(Closure $handler): void
    {
        $this->hostPolicyPreCheckHandler = $handler;
    }

    /** @internal */
    public function handleHostPolicyPreCheck(HostPolicyPreCheckRequest $request, CancellationToken $token): HostPolicyPreCheckResult
    {
        if ($this->hostPolicyPreCheckHandler === null || $this->disconnected) {
            throw new RuntimeException('Host policy pre-check owner is unavailable');
        }

        if ($token->isCancellationRequested()) {
            throw new JsonRpcException(-32800, 'Host policy pre-check cancelled');
        }

        $key = spl_object_id($token);
        $this->pendingHostPolicyPreChecks[$key] = $token;
        try {
            $result = ($this->hostPolicyPreCheckHandler)($request, ['signal' => $token]);

            if ($token->isCancellationRequested()) {
                throw new JsonRpcException(-32800, 'Host policy pre-check cancelled');
            }

            return $result instanceof HostPolicyPreCheckResult ? $result : HostPolicyPreCheckResult::fromArray($result);
        } finally {
            unset($this->pendingHostPolicyPreChecks[$key]);
        }
    }

    protected function cancelPendingHostPolicyPreChecks(): void
    {
        foreach ($this->pendingHostPolicyPreChecks as $token) {
            $token->cancel();
        }
    }

    /**
     * Register a permission handler.
     *
     * @param  Closure(array, array): array|null  $handler
     *
     * @internal
     */
    public function registerPermissionHandler(?Closure $handler): void
    {
        $this->permissionHandler = $handler;
    }

    /**
     * Handle a permission request.
     *
     * @internal
     */
    public function handlePermissionRequest(array $request): array
    {
        if ($this->permissionHandler === null) {
            return PermissionDecision::userNotAvailable();
        }

        try {
            $handlerResult = ($this->permissionHandler)($request, [
                'sessionId' => $this->sessionId,
                'managedSettingsEnabled' => $this->managedSettingsEnabled,
            ]);

            return $this->extractDecisionResult($handlerResult);
        } catch (Throwable $e) {
            report($e);

            return PermissionDecision::userNotAvailable();
        }
    }

    /**
     * Execute the permission handler and send the result back via RPC.
     * Runs in a new Fiber to allow async RPC calls without blocking the event loop.
     *
     * @internal
     */
    protected function executePermissionAndRespond(
        string $requestId,
        array $permissionRequest,
        ?array $promptRequest = null,
        ?array $assistedApprovalAssessment = null,
        ?string $commandSummary = null,
    ): void {
        $fiber = new \Fiber(function () use ($requestId, $permissionRequest, $promptRequest, $assistedApprovalAssessment, $commandSummary): void {
            try {
                $handlerResult = ($this->permissionHandler)($permissionRequest, [
                    'sessionId' => $this->sessionId,
                    'managedSettingsEnabled' => $this->managedSettingsEnabled,
                    ...($promptRequest === null ? [] : ['promptRequest' => $promptRequest]),
                    ...($assistedApprovalAssessment === null ? [] : ['assistedApprovalAssessment' => $assistedApprovalAssessment]),
                    ...($commandSummary === null ? [] : ['commandSummary' => $commandSummary]),
                ]);

                $result = $this->extractDecisionResult($handlerResult);
                $decisionContext = $this->extractDecisionContext($handlerResult);

                if (($result['kind'] ?? null) === PermissionDecision::NO_RESULT) {
                    return;
                }

                $this->rpc()->permissions()->handlePendingPermissionRequest(
                    new PermissionDecisionRequest(
                        requestId: $requestId,
                        result: $result,
                        decisionContext: $decisionContext,
                    )
                );
            } catch (Throwable $e) {
                report($e);

                try {
                    $this->rpc()->permissions()->handlePendingPermissionRequest(
                        new PermissionDecisionRequest(
                            requestId: $requestId,
                            result: PermissionDecision::userNotAvailable(),
                        )
                    );
                } catch (Throwable) {
                    // Connection lost or RPC error — nothing we can do
                }
            }
        });

        $fiber->start();
    }

    /**
     * Extract the plain decision result array from a handler return value,
     * unwrapping an attributed result (`['kind' => 'attributed', 'result' => ..., 'decisionContext' => ...]`) if present.
     *
     * @internal
     */
    protected function extractDecisionResult(array $handlerResult): array
    {
        if (($handlerResult['kind'] ?? null) === 'attributed') {
            return $handlerResult['result'] ?? [];
        }

        return $handlerResult;
    }

    /**
     * Extract the optional {@see PermissionDecisionContext} from an attributed handler return value.
     *
     * @internal
     */
    protected function extractDecisionContext(array $handlerResult): ?PermissionDecisionContext
    {
        if (($handlerResult['kind'] ?? null) === 'attributed' && isset($handlerResult['decisionContext'])) {
            return PermissionDecisionContext::fromArray($handlerResult['decisionContext']);
        }

        return null;
    }
}
