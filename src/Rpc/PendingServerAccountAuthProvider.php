<?php

declare(strict_types=1);

namespace Revolution\Copilot\Rpc;

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Types\Rpc\AuthProviderDescriptor;

/** Experimental server authentication provider operations. */
class PendingServerAccountAuthProvider
{
    public function __construct(protected JsonRpcClient $client) {}

    /** @return array<AuthProviderDescriptor> */
    public function list(): array
    {
        return array_map(AuthProviderDescriptor::fromArray(...), $this->client->request('account.authProvider.list', []));
    }
}
