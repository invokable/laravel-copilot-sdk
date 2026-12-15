<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\PendingPermissionRequestList;
use Revolution\Copilot\Types\Rpc\PermissionDecisionRequest;
use Revolution\Copilot\Types\Rpc\PermissionPromptShownNotification;
use Revolution\Copilot\Types\Rpc\PermissionRequestResult;
use Revolution\Copilot\Types\Rpc\PermissionsCapabilities;
use Revolution\Copilot\Types\Rpc\PermissionsClearResumeEscalationResult;
use Revolution\Copilot\Types\Rpc\PermissionsConfigureParams;
use Revolution\Copilot\Types\Rpc\PermissionsConfigureResult;
use Revolution\Copilot\Types\Rpc\PermissionsGetModeResult;
use Revolution\Copilot\Types\Rpc\PermissionsModifyRulesParams;
use Revolution\Copilot\Types\Rpc\PermissionsModifyRulesResult;
use Revolution\Copilot\Types\Rpc\PermissionsNotifyPromptShownResult;
use Revolution\Copilot\Types\Rpc\PermissionsPendingRequestsRequest;
use Revolution\Copilot\Types\Rpc\PermissionsResetSessionApprovalsResult;
use Revolution\Copilot\Types\Rpc\PermissionsSetApproveAllRequest;
use Revolution\Copilot\Types\Rpc\PermissionsSetApproveAllResult;
use Revolution\Copilot\Types\Rpc\PermissionsSetModeRequest;
use Revolution\Copilot\Types\Rpc\PermissionsSetModeResult;
use Revolution\Copilot\Types\Rpc\PermissionsSetRequiredRequest;
use Revolution\Copilot\Types\Rpc\PermissionsSetRequiredResult;
use Revolution\Copilot\Types\Rpc\SessionPermissionsCheckSamplingApprovalRequest;
use Revolution\Copilot\Types\Rpc\SessionPermissionsCheckSamplingApprovalResult;
use Revolution\Copilot\Types\Rpc\SessionPermissionsGetAllowAllResult;
use Revolution\Copilot\Types\Rpc\SessionPermissionsManagedReviewRequiredRequest;
use Revolution\Copilot\Types\Rpc\SessionPermissionsNotifyPendingPromptShownRequest;

/**
 * Pending session-scoped permissions RPC operations.
 *
 * Used to respond to permission requests received as session events (protocol v3+).
 * For protocol v2, permission requests are handled automatically by the permission handler.
 */
class PendingPermissions
{
    public function __construct(
        protected JsonRpcClient $client,
        protected string $sessionId,
    ) {}

