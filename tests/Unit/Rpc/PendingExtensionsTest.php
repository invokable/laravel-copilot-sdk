<?php

declare(strict_types=1);

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingExtensions;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Types\Rpc\ExtensionList;
use Revolution\Copilot\Types\Rpc\ExtensionManagedPolicy;
use Revolution\Copilot\Types\Rpc\ExtensionsDisableRequest;
use Revolution\Copilot\Types\Rpc\ExtensionsEnableRequest;
use Revolution\Copilot\Types\Rpc\ExtensionsSetDisabledRequest;
use Revolution\Copilot\Types\Rpc\SendAttachmentsToMessageParams;

describe('PendingExtensions', function () {
    it('gets the session extension policy and returns a typed result', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.extensions.getPolicy', ['sessionId' => 'session-abc'])
            ->andReturn([
                'standalone' => 'plugin_only',
                'enforcementVersion' => 1,
                'eligiblePluginEntries' => [
                    ['id' => 'plugin:helper', 'modulePath' => '/workspace/plugin/helper.js'],
                ],
            ]);

        $result = (new SessionRpc($client, 'session-abc'))
            ->extensions()
            ->getPolicy();

        expect($result)->toBeInstanceOf(ExtensionManagedPolicy::class)
            ->and($result->standalone)->toBe('plugin_only')
            ->and($result->eligiblePluginEntries[0]['modulePath'])->toBe('/workspace/plugin/helper.js');
    });

    it('calls session.extensions.list and returns result', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.extensions.list', ['sessionId' => 'session-abc'])
            ->andReturn([
                'extensions' => [
                    [
                        'id' => 'project:my-ext',
                        'name' => 'my-ext',
                        'source' => 'project',
                        'status' => 'running',
                        'pid' => 12345,
                    ],
                ],
            ]);

        $pending = new PendingExtensions($client, 'session-abc');
        $result = $pending->list();

        expect($result)->toBeInstanceOf(ExtensionList::class)
            ->and($result->extensions)->toHaveCount(1)
            ->and($result->extensions[0]->id)->toBe('project:my-ext');
    });

    it('calls session.extensions.list with empty result', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.extensions.list', ['sessionId' => 'session-abc'])
            ->andReturn([]);

        $pending = new PendingExtensions($client, 'session-abc');
        $result = $pending->list();

        expect($result)->toBeInstanceOf(ExtensionList::class)
            ->and($result->extensions)->toBe([]);
    });

    it('reconciles effective extensions and returns the settled list', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.extensions.reconcile', ['sessionId' => 'session-abc'])
            ->andReturn([
                'extensions' => [
                    ['id' => 'project:managed-ext', 'name' => 'managed-ext', 'source' => 'project', 'status' => 'running'],
                ],
            ]);

        $pending = new PendingExtensions($client, 'session-abc');
        $result = $pending->reconcile();

        expect($result)->toBeInstanceOf(ExtensionList::class)
            ->and($result->extensions[0]->id)->toBe('project:managed-ext');
    });

    it('calls session.extensions.enable with typed params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.extensions.enable',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-abc'
                    && $params['id'] === 'project:my-ext'),
            )
            ->andReturn([]);

        $pending = new PendingExtensions($client, 'session-abc');
        $result = $pending->enable(new ExtensionsEnableRequest(id: 'project:my-ext'));

        expect($result)->toBe([]);
    });

    it('calls session.extensions.enable with array params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.extensions.enable',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-abc'
                    && $params['id'] === 'user:auth-helper'),
            )
            ->andReturn([]);

        $pending = new PendingExtensions($client, 'session-abc');
        $result = $pending->enable(['id' => 'user:auth-helper']);

        expect($result)->toBe([]);
    });

    it('calls session.extensions.disable with typed params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.extensions.disable',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-abc'
                    && $params['id'] === 'project:my-ext'),
            )
            ->andReturn([]);

        $pending = new PendingExtensions($client, 'session-abc');
        $result = $pending->disable(new ExtensionsDisableRequest(id: 'project:my-ext'));

        expect($result)->toBe([]);
    });

    it('calls session.extensions.disable with array params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.extensions.disable',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-abc'
                    && $params['id'] === 'user:auth-helper'),
            )
            ->andReturn([]);

        $pending = new PendingExtensions($client, 'session-abc');
        $result = $pending->disable(['id' => 'user:auth-helper']);

        expect($result)->toBe([]);
    });

    it('sets the session disabled extensions with typed params and returns a typed result', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.extensions.setDisabled', [
                'ids' => ['user:my-ext', 'project:another-ext'],
                'sessionId' => 'session-abc',
            ])
            ->andReturn([
                'extensions' => [
                    ['id' => 'user:my-ext', 'name' => 'my-ext', 'source' => 'user', 'status' => 'disabled'],
                ],
            ]);

        $result = (new PendingExtensions($client, 'session-abc'))
            ->setDisabled(new ExtensionsSetDisabledRequest(ids: ['user:my-ext', 'project:another-ext']));

        expect($result)->toBeInstanceOf(ExtensionList::class)
            ->and($result->extensions[0]->id)->toBe('user:my-ext');
    });

    it('sets the session disabled extensions with array params and replaces the session ID', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.extensions.setDisabled', [
                'ids' => [],
                'sessionId' => 'session-abc',
            ])
            ->andReturn(['extensions' => []]);

        $result = (new PendingExtensions($client, 'session-abc'))
            ->setDisabled(['ids' => [], 'sessionId' => 'untrusted-session']);

        expect($result)->toBeInstanceOf(ExtensionList::class)
            ->and($result->extensions)->toBe([]);
    });

    it('calls session.extensions.reload', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.extensions.reload', ['sessionId' => 'session-abc'])
            ->andReturn([]);

        $pending = new PendingExtensions($client, 'session-abc');
        $result = $pending->reload();

        expect($result)->toBe([]);
    });

    it('calls session.extensions.sendAttachmentsToMessage with typed params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.extensions.sendAttachmentsToMessage',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-abc'
                    && isset($params['attachments'])),
            )
            ->andReturn(null);

        $pending = new PendingExtensions($client, 'session-abc');
        $pending->sendAttachmentsToMessage(new SendAttachmentsToMessageParams(
            attachments: [['type' => 'file', 'path' => '/tmp/test.php', 'displayName' => 'test.php']],
        ));
    });

    it('calls session.extensions.sendAttachmentsToMessage with array params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.extensions.sendAttachmentsToMessage',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-abc'),
            )
            ->andReturn(null);

        $pending = new PendingExtensions($client, 'session-abc');
        $pending->sendAttachmentsToMessage(['attachments' => []]);
    });
});
