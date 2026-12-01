<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\RemoteEnableRequest;
use Revolution\Copilot\Types\Rpc\RemoteEnableResult;
use Revolution\Copilot\Types\Rpc\RemoteGetFrontendUrlRequest;
use Revolution\Copilot\Types\Rpc\RemoteGetFrontendUrlResult;
use Revolution\Copilot\Types\Rpc\RemoteNotifySteerableChangedRequest;

/**
 * Pending remote RPC operations for a session.
 *
 * @experimental This API group is experimental and may change or be removed.
 */
class PendingRemote
{
    public function __construct(
        protected JsonRpcClient $client,
        protected string $sessionId,
    ) {}

    /**
     * Enable remote session support.
     *
     * When enabled, sessions in a GitHub repository working directory are
     * accessible from GitHub web and mobile.
     *
     * @param  RemoteEnableRequest|array|null  $params  Optional remote session mode ("off", "export", or "on").
     */
    public function enable(RemoteEnableRequest|array|null $params = null): RemoteEnableResult
    {
        $paramsArray = [];

        if ($params !== null) {
            $paramsArray = ($params instanceof RemoteEnableRequest ? $params : RemoteEnableRequest::fromArray($params))->toArray();
        }

        $paramsArray['sessionId'] = $this->sessionId;

        return RemoteEnableResult::fromArray(
            $this->client->request('session.remote.enable', $paramsArray),
        );
    }

    /**
     * Disable remote session support.
     */
    public function disable(): void
    {
        $this->client->request('session.remote.disable', [
            'sessionId' => $this->sessionId,
        ]);
    }

    /**
     * Get the Mission Control frontend URL for this session, if attached.
     *
     * @experimental This API may change or be removed.
     */
    public function getFrontendUrl(RemoteGetFrontendUrlRequest|array|null $params = null): RemoteGetFrontendUrlResult
    {
        $paramsArray = $params === null
            ? []
            : ($params instanceof RemoteGetFrontendUrlRequest ? $params : RemoteGetFrontendUrlRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return RemoteGetFrontendUrlResult::fromArray(
            $this->client->request('session.remote.getFrontendUrl', $paramsArray),
        );
    }

    /**
     * Notify the runtime that this session's remote-steerability changed.
     */
    public function notifySteerableChanged(RemoteNotifySteerableChangedRequest|array $params): void
    {
        $paramsArray = ($params instanceof RemoteNotifySteerableChangedRequest
            ? $params
            : RemoteNotifySteerableChangedRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        $this->client->request('session.remote.notifySteerableChanged', $paramsArray);
    }
}
