<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\AccountAuthenticateAdvanceRequest;
use Revolution\Copilot\Types\Rpc\AccountAuthenticateBeginRequest;
use Revolution\Copilot\Types\Rpc\AccountAuthenticateFlow;
use Revolution\Copilot\Types\Rpc\AccountAuthenticateStep;

class PendingServerAccountAuthenticate
{
    public function __construct(protected JsonRpcClient $client) {}

    public function begin(AccountAuthenticateBeginRequest|array $request): AccountAuthenticateFlow
    {
        $params = $request instanceof AccountAuthenticateBeginRequest ? $request->toArray() : $request;

        return AccountAuthenticateFlow::fromArray($this->client->request('account.authenticate.begin', $params));
    }

    public function advance(AccountAuthenticateAdvanceRequest|array $request): AccountAuthenticateStep
    {
        $params = $request instanceof AccountAuthenticateAdvanceRequest ? $request->toArray() : $request;

        return AccountAuthenticateStep::fromArray($this->client->request('account.authenticate.advance', $params));
    }

    public function cancel(AccountAuthenticateFlow|array $request): void
    {
        $params = $request instanceof AccountAuthenticateFlow ? $request->toArray() : $request;
        $this->client->request('account.authenticate.cancel', $params);
    }
}
