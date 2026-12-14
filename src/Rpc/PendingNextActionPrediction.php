<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\NextActionPredictionReportInteractionRequest;
use Revolution\Copilot\Types\Rpc\NextActionPredictionReportSessionsRequest;
use Revolution\Copilot\Types\Rpc\NextActionPredictionSuggestResult;
use Revolution\Copilot\Types\Rpc\NextActionPredictionUpdateInputRequest;

/**
 * Pending Next Action Prediction operations for a session.
 *
 * @experimental This API group is experimental and may change or be removed.
 */
class PendingNextActionPrediction
{
    public function __construct(
        protected JsonRpcClient $client,
        protected string $sessionId,
    ) {}

    /** @experimental */
    public function suggest(): NextActionPredictionSuggestResult
    {
        return NextActionPredictionSuggestResult::fromArray(
            $this->client->request('session.nextActionPrediction.suggest', ['sessionId' => $this->sessionId]),
        );
    }

    /** @experimental */
    public function reportInteraction(NextActionPredictionReportInteractionRequest|array $params): void
    {
        $paramsArray = ($params instanceof NextActionPredictionReportInteractionRequest
            ? $params : NextActionPredictionReportInteractionRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        $this->client->request('session.nextActionPrediction.reportInteraction', $paramsArray);
    }

    /** @experimental */
    public function updateInput(NextActionPredictionUpdateInputRequest|array $params): void
    {
        $paramsArray = ($params instanceof NextActionPredictionUpdateInputRequest
            ? $params : NextActionPredictionUpdateInputRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        $this->client->request('session.nextActionPrediction.updateInput', $paramsArray);
    }

    /** @experimental */
    public function reportSessions(NextActionPredictionReportSessionsRequest|array $params): void
    {
        $paramsArray = ($params instanceof NextActionPredictionReportSessionsRequest
            ? $params : NextActionPredictionReportSessionsRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        $this->client->request('session.nextActionPrediction.reportSessions', $paramsArray);
    }
}
