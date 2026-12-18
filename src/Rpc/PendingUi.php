<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\SessionUiHandlePendingFusionFeedbackRequest;
use Revolution\Copilot\Types\Rpc\SessionUiRegisterDirectAutoModeSwitchHandlerRequest;
use Revolution\Copilot\Types\Rpc\SessionUiRegisterDirectAutoModeSwitchHandlerResult;
use Revolution\Copilot\Types\Rpc\SessionUiSnapshotResult;
use Revolution\Copilot\Types\Rpc\SessionUiSubmitFusionFeedbackDetailRequest;
use Revolution\Copilot\Types\Rpc\UIElicitationRequest;
use Revolution\Copilot\Types\Rpc\UIElicitationResponse;
use Revolution\Copilot\Types\Rpc\UIElicitationResult;
use Revolution\Copilot\Types\Rpc\UIEphemeralQueryRequest;
use Revolution\Copilot\Types\Rpc\UIEphemeralQueryResult;
use Revolution\Copilot\Types\Rpc\UIHandlePendingAutoModeSwitchRequest;
use Revolution\Copilot\Types\Rpc\UIHandlePendingElicitationRequest;
use Revolution\Copilot\Types\Rpc\UIHandlePendingExitPlanModeRequest;
use Revolution\Copilot\Types\Rpc\UIHandlePendingResult;
use Revolution\Copilot\Types\Rpc\UIHandlePendingSamplingRequest;
use Revolution\Copilot\Types\Rpc\UIHandlePendingSessionLimitsExhaustedRequest;
use Revolution\Copilot\Types\Rpc\UIHandlePendingUserInputRequest;
use Revolution\Copilot\Types\Rpc\UIUnregisterDirectAutoModeSwitchHandlerRequest;
use Revolution\Copilot\Types\Rpc\UIUnregisterDirectAutoModeSwitchHandlerResult;

/**
 * Pending UI RPC operations for a session.
 */
class PendingUi
{
    public function __construct(
        protected JsonRpcClient $client,
        protected string $sessionId,
    ) {}

