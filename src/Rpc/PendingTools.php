<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\HandlePendingToolCallRequest;
use Revolution\Copilot\Types\Rpc\HandlePendingToolCallResult;
use Revolution\Copilot\Types\Rpc\PendingExternalToolRequestList;
use Revolution\Copilot\Types\Rpc\SessionToolsReportProgressRequest;
use Revolution\Copilot\Types\Rpc\TaskCompleteData;
use Revolution\Copilot\Types\Rpc\ToolResultExpanded;
use Revolution\Copilot\Types\Rpc\ToolsExecuteRequest;
use Revolution\Copilot\Types\Rpc\ToolsGetBuiltinAgentFlagOverridesResult;
use Revolution\Copilot\Types\Rpc\ToolsGetBuiltinDescriptorsRequest;
use Revolution\Copilot\Types\Rpc\ToolsGetBuiltinDescriptorsResult;
use Revolution\Copilot\Types\Rpc\ToolsGetCurrentMetadataResult;
use Revolution\Copilot\Types\Rpc\ToolsGetSubagentSettingsResult;
use Revolution\Copilot\Types\Rpc\ToolsInitializeAndValidateResult;
use Revolution\Copilot\Types\Rpc\ToolsSetRequest;
use Revolution\Copilot\Types\Rpc\ToolsTaskCompleteEventDataRequest;
use Revolution\Copilot\Types\Rpc\ToolsUpdateSubagentSettingsResult;
use Revolution\Copilot\Types\Rpc\UpdateSubagentSettingsRequest;

/**
 * Pending session-scoped tools RPC operations.
 *
 * Used to respond to tool call requests received as session events (protocol v3+).
 * For protocol v2, tool calls are handled automatically by the permission handler.
 */
class PendingTools
{
    public function __construct(
        protected JsonRpcClient $client,
        protected string $sessionId,
    ) {}

    /** @experimental */
    public function getBuiltinDescriptors(ToolsGetBuiltinDescriptorsRequest|array|null $params = null): ToolsGetBuiltinDescriptorsResult
    {
        $paramsArray = ($params instanceof ToolsGetBuiltinDescriptorsRequest ? $params : ToolsGetBuiltinDescriptorsRequest::fromArray($params ?? []))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return ToolsGetBuiltinDescriptorsResult::fromArray(
            $this->client->request('session.tools.getBuiltinDescriptors', $paramsArray),
        );
    }

    /** @experimental */
    public function getBuiltinAgentFlagOverrides(): ToolsGetBuiltinAgentFlagOverridesResult
    {
        return ToolsGetBuiltinAgentFlagOverridesResult::fromArray(
            $this->client->request('session.tools.getBuiltinAgentFlagOverrides', ['sessionId' => $this->sessionId]),
        );
    }

    /** @experimental */
    public function taskCompleteEventData(ToolsTaskCompleteEventDataRequest|array $params): TaskCompleteData
    {
        $paramsArray = ($params instanceof ToolsTaskCompleteEventDataRequest ? $params : ToolsTaskCompleteEventDataRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return TaskCompleteData::fromArray(
            $this->client->request('session.tools.taskCompleteEventData', $paramsArray),
        );
    }

    /**
     * Handle a pending tool call by providing its result or error.
     */
    public function handlePendingToolCall(HandlePendingToolCallRequest|array $params): HandlePendingToolCallResult
    {
        $paramsArray = ($params instanceof HandlePendingToolCallRequest ? $params : HandlePendingToolCallRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return HandlePendingToolCallResult::fromArray(
            $this->client->request('session.tools.handlePendingToolCall', $paramsArray),
        );
    }

    /**
     * Report progress for a pending external tool call.
     *
     * @experimental
     */
    public function reportProgress(SessionToolsReportProgressRequest|array $params): void
    {
        $paramsArray = ($params instanceof SessionToolsReportProgressRequest ? $params : SessionToolsReportProgressRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        $this->client->request('session.tools.reportProgress', $paramsArray);
    }

    /**
     * Initialize and validate the session's runtime tool set.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function initializeAndValidate(): ToolsInitializeAndValidateResult
    {
        return ToolsInitializeAndValidateResult::fromArray(
            $this->client->request('session.tools.initializeAndValidate', [
                'sessionId' => $this->sessionId,
            ]),
        );
    }

    /**
     * List external tool requests that are still waiting for a result.
     *
     * @experimental
     */
    public function listPendingRequests(): PendingExternalToolRequestList
    {
        return PendingExternalToolRequestList::fromArray(
            $this->client->request('session.tools.listPendingRequests', [
                'sessionId' => $this->sessionId,
            ]),
        );
    }

    /**
     * Get current lightweight tool metadata snapshot for this session.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function getCurrentMetadata(): ToolsGetCurrentMetadataResult
    {
        return ToolsGetCurrentMetadataResult::fromArray(
            $this->client->request('session.tools.getCurrentMetadata', [
                'sessionId' => $this->sessionId,
            ]),
        );
    }

    /**
     * Get the current configured subagent settings for this session.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function getSubagentSettings(): ToolsGetSubagentSettingsResult
    {
        return ToolsGetSubagentSettingsResult::fromArray(
            $this->client->request('session.tools.getSubagentSettings', [
                'sessionId' => $this->sessionId,
            ]),
        );
    }

    /** Replace all external tools supplied by this connection for the session. */
    public function set(ToolsSetRequest|array $params): array
    {
        $paramsArray = ($params instanceof ToolsSetRequest ? $params : ToolsSetRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return $this->client->request('session.tools.set', $paramsArray);
    }

    /**
     * Execute a tool from the session's currently offered tool set through the native invocation pipeline.
     *
     * @experimental
     */
    public function execute(ToolsExecuteRequest|array $params): string|ToolResultExpanded
    {
        $paramsArray = ($params instanceof ToolsExecuteRequest ? $params : ToolsExecuteRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        $result = $this->client->request('session.tools.execute', $paramsArray);

        if (is_string($result)) {
            return $result;
        }

        if (is_array($result)) {
            return ToolResultExpanded::fromArray($result);
        }

        throw new \UnexpectedValueException('Expected a string or expanded tool result from session.tools.execute.');
    }

    /**
     * Updates the current session's live subagent settings after user settings change.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function updateSubagentSettings(UpdateSubagentSettingsRequest|array $params): ToolsUpdateSubagentSettingsResult
    {
        $paramsArray = ($params instanceof UpdateSubagentSettingsRequest ? $params : UpdateSubagentSettingsRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return ToolsUpdateSubagentSettingsResult::fromArray(
            $this->client->request('session.tools.updateSubagentSettings', $paramsArray),
        );
    }
}
