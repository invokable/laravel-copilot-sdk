<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\Account;
use Revolution\Copilot\Types\Rpc\AccountSetActiveRequest;
use Revolution\Copilot\Types\Rpc\AuthValidationError;
use Revolution\Copilot\Types\Rpc\Quota;
use Revolution\Copilot\Types\Rpc\SessionAccountGetQuotaRequest;

class PendingSessionAccount
{
    public function __construct(protected JsonRpcClient $client, protected string $sessionId) {}

    public function getActive(): ?Account
    {
        $result = $this->client->request('session.account.getActive', ['sessionId' => $this->sessionId]);

        return $result === null ? null : Account::fromArray($result);
    }

    /**
     * Read quota for the session's current account.
     *
     * @experimental
     */
    public function getQuota(SessionAccountGetQuotaRequest|array|null $params = null): Quota
    {
        $params = $params === null ? [] : (
            $params instanceof SessionAccountGetQuotaRequest ? $params : SessionAccountGetQuotaRequest::fromArray($params)
        )->toArray();

        return Quota::fromArray($this->client->request('session.account.getQuota', [...$params, 'sessionId' => $this->sessionId]));
    }

    /** @return array<AuthValidationError> */
    public function lastErrors(): array
    {
        return array_map(AuthValidationError::fromArray(...), $this->client->request('session.account.lastErrors', ['sessionId' => $this->sessionId]));
    }

    public function setActive(AccountSetActiveRequest|array $request): void
    {
        $params = $request instanceof AccountSetActiveRequest ? $request->toArray() : $request;
        $this->client->request('session.account.setActive', [...$params, 'sessionId' => $this->sessionId]);
    }

    public function logout(): void
    {
        $this->client->request('session.account.logout', ['sessionId' => $this->sessionId]);
    }
}
