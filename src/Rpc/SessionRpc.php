<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\InterruptMainTurnRequest;
use Revolution\Copilot\Types\Rpc\InterruptMainTurnResult;
use Revolution\Copilot\Types\Rpc\SendMessagesRequest;
use Revolution\Copilot\Types\Rpc\SendMessagesResult;
use Revolution\Copilot\Types\Rpc\SessionEscalateRequest;
use Revolution\Copilot\Types\Rpc\SessionEscalateResult;
use Revolution\Copilot\Types\Rpc\SessionSuspendRequest;
use Revolution\Copilot\Types\Rpc\ShutdownRequest;

/**
 * Typed session-scoped RPC methods.
 */
class SessionRpc
{
    public function __construct(
        protected JsonRpcClient $client,
        protected string $sessionId,
    ) {}

    /**
     * Model RPC operations.
     */
    public function model(): PendingModel
    {
        return new PendingModel($this->client, $this->sessionId);
    }

    /**
     * Mode RPC operations.
     */
    public function mode(): PendingMode
    {
        return new PendingMode($this->client, $this->sessionId);
    }

    /**
     * Next Action Prediction RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function nextActionPrediction(): PendingNextActionPrediction
    {
        return new PendingNextActionPrediction($this->client, $this->sessionId);
    }

    /**
     * Session feature-flag RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function featureFlags(): PendingFeatureFlags
    {
        return new PendingFeatureFlags($this->client, $this->sessionId);
    }

    /**
     * Name RPC operations.
     */
    public function name(): PendingName
    {
        return new PendingName($this->client, $this->sessionId);
    }

    /**
     * Plan RPC operations.
     */
    public function plan(): PendingPlan
    {
        return new PendingPlan($this->client, $this->sessionId);
    }

    /**
     * Workspaces RPC operations.
     */
    public function workspaces(): PendingWorkspaces
    {
        return new PendingWorkspaces($this->client, $this->sessionId);
    }

    /**
     * Repository index RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function index(): PendingIndex
    {
        return new PendingIndex($this->client, $this->sessionId);
    }

    /**
     * Autopilot objective RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function autopilotObjective(): PendingAutopilotObjective
    {
        return new PendingAutopilotObjective($this->client, $this->sessionId);
    }

    /**
     * Internal Autopilot RPC operations.
     *
     * @internal
     */
    public function autopilot(): PendingAutopilot
    {
        return new PendingAutopilot($this->client, $this->sessionId);
    }

    /**
     * Instructions RPC operations.
     */
    public function instructions(): PendingInstructions
    {
        return new PendingInstructions($this->client, $this->sessionId);
    }

    /**
     * Language-server protocol operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function lsp(): PendingLsp
    {
        return new PendingLsp($this->client, $this->sessionId);
    }

    /**
     * Fleet RPC operations.
     */
    public function fleet(): PendingFleet
    {
        return new PendingFleet($this->client, $this->sessionId);
    }

    /**
     * Agent RPC operations.
     */
    public function agent(): PendingAgent
    {
        return new PendingAgent($this->client, $this->sessionId);
    }

    /**
     * Skills RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function skills(): PendingSkills
    {
        return new PendingSkills($this->client, $this->sessionId);
    }

    /**
     * MCP server RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function mcp(): PendingMcp
    {
        return new PendingMcp($this->client, $this->sessionId);
    }

    /**
     * Workflow RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function workflow(): PendingWorkflow
    {
        return new PendingWorkflow($this->client, $this->sessionId);
    }

    /** Experimental session account operations. */
    public function account(): PendingSessionAccount
    {
        return new PendingSessionAccount($this->client, $this->sessionId);
    }

