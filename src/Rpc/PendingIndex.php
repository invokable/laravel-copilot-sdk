<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\SessionIndexRequestRequest;
use Revolution\Copilot\Types\Rpc\SessionIndexRequestResult;

/**
 * Pending session index RPC operations.
 *
 * @experimental This API group is experimental and may change or be removed.
 */
class PendingIndex
{
    public function __construct(
        protected JsonRpcClient $client,
        protected string $sessionId,
    ) {}

    /**
     * Request indexing of the session's repository.
     *
     * @experimental
     *
     * @param  SessionIndexRequestRequest|array{index: string}  $params
     */
    public function request(SessionIndexRequestRequest|array $params): SessionIndexRequestResult
    {
        $paramsArray = ($params instanceof SessionIndexRequestRequest
            ? $params
            : SessionIndexRequestRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return SessionIndexRequestResult::fromArray(
            $this->client->request('session.index.request', $paramsArray),
        );
    }
}
