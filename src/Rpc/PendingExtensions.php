<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\ExtensionList;
use Revolution\Copilot\Types\Rpc\ExtensionManagedPolicy;
use Revolution\Copilot\Types\Rpc\ExtensionsDisableRequest;
use Revolution\Copilot\Types\Rpc\ExtensionsEnableRequest;
use Revolution\Copilot\Types\Rpc\ExtensionsGetPolicyRequest;
use Revolution\Copilot\Types\Rpc\ExtensionsSetDisabledRequest;
use Revolution\Copilot\Types\Rpc\SendAttachmentsToMessageParams;

/**
 * Pending extensions RPC operations for a session.
 *
 * @experimental This API group is experimental and may change or be removed.
 */
class PendingExtensions
{
    public function __construct(
        protected JsonRpcClient $client,
        protected string $sessionId,
    ) {}

    /**
     * Get the runtime-derived standalone extension policy for this session.
     *
     * @experimental This method is experimental and may change or be removed.
     */
    public function getPolicy(): ExtensionManagedPolicy
    {
        $params = (new ExtensionsGetPolicyRequest)->toArray();
        $params['sessionId'] = $this->sessionId;

        return ExtensionManagedPolicy::fromArray(
            $this->client->request('session.extensions.getPolicy', $params),
        );
    }

    /**
     * List discovered extensions and their current status.
     */
    public function list(): ExtensionList
    {
        return ExtensionList::fromArray(
            $this->client->request('session.extensions.list', [
                'sessionId' => $this->sessionId,
            ]),
        );
    }

    /**
     * Reconcile the runtime-owned, effective extension membership for this session.
     *
     * @experimental This method is experimental and may change or be removed.
     */
    public function reconcile(): ExtensionList
    {
        return ExtensionList::fromArray(
            $this->client->request('session.extensions.reconcile', [
                'sessionId' => $this->sessionId,
            ]),
        );
    }

    /**
     * Enable an extension.
     */
    public function enable(ExtensionsEnableRequest|array $params): array
    {
        $paramsArray = ($params instanceof ExtensionsEnableRequest ? $params : ExtensionsEnableRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return $this->client->request('session.extensions.enable', $paramsArray);
    }

    /**
     * Disable an extension.
     */
    public function disable(ExtensionsDisableRequest|array $params): array
    {
        $paramsArray = ($params instanceof ExtensionsDisableRequest ? $params : ExtensionsDisableRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return $this->client->request('session.extensions.disable', $paramsArray);
    }

    /**
     * Replace the session-only list of disabled extensions without persisting user settings or launch approvals.
     *
     * Persisted global disables and enterprise managed policy continue to take precedence, and only the session
     * owner may call this method.
     *
     * @experimental This method is experimental and may change or be removed.
     */
    public function setDisabled(ExtensionsSetDisabledRequest|array $params): ExtensionList
    {
        $paramsArray = ($params instanceof ExtensionsSetDisabledRequest ? $params : ExtensionsSetDisabledRequest::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        return ExtensionList::fromArray(
            $this->client->request('session.extensions.setDisabled', $paramsArray),
        );
    }

    /**
     * Reload extensions.
     */
    public function reload(): array
    {
        return $this->client->request('session.extensions.reload', [
            'sessionId' => $this->sessionId,
        ]);
    }

    /**
     * Push attachments into the next user-message turn.
     *
     * @experimental This method is experimental and may change or be removed.
     */
    public function sendAttachmentsToMessage(SendAttachmentsToMessageParams|array $params): void
    {
        $paramsArray = ($params instanceof SendAttachmentsToMessageParams ? $params : SendAttachmentsToMessageParams::fromArray($params))->toArray();
        $paramsArray['sessionId'] = $this->sessionId;

        $this->client->request('session.extensions.sendAttachmentsToMessage', $paramsArray);
    }
}
