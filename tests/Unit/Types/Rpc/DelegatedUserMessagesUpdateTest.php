<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\DelegatedUserMessagesUpdate;
use Revolution\Copilot\Types\Rpc\PermissionsConfigureParams;

describe('delegated user messages', function () {
    it('round trips updates including an empty message list', function (array $messages) {
        $update = ['revision' => 1, 'messages' => $messages];

        expect(DelegatedUserMessagesUpdate::fromArray($update)->toArray())->toBe($update)
            ->and(PermissionsConfigureParams::fromArray(['delegatedUserMessages' => $update])->toArray())
            ->toBe(['delegatedUserMessages' => $update])
            ->and((new PermissionsConfigureParams(delegatedUserMessages: $update))->toArray())
            ->toBe(['delegatedUserMessages' => $update])
            ->and(PermissionsConfigureParams::fromArray([
                'delegatedUserMessages' => new DelegatedUserMessagesUpdate(1, $messages),
            ])->toArray())->toBe(['delegatedUserMessages' => $update]);
    })->with([[['First message', 'Second message']], [[]]]);

    it('preserves explicit shell approval values and omits nulls', function (bool $enabled) {
        $data = ['approveReadOnlyShellPermissionRequests' => $enabled];

        expect(PermissionsConfigureParams::fromArray($data)->toArray())->toBe($data)
            ->and((new PermissionsConfigureParams)->toArray())->toBe([]);
    })->with([true, false]);
});
