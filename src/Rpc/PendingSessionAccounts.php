<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\Enums\LoginProviderKind;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\Account;
use Revolution\Copilot\Types\Rpc\AccountsSetActiveRequest;
use Revolution\Copilot\Types\Rpc\AccountsSetCredentialsRequest;
use Revolution\Copilot\Types\Rpc\AuthLoginAdvanceRequest;
use Revolution\Copilot\Types\Rpc\AuthLoginBeginRequest;
use Revolution\Copilot\Types\Rpc\AuthLoginBegun;
use Revolution\Copilot\Types\Rpc\AuthLoginCancelRequest;
use Revolution\Copilot\Types\Rpc\AuthLoginStep;
use Revolution\Copilot\Types\Rpc\AuthValidationError;

/** Experimental session-scoped account and interactive login operations. */
class PendingSessionAccounts
{
    public function __construct(protected JsonRpcClient $client, protected string $sessionId) {}

    public function getActive(): ?Account
    {
        $result = $this->client->request('session.accounts.getActive', ['sessionId' => $this->sessionId]);

        return $result === null ? null : Account::fromArray($result);
    }

    /** @return array<AuthValidationError> */
    public function lastErrors(): array
    {
        return array_map(AuthValidationError::fromArray(...), $this->client->request('session.accounts.lastErrors', ['sessionId' => $this->sessionId]));
    }

    public function setActive(AccountsSetActiveRequest|array $request): void
    {
        $params = $request instanceof AccountsSetActiveRequest ? $request->toArray() : $request;
        $this->client->request('session.accounts.setActive', [...$params, 'sessionId' => $this->sessionId]);
    }

    public function logout(): bool
    {
        return $this->client->request('session.accounts.logout', ['sessionId' => $this->sessionId]);
    }

    public function setCredentials(AccountsSetCredentialsRequest|array $request): void
    {
        $params = $request instanceof AccountsSetCredentialsRequest ? $request->toArray() : $request;
        $this->client->request('session.accounts.setCredentials', [...$params, 'sessionId' => $this->sessionId]);
    }

    public function begin(AuthLoginBeginRequest|LoginProviderKind|string $request): AuthLoginBegun
    {
        $request = $request instanceof AuthLoginBeginRequest ? $request : new AuthLoginBeginRequest($request);

        return AuthLoginBegun::fromArray($this->client->request('session.accounts.login.begin', ['sessionId' => $this->sessionId, ...$request->toArray()]));
    }

    public function advance(AuthLoginAdvanceRequest|array $request): AuthLoginStep
    {
        $request = $request instanceof AuthLoginAdvanceRequest ? $request : new AuthLoginAdvanceRequest($request['flowId'] ?? '', $request['input'] ?? null);

        return AuthLoginStep::fromArray($this->client->request('session.accounts.login.advance', ['sessionId' => $this->sessionId, ...$request->toArray()]));
    }

    public function cancel(AuthLoginCancelRequest|string $request): void
    {
        $request = $request instanceof AuthLoginCancelRequest ? $request : new AuthLoginCancelRequest($request);
        $this->client->request('session.accounts.login.cancel', ['sessionId' => $this->sessionId, ...$request->toArray()]);
    }
}
