<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\SessionSuspendRequest;

describe('SessionSuspendRequest', function () {
    it('omits unspecified options', function () {
        expect((new SessionSuspendRequest)->toArray())->toBe([])
            ->and(SessionSuspendRequest::fromArray([])->toArray())->toBe([]);
    });

    it('round trips explicit permission preservation options', function (bool $preservePendingPermissions) {
        $data = ['preservePendingPermissions' => $preservePendingPermissions];

        expect(SessionSuspendRequest::fromArray($data)->toArray())->toBe($data)
            ->and((new SessionSuspendRequest($preservePendingPermissions))->toArray())->toBe($data);
    })->with([true, false]);
});