    /**
     * Handle a pending permission request by approving or denying it.
     */
    public function handlePendingPermissionRequest(PermissionDecisionRequest|array $params): PermissionRequestResult
    {
        $paramsArray = ($params instanceof PermissionDecisionRequest ? $params : PermissionDecisionRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return PermissionRequestResult::fromArray(
            $this->client->request('session.permissions.handlePendingPermissionRequest', $paramsArray),
        );
    }

    /**
     * Set approve-all mode for this session's permissions.
     */
    public function setApproveAll(PermissionsSetApproveAllRequest|array $params): PermissionsSetApproveAllResult
    {
        $paramsArray = ($params instanceof PermissionsSetApproveAllRequest ? $params : PermissionsSetApproveAllRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return PermissionsSetApproveAllResult::fromArray(
            $this->client->request('session.permissions.setApproveAll', $paramsArray),
        );
    }

    /**
     * Reset all session-scoped permission approvals.
     */
    public function resetSessionApprovals(): PermissionsResetSessionApprovalsResult
    {
        return PermissionsResetSessionApprovalsResult::fromArray(
            $this->client->request('session.permissions.resetSessionApprovals', [
                'sessionId' => $this->sessionId,
            ]),
        );
    }

    /**
     * Clear the permission escalation restored from this session's history.
     *
     * @experimental
     */
    public function clearResumeEscalation(): PermissionsClearResumeEscalationResult
    {
        return PermissionsClearResumeEscalationResult::fromArray(
            $this->client->request('session.permissions.clearResumeEscalation', [
                'sessionId' => $this->sessionId,
            ]),
        );
    }

    /**
     * Read the effective permission escalation and the original launch baseline.
     *
     * @experimental
     */
    public function getAllowAll(): SessionPermissionsGetAllowAllResult
    {
        return SessionPermissionsGetAllowAllResult::fromArray(
            $this->client->request('session.permissions.getAllowAll', [
                'sessionId' => $this->sessionId,
            ]),
        );
    }

    /**
     * Read whether permission prompts must produce session events.
     *
     * @experimental
     */
    public function getRequired(): bool
    {
        return (bool) $this->client->request('session.permissions.getRequired', [
            'sessionId' => $this->sessionId,
        ]);
    }

    /**
     * Check whether the managed policy requires review of a permission request.
     *
     * @experimental
     */
    public function managedReviewRequired(SessionPermissionsManagedReviewRequiredRequest|array $params): bool
    {
        $paramsArray = ($params instanceof SessionPermissionsManagedReviewRequiredRequest
            ? $params
            : SessionPermissionsManagedReviewRequiredRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return (bool) $this->client->request('session.permissions.managedReviewRequired', $paramsArray);
    }

    /**
     * Check standing sampling approval for an MCP server.
     *
     * @experimental
     */
    public function checkSamplingApproval(SessionPermissionsCheckSamplingApprovalRequest|array $params): SessionPermissionsCheckSamplingApprovalResult
    {
        $paramsArray = ($params instanceof SessionPermissionsCheckSamplingApprovalRequest
            ? $params
            : SessionPermissionsCheckSamplingApprovalRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return SessionPermissionsCheckSamplingApprovalResult::fromArray(
            $this->client->request('session.permissions.checkSamplingApproval', $paramsArray),
        );
    }

    /**
     * Additional model-context directories RPC operations.
     *
     * @experimental
     */
    public function additionalDirectories(): PendingPermissionsAdditionalDirectories
    {
        return new PendingPermissionsAdditionalDirectories($this->client, $this->sessionId);
    }

    /**
     * Path-related permissions RPC operations.
     */
    public function paths(): PendingPermissionsPaths
    {
        return new PendingPermissionsPaths($this->client, $this->sessionId);
    }

    /**
     * URL-related permissions RPC operations.
     */
    public function urls(): PendingPermissionsUrls
    {
        return new PendingPermissionsUrls($this->client, $this->sessionId);
    }

    /**
     * Location-scoped permissions RPC operations.
     */
    public function locations(): PendingPermissionsLocations
    {
        return new PendingPermissionsLocations($this->client, $this->sessionId);
    }

    /**
     * Folder trust RPC operations.
     */
    public function folderTrust(): PendingPermissionsFolderTrust
    {
        return new PendingPermissionsFolderTrust($this->client, $this->sessionId);
    }

    /**
     * Configure session permission policy fields.
     */
    public function configure(PermissionsConfigureParams|array $params): PermissionsConfigureResult
    {
        $paramsArray = ($params instanceof PermissionsConfigureParams ? $params : PermissionsConfigureParams::fromArray($params))->toArray();
        if (isset($paramsArray['boundTargets']['targets']) && $paramsArray['boundTargets']['targets'] === []) {
            $paramsArray['boundTargets']['targets'] = (object) [];
        }
        $paramsArray['sessionId'] = $this->sessionId;

        return PermissionsConfigureResult::fromArray(
            $this->client->request('session.permissions.configure', $paramsArray),
        );
    }

    /**
     * List currently pending permission requests.
     */
    public function pendingRequests(PermissionsPendingRequestsRequest|array $params = []): PendingPermissionRequestList
    {
        $paramsArray = ($params instanceof PermissionsPendingRequestsRequest ? $params : PermissionsPendingRequestsRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return PendingPermissionRequestList::fromArray(
            $this->client->request('session.permissions.pendingRequests', $paramsArray),
        );
    }

    /**
     * Add/remove session- or location-scoped permission rules.
     */
    public function modifyRules(PermissionsModifyRulesParams|array $params): PermissionsModifyRulesResult
    {
        $paramsArray = ($params instanceof PermissionsModifyRulesParams ? $params : PermissionsModifyRulesParams::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return PermissionsModifyRulesResult::fromArray(
            $this->client->request('session.permissions.modifyRules', $paramsArray),
        );
    }

    /**
     * Toggle whether permission prompts are bridged as session events.
     */
    public function setRequired(PermissionsSetRequiredRequest|array $params): PermissionsSetRequiredResult
    {
        $paramsArray = ($params instanceof PermissionsSetRequiredRequest ? $params : PermissionsSetRequiredRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return PermissionsSetRequiredResult::fromArray(
            $this->client->request('session.permissions.setRequired', $paramsArray),
        );
    }

    /**
     * Notify that a permission prompt was shown to the user.
     */
    public function notifyPromptShown(PermissionPromptShownNotification|array $params): PermissionsNotifyPromptShownResult
    {
        $paramsArray = ($params instanceof PermissionPromptShownNotification ? $params : PermissionPromptShownNotification::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return PermissionsNotifyPromptShownResult::fromArray(
            $this->client->request('session.permissions.notifyPromptShown', $paramsArray),
        );
    }

    /**
     * Notify that a pending permission prompt was shown to the user.
     *
     * @experimental
     */
    public function notifyPendingPromptShown(SessionPermissionsNotifyPendingPromptShownRequest|array $params): PermissionsNotifyPromptShownResult
    {
        $paramsArray = ($params instanceof SessionPermissionsNotifyPendingPromptShownRequest ? $params : SessionPermissionsNotifyPendingPromptShownRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return PermissionsNotifyPromptShownResult::fromArray(
            $this->client->request('session.permissions.notifyPendingPromptShown', $paramsArray),
        );
    }

    /**
     * Set the permission mode for this session's permissions.
     *
     * `manual` follows the normal approval flow, `assisted` attaches LLM safety
     * recommendations, and `allow-all` automatically approves permission requests.
     *
     * @experimental
     */
    public function setMode(PermissionsSetModeRequest|array $params): PermissionsSetModeResult
    {
        $paramsArray = ($params instanceof PermissionsSetModeRequest ? $params : PermissionsSetModeRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return PermissionsSetModeResult::fromArray(
            $this->client->request('session.permissions.setMode', $paramsArray),
        );
    }

    /**
     * Get the current permission mode for this session's permissions.
     *
     * @experimental
     */
    public function getMode(): PermissionsGetModeResult
    {
        return PermissionsGetModeResult::fromArray(
            $this->client->request('session.permissions.getMode', [
                'sessionId' => $this->sessionId,
            ]),
        );
    }

    /**
     * Get the permission modes available under the session's feature and managed permission policy.
     *
     * @experimental
     */
    public function getCapabilities(): PermissionsCapabilities
    {
        return PermissionsCapabilities::fromArray(
            $this->client->request('session.permissions.getCapabilities', [
                'sessionId' => $this->sessionId,
            ]),
        );
    }
}