    /**
     * Read the current transient prompts and native service state for the session UI.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function snapshot(): SessionUiSnapshotResult
    {
        return SessionUiSnapshotResult::fromArray(
            $this->client->request('session.ui.snapshot', [
                'sessionId' => $this->sessionId,
            ]),
        );
    }

    /**
     * Query the current conversation context without adding to its history.
     */
    public function ephemeralQuery(UIEphemeralQueryRequest|array $params): UIEphemeralQueryResult
    {
        $paramsArray = ($params instanceof UIEphemeralQueryRequest ? $params : UIEphemeralQueryRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return UIEphemeralQueryResult::fromArray(
            $this->client->request('session.ui.ephemeralQuery', $paramsArray),
        );
    }

    /**
     * Respond to a UI elicitation request.
     */
    public function elicitation(UIElicitationRequest|array $params): UIElicitationResponse
    {
        $paramsArray = ($params instanceof UIElicitationRequest ? $params : UIElicitationRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return UIElicitationResponse::fromArray(
            $this->client->request('session.ui.elicitation', $paramsArray),
        );
    }

    /**
     * Respond to a pending elicitation request from a broadcast event.
     */
    public function handlePendingElicitation(UIHandlePendingElicitationRequest|array $params): UIElicitationResult
    {
        $paramsArray = ($params instanceof UIHandlePendingElicitationRequest ? $params : UIHandlePendingElicitationRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return UIElicitationResult::fromArray(
            $this->client->request('session.ui.handlePendingElicitation', $paramsArray),
        );
    }

    /**
     * Respond to a pending user input request from a broadcast event.
     */
    public function handlePendingUserInput(UIHandlePendingUserInputRequest|array $params): UIHandlePendingResult
    {
        $paramsArray = ($params instanceof UIHandlePendingUserInputRequest ? $params : UIHandlePendingUserInputRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return UIHandlePendingResult::fromArray(
            $this->client->request('session.ui.handlePendingUserInput', $paramsArray),
        );
    }

    /**
     * Respond to a pending exit plan mode request from a broadcast event.
     */
    public function handlePendingExitPlanMode(UIHandlePendingExitPlanModeRequest|array $params): UIHandlePendingResult
    {
        $paramsArray = ($params instanceof UIHandlePendingExitPlanModeRequest ? $params : UIHandlePendingExitPlanModeRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return UIHandlePendingResult::fromArray(
            $this->client->request('session.ui.handlePendingExitPlanMode', $paramsArray),
        );
    }

    /**
     * Respond to a pending auto mode switch request from a broadcast event.
     */
    public function handlePendingAutoModeSwitch(UIHandlePendingAutoModeSwitchRequest|array $params): UIHandlePendingResult
    {
        $paramsArray = ($params instanceof UIHandlePendingAutoModeSwitchRequest ? $params : UIHandlePendingAutoModeSwitchRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return UIHandlePendingResult::fromArray(
            $this->client->request('session.ui.handlePendingAutoModeSwitch', $paramsArray),
        );
    }

    /**
     * Register an in-process handler for Auto mode switch requests.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function registerDirectAutoModeSwitchHandler(SessionUiRegisterDirectAutoModeSwitchHandlerRequest|array|null $params = null): SessionUiRegisterDirectAutoModeSwitchHandlerResult
    {
        $paramsArray = $params === null
            ? []
            : ($params instanceof SessionUiRegisterDirectAutoModeSwitchHandlerRequest
                ? $params
                : SessionUiRegisterDirectAutoModeSwitchHandlerRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return SessionUiRegisterDirectAutoModeSwitchHandlerResult::fromArray(
            $this->client->request('session.ui.registerDirectAutoModeSwitchHandler', $paramsArray),
        );
    }

    /**
     * Unregister an in-process handler for Auto mode switch requests.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function unregisterDirectAutoModeSwitchHandler(UIUnregisterDirectAutoModeSwitchHandlerRequest|array $params): UIUnregisterDirectAutoModeSwitchHandlerResult
    {
        $paramsArray = ($params instanceof UIUnregisterDirectAutoModeSwitchHandlerRequest ? $params : UIUnregisterDirectAutoModeSwitchHandlerRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return UIUnregisterDirectAutoModeSwitchHandlerResult::fromArray(
            $this->client->request('session.ui.unregisterDirectAutoModeSwitchHandler', $paramsArray),
        );
    }

    /**
     * Respond to a pending sampling request from a broadcast event.
     */
    public function handlePendingSampling(UIHandlePendingSamplingRequest|array $params): UIHandlePendingResult
    {
        $paramsArray = ($params instanceof UIHandlePendingSamplingRequest ? $params : UIHandlePendingSamplingRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return UIHandlePendingResult::fromArray(
            $this->client->request('session.ui.handlePendingSampling', $paramsArray),
        );
    }

    /**
     * Resolves a pending session_limits_exhausted.requested event with the user's selected limit action.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function handlePendingSessionLimitsExhausted(UIHandlePendingSessionLimitsExhaustedRequest|array $params): UIElicitationResult
    {
        $paramsArray = ($params instanceof UIHandlePendingSessionLimitsExhaustedRequest ? $params : UIHandlePendingSessionLimitsExhaustedRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return UIElicitationResult::fromArray(
            $this->client->request('session.ui.handlePendingSessionLimitsExhausted', $paramsArray),
        );
    }

    /**
     * Respond to a pending Copilot Fusion feedback request.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function handlePendingFusionFeedback(SessionUiHandlePendingFusionFeedbackRequest|array $params): void
    {
        $paramsArray = ($params instanceof SessionUiHandlePendingFusionFeedbackRequest ? $params : SessionUiHandlePendingFusionFeedbackRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        $this->client->request('session.ui.handlePendingFusionFeedback', $paramsArray);
    }

    /**
     * Add written detail once to an accepted negative Copilot Fusion rating.
     *
     * @experimental This method is part of an experimental API and may change or be removed.
     */
    public function submitFusionFeedbackDetail(SessionUiSubmitFusionFeedbackDetailRequest|array $params): void
    {
        $paramsArray = ($params instanceof SessionUiSubmitFusionFeedbackDetailRequest ? $params : SessionUiSubmitFusionFeedbackDetailRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        $this->client->request('session.ui.submitFusionFeedbackDetail', $paramsArray);
    }

    /**
     * Resolve a host-side ask-user interaction.
     */
    public function handleHumanAskUser(array $params): array
    {
        return $this->request('session.ui.handleHumanAskUser', $params);
    }

    /**
     * Resolve a pending human-input interaction.
     */
    public function handleHumanUserInput(array $params): array
    {
        return $this->request('session.ui.handleHumanUserInput', $params);
    }

    /**
     * Resolve a pending exit-plan-mode interaction.
     */
    public function handleHumanExitPlanMode(array $params): array
    {
        return $this->request('session.ui.handleHumanExitPlanMode', $params);
    }

    private function request(string $method, array $params): array
    {
        $params['sessionId'] = $this->sessionId;

        return $this->client->request($method, $params);
    }
}
