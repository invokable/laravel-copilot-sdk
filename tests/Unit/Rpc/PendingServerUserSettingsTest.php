<?php

declare(strict_types=1);

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingServerUserSettings;
use Revolution\Copilot\Types\Rpc\UserSettingsGetResult;
use Revolution\Copilot\Types\Rpc\UserSettingsSetRequest;

describe('PendingServerUserSettings', function () {
    it('calls user.settings.get and returns result', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('user.settings.get', [])
            ->andReturn([
                'settings' => [
                    'editor.wordWrap' => [
                        'value' => ['on'],
                        'default' => ['off'],
                        'isDefault' => false,
                    ],
                ],
            ]);

        $pending = new PendingServerUserSettings($client);
        $result = $pending->get();

        expect($result)->toBeInstanceOf(UserSettingsGetResult::class)
            ->and($result->settings)->toHaveKey('editor.wordWrap')
            ->and($result->settings['editor.wordWrap']->isDefault)->toBeFalse();
    });

    it('calls user.settings.set with typed params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'user.settings.set',
                Mockery::on(fn ($p) => isset($p['settings'])),
            )
            ->andReturn(null);

        $pending = new PendingServerUserSettings($client);
        $pending->set(new UserSettingsSetRequest(settings: ['editor.wordWrap' => 'on']));
    });

    it('calls user.settings.set with array params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'user.settings.set',
                Mockery::on(fn ($p) => $p['settings']['theme'] === 'dark'),
            )
            ->andReturn(null);

        $pending = new PendingServerUserSettings($client);
        $pending->set(['settings' => ['theme' => 'dark']]);
    });
});