    /**
     * Diagnostics RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function diagnostics(): PendingDiagnostics
    {
        return new PendingDiagnostics($this->client, $this->sessionId);
    }

    /**
     * Connector RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function connectors(): PendingConnectors
    {
        return new PendingConnectors($this->client, $this->sessionId);
    }

    /**
     * Session-managed settings RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function managedSettings(): PendingManagedSettings
    {
        return new PendingManagedSettings($this->client, $this->sessionId);
    }

    /**
     * Session customization reload operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function customizations(): PendingCustomizations
    {
        return new PendingCustomizations($this->client, $this->sessionId);
    }

    /**
     * Plugins RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function plugins(): PendingPlugins
    {
        return new PendingPlugins($this->client, $this->sessionId);
    }

    /**
     * Extensions RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function extensions(): PendingExtensions
    {
        return new PendingExtensions($this->client, $this->sessionId);
    }

    /**
     * History RPC operations (compaction, truncation).
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function history(): PendingHistory
    {
        return new PendingHistory($this->client, $this->sessionId);
    }

    /**
     * Session-scoped tools RPC operations (protocol v3+).
     *
     * Used to respond to tool call requests received as session events.
     */
    public function tools(): PendingTools
    {
        return new PendingTools($this->client, $this->sessionId);
    }

    /**
     * Session-scoped permissions RPC operations (protocol v3+).
     *
     * Used to respond to permission requests received as session events.
     */
    public function permissions(): PendingPermissions
    {
        return new PendingPermissions($this->client, $this->sessionId);
    }

    /**
     * Session-scoped commands RPC operations.
     *
     * Used to respond to command invocation events.
     */
    public function commands(): PendingCommands
    {
        return new PendingCommands($this->client, $this->sessionId);
    }

    /**
     * Sandbox RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function sandbox(): PendingSandbox
    {
        return new PendingSandbox($this->client, $this->sessionId);
    }

    /**
     * UI RPC operations.
     *
     * Used to respond to UI elicitation requests.
     */
    public function ui(): PendingUi
    {
        return new PendingUi($this->client, $this->sessionId);
    }

    /**
     * Completions RPC operations.
     *
     * Used to get host-driven completion items for the composer input.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function completions(): PendingCompletions
    {
        return new PendingCompletions($this->client, $this->sessionId);
    }

    /**
     * Session log RPC operations.
     *
     * Used to log messages to the session timeline.
     */
    public function log(): PendingLog
    {
        return new PendingLog($this->client, $this->sessionId);
    }

    /**
     * Metadata RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function metadata(): PendingMetadata
    {
        return new PendingMetadata($this->client, $this->sessionId);
    }

    /**
     * Session-scoped content-exclusion RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function contentExclusion(): PendingSessionContentExclusion
    {
        return new PendingSessionContentExclusion($this->client, $this->sessionId);
    }

    /**
     * Session dynamic-context RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function dynamicContext(): PendingSessionDynamicContext
    {
        return new PendingSessionDynamicContext($this->client, $this->sessionId);
    }

    /**
     * Event log RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function eventLog(): PendingEventLog
    {
        return new PendingEventLog($this->client, $this->sessionId);
    }

    /**
     * Debug log collection RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function debug(): PendingDebug
    {
        return new PendingDebug($this->client, $this->sessionId);
    }

    /**
     * Shell RPC operations.
     *
     * Used to execute and manage shell commands within the session.
     */
    public function shell(): PendingShell
    {
        return new PendingShell($this->client, $this->sessionId);
    }

    /**
     * Usage metrics RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function usage(): PendingUsage
    {
        return new PendingUsage($this->client, $this->sessionId);
    }

    /**
     * Session memory RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function memory(): PendingMemory
    {
        return new PendingMemory($this->client, $this->sessionId);
    }

    /**
     * Session telemetry RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function telemetry(): PendingSessionTelemetry
    {
        return new PendingSessionTelemetry($this->client, $this->sessionId);
    }

    /**
     * Session quota RPC operations.
     *
     * @experimental This API group may change or be removed.
     */
    public function quota(): PendingQuota
    {
        return new PendingQuota($this->client, $this->sessionId);
    }

    /**
     * Session GitHub authentication RPC operations.
     */
    public function gitHubAuth(): PendingSessionAuth
    {
        return new PendingSessionAuth($this->client, $this->sessionId);
    }

