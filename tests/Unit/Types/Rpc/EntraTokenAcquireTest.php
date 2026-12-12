<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\EntraTokenAcquireRequest;
use Revolution\Copilot\Types\Rpc\EntraTokenAcquireResult;

describe('Entra acquisition types', function () {
    it('round-trips both request variants', function (array $data) {
        expect(EntraTokenAcquireRequest::fromArray($data)->toArray())->toBe($data);
    })->with([
        [['kind' => 'identity', 'clientId' => 'app', 'reason' => 'signIn']],
        [['kind' => 'token', 'clientId' => 'app', 'reason' => 'renewal', 'accountId' => 'account', 'scopes' => [], 'skipCachedAccessToken' => false]],
    ]);

    it('round-trips all result variants', function (array $data) {
        expect(EntraTokenAcquireResult::fromArray($data)->toArray())->toBe($data);
    })->with([
        [['kind' => 'identity', 'accountId' => 'account', 'tenantId' => 'tenant']],
        [['kind' => 'token', 'accountId' => 'account', 'accessToken' => 'example']],
        [['kind' => 'unavailable']],
        [['kind' => 'cancelled']],
    ]);
});
