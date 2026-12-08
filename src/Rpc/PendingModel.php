<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\CurrentModel;
use Revolution\Copilot\Types\Rpc\ModelApplyStartupOverlayRequest;
use Revolution\Copilot\Types\Rpc\ModelClearStartupSeedRequest;
use Revolution\Copilot\Types\Rpc\ModelClearStartupSeedResult;
use Revolution\Copilot\Types\Rpc\ModelGetReasoningSummariesRequest;
use Revolution\Copilot\Types\Rpc\ModelGetReasoningSummariesResult;
use Revolution\Copilot\Types\Rpc\ModelListRequest;
use Revolution\Copilot\Types\Rpc\ModelSetAllowedModelsRequest;
use Revolution\Copilot\Types\Rpc\ModelSetAllowedModelsResult;
use Revolution\Copilot\Types\Rpc\ModelSetReasoningEffortRequest;
use Revolution\Copilot\Types\Rpc\ModelSetReasoningEffortResult;
use Revolution\Copilot\Types\Rpc\ModelSetServiceTierRequest;
use Revolution\Copilot\Types\Rpc\ModelSetServiceTierResult;
use Revolution\Copilot\Types\Rpc\ModelStartupAdmissionRequest;
use Revolution\Copilot\Types\Rpc\ModelStartupAdmissionResult;
use Revolution\Copilot\Types\Rpc\ModelSwitchAutoTierRequest;
use Revolution\Copilot\Types\Rpc\ModelSwitchAutoTierResult;
use Revolution\Copilot\Types\Rpc\ModelSwitchFusionTierRequest;
use Revolution\Copilot\Types\Rpc\ModelSwitchToRequest;
use Revolution\Copilot\Types\Rpc\ModelSwitchToResult;
use Revolution\Copilot\Types\Rpc\SessionModelGetSelectionPolicyResult;
use Revolution\Copilot\Types\Rpc\SessionModelList;

/**
 * Pending model RPC operations for a session.
 */
class PendingModel
{
    public function __construct(
        protected JsonRpcClient $client,
        protected string $sessionId,
    ) {}

    /**
     * Get the current model for this session.
     */
    public function getCurrent(): CurrentModel
    {
        return CurrentModel::fromArray(
            $this->client->request('session.model.getCurrent', [
                'sessionId' => $this->sessionId,
            ]),
        );
    }

    /**
     * Get cached model selection policy for this session.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function getSelectionPolicy(): SessionModelGetSelectionPolicyResult
    {
        return SessionModelGetSelectionPolicyResult::fromArray(
            $this->client->request('session.model.getSelectionPolicy', [
                'sessionId' => $this->sessionId,
            ]),
        );
    }

    /**
     * Get reasoning-summary visibility policy for the current model.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function getReasoningSummaries(ModelGetReasoningSummariesRequest|array $params = []): ModelGetReasoningSummariesResult
    {
        $paramsArray = ($params instanceof ModelGetReasoningSummariesRequest
            ? $params
            : ModelGetReasoningSummariesRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return ModelGetReasoningSummariesResult::fromArray(
            $this->client->request('session.model.getReasoningSummaries', $paramsArray),
        );
    }

    /**
     * Update the reasoning effort without changing the selected model.
     *
     * @experimental
     */
    public function setReasoningEffort(ModelSetReasoningEffortRequest|array $params): ModelSetReasoningEffortResult
    {
        $paramsArray = ($params instanceof ModelSetReasoningEffortRequest
            ? $params
            : ModelSetReasoningEffortRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return ModelSetReasoningEffortResult::fromArray(
            $this->client->request('session.model.setReasoningEffort', $paramsArray),
        );
    }

    /**
     * Update the service tier without changing the selected model.
     *
     * @experimental
     */
    public function setServiceTier(ModelSetServiceTierRequest|array $params): ModelSetServiceTierResult
    {
        $paramsArray = ($params instanceof ModelSetServiceTierRequest
            ? $params
            : ModelSetServiceTierRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return ModelSetServiceTierResult::fromArray(
            $this->client->request('session.model.setServiceTier', $paramsArray),
        );
    }

    /**
     * Switch to a different model.
     */
    public function switchTo(ModelSwitchToRequest|array $params): ModelSwitchToResult
    {
        $paramsArray = ($params instanceof ModelSwitchToRequest ? $params : ModelSwitchToRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return ModelSwitchToResult::fromArray(
            $this->client->request('session.model.switchTo', $paramsArray),
        );
    }

    /**
     * List models available to this session.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function list(ModelListRequest|array $params = []): SessionModelList
    {
        $paramsArray = ($params instanceof ModelListRequest ? $params : ModelListRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return SessionModelList::fromArray(
            $this->client->request('session.model.list', $paramsArray),
        );
    }

    /**
     * Change the Auto routing preference without changing the selected model.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function switchAutoTier(ModelSwitchAutoTierRequest|array $params): ModelSwitchAutoTierResult
    {
        $paramsArray = ($params instanceof ModelSwitchAutoTierRequest ? $params : ModelSwitchAutoTierRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return ModelSwitchAutoTierResult::fromArray(
            $this->client->request('session.model.switchAutoTier', $paramsArray),
        );
    }

    /**
     * Change the Copilot Fusion tier without changing the selected model.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function switchFusionTier(ModelSwitchFusionTierRequest|array $params): ModelSwitchAutoTierResult
    {
        $paramsArray = ($params instanceof ModelSwitchFusionTierRequest ? $params : ModelSwitchFusionTierRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return ModelSwitchAutoTierResult::fromArray(
            $this->client->request('session.model.switchFusionTier', $paramsArray),
        );
    }

    /**
     * Replace or clear the host-supplied model allowlist for this running session.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function setAllowedModels(ModelSetAllowedModelsRequest|array $params): ModelSetAllowedModelsResult
    {
        $paramsArray = ($params instanceof ModelSetAllowedModelsRequest ? $params : ModelSetAllowedModelsRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return ModelSetAllowedModelsResult::fromArray(
            $this->client->request('session.model.setAllowedModels', $paramsArray),
        );
    }

    /**
     * Apply managed and repository model overrides to the session.
     *
     * @experimental
     */
    public function applyStartupOverlay(ModelApplyStartupOverlayRequest|array $params): ModelSwitchToResult
    {
        $paramsArray = ($params instanceof ModelApplyStartupOverlayRequest
            ? $params
            : ModelApplyStartupOverlayRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return ModelSwitchToResult::fromArray(
            $this->client->request('session.model.applyStartupOverlay', $paramsArray),
        );
    }

    /**
     * Read cached startup model admission state and optionally claim the enablement prompt.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function startupAdmission(ModelStartupAdmissionRequest|array $params = []): ModelStartupAdmissionResult
    {
        $paramsArray = ($params instanceof ModelStartupAdmissionRequest
            ? $params
            : ModelStartupAdmissionRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return ModelStartupAdmissionResult::fromArray(
            $this->client->request('session.model.startupAdmission', $paramsArray),
        );
    }

    /**
     * Clear an unchanged startup model/provider seed before default model resolution.
     *
     * @internal This operation is intended for SDK host coordination.
     */
    public function clearStartupSeed(ModelClearStartupSeedRequest|array $params): ModelClearStartupSeedResult
    {
        $paramsArray = ($params instanceof ModelClearStartupSeedRequest
            ? $params
            : ModelClearStartupSeedRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return ModelClearStartupSeedResult::fromArray(
            $this->client->request('session.model.clearStartupSeed', $paramsArray),
        );
    }
}