    /**
     * Provider RPC operations.
     *
     * Returns the provider endpoint and credentials the session is currently configured to use.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function provider(): PendingProvider
    {
        return new PendingProvider($this->client, $this->sessionId);
    }

    /**
     * Provider-adapter discovery and model configuration operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function providers(): PendingProviders
    {
        return new PendingProviders($this->client, $this->sessionId);
    }

    /**
     * Tasks RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function tasks(): PendingTasks
    {
        return new PendingTasks($this->client, $this->sessionId);
    }

    /**
     * Remote session RPC operations (Mission Control integration).
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function remote(): PendingRemote
    {
        return new PendingRemote($this->client, $this->sessionId);
    }

    /**
     * Session visibility RPC operations (Mission Control sharing status).
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function visibility(): PendingVisibility
    {
        return new PendingVisibility($this->client, $this->sessionId);
    }

    /**
     * Local session management RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function management(): PendingSessionManagement
    {
        return new PendingSessionManagement($this->client, $this->sessionId);
    }

    /**
     * MCP headers RPC operations (dynamic headers refresh).
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function mcpHeaders(): PendingMcpHeaders
    {
        return new PendingMcpHeaders($this->client, $this->sessionId);
    }

    /**
     * Queue RPC operations.
     *
     * Used to inspect and manage pending queued items in the session.
     */
    public function queue(): PendingQueue
    {
        return new PendingQueue($this->client, $this->sessionId);
    }

    /**
     * Schedule RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function schedule(): PendingSchedule
    {
        return new PendingSchedule($this->client, $this->sessionId);
    }

    /**
     * Session limit prediction RPC operations.
     *
     * @experimental This API group is experimental and may change or be removed.
     */
    public function limitPrediction(): PendingLimitPrediction
    {
        return new PendingLimitPrediction($this->client, $this->sessionId);
    }

    /**
     * Canvas RPC operations.
     *
     * @experimental This API is experimental and may change or be removed.
     */
    public function canvas(): PendingCanvas
    {
        return new PendingCanvas($this->client, $this->sessionId);
    }

    /**
     * Suspend the current session.
     *
     * Suspends the session, pausing its execution until resumed.
     */
    public function suspend(SessionSuspendRequest|array $params = []): void
    {
        $paramsArray = $params instanceof SessionSuspendRequest
            ? $params->toArray()
            : SessionSuspendRequest::fromArray($params)->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        $this->client->request('session.suspend', $paramsArray);
    }

    /**
     * Shut down this session and dispatch its deferred session-end hooks.
     *
     * @experimental
     */
    public function shutdown(ShutdownRequest|array $params = []): void
    {
        $paramsArray = $params instanceof ShutdownRequest
            ? $params->toArray()
            : ShutdownRequest::fromArray($params)->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        $this->client->request('session.shutdown', $paramsArray);
    }

    /**
     * Send zero or more user messages to the session in a single turn.
     *
     * All provided messages are appended in order, then exactly one agent turn runs.
     * When the list is empty, one turn runs over existing history with no new user message.
     * Remote-backed (Mission Control) sessions do not support this method.
     *
     * @experimental This API is experimental and may change or be removed.
     */
    public function sendMessages(SendMessagesRequest|array $params): SendMessagesResult
    {
        $paramsArray = ($params instanceof SendMessagesRequest ? $params : SendMessagesRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return SendMessagesResult::fromArray(
            $this->client->request('session.sendMessages', $paramsArray),
        );
    }

    /**
     * Interrupt the main agent turn without cancelling running background work.
     *
     * @experimental This API is experimental and may change or be removed.
     */
    public function interruptMainTurn(InterruptMainTurnRequest|array $params = []): InterruptMainTurnResult
    {
        $paramsArray = $params instanceof InterruptMainTurnRequest
            ? $params->toArray()
            : InterruptMainTurnRequest::fromArray($params)->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return InterruptMainTurnResult::fromArray(
            $this->client->request('session.interruptMainTurn', $paramsArray),
        );
    }

    /**
     * Escalate the current or most recent Auto/Fusion turn and dispatch a handoff.
     *
     * @experimental This API is experimental and may change or be removed.
     */
    public function escalate(SessionEscalateRequest|array $params = []): SessionEscalateResult
    {
        $paramsArray = $params instanceof SessionEscalateRequest
            ? $params->toArray()
            : SessionEscalateRequest::fromArray($params)->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return SessionEscalateResult::fromArray(
            $this->client->request('session.escalate', $paramsArray),
        );
    }

    /**
     * Cancel all running background agents without interrupting the main turn.
     *
     * @experimental This API is experimental and may change or be removed.
     */
    public function cancelAllBackgroundAgents(): int
    {
        return $this->client->request('session.cancelAllBackgroundAgents', [
            'sessionId' => $this->sessionId,
        ]);
    }
}
