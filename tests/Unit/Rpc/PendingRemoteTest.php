<?php

declare(strict_types=1);

use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingRemote;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Types\Rpc\RemoteEnableResult;
use Revolution\Copilot\Types\Rpc\RemoteGetFrontendUrlRequest;
use Revolution\Copilot\Types\Rpc\RemoteGetFrontendUrlResult;
use Revolution\Copilot\Types\Rpc\RemoteNotifySteerableChangedRequest;

describe('PendingRemote', function () {
    it('calls session.remote.enable and returns RemoteEnableResult', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.remote.enable',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-remote-1'),
            )
            ->andReturn(['remoteSteerable' => true, 'url' => 'https://github.com/mission-control/session/123']);

        $pending = new PendingRemote($client, 'session-remote-1');
        $result = $pending->enable();

        expect($result)->toBeInstanceOf(RemoteEnableResult::class)
            ->and($result->remoteSteerable)->toBeTrue()
            ->and($result->url)->toBe('https://github.com/mission-control/session/123');
    });

    it('enable returns RemoteEnableResult with no url when not provided', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.remote.enable', Mockery::type('array'))
            ->andReturn(['remoteSteerable' => false]);

        $pending = new PendingRemote($client, 'session-remote-2');
        $result = $pending->enable();

        expect($result)->toBeInstanceOf(RemoteEnableResult::class)
            ->and($result->remoteSteerable)->toBeFalse()
            ->and($result->url)->toBeNull();
    });

    it('calls session.remote.disable and returns void', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.remote.disable',
                Mockery::on(fn ($params) => $params['sessionId'] === 'session-remote-3'),
            )
            ->andReturn([]);

        $pending = new PendingRemote($client, 'session-remote-3');
        $result = $pending->disable();

        expect($result)->toBeNull();
    });

    it('reports remote-steerability changes for its session', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.remote.notifySteerableChanged', [
                'remoteSteerable' => false,
                'sessionId' => 'session-remote-4',
            ])
            ->andReturn([]);

        $pending = new PendingRemote($client, 'session-remote-4');
        $result = $pending->notifySteerableChanged(
            new RemoteNotifySteerableChangedRequest(remoteSteerable: false),
        );

        expect($result)->toBeNull();
    });

    it('gets the frontend URL with optional parameters scoped to its session', function ($params, $wireParams, $frontendUrl) {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.remote.getFrontendUrl', $wireParams)
            ->andReturn(['frontendUrl' => $frontendUrl]);

        $remote = (new SessionRpc($client, 'session-remote-5'))->remote();
        $result = $params === null ? $remote->getFrontendUrl() : $remote->getFrontendUrl($params);

        expect($result)->toBeInstanceOf(RemoteGetFrontendUrlResult::class)
            ->and($result->frontendUrl)->toBe($frontendUrl);
    })->with([
        'no parameters and no attachment' => [null, ['sessionId' => 'session-remote-5'], null],
        'typed request' => [new RemoteGetFrontendUrlRequest(attachId: 0), ['attachId' => 0, 'sessionId' => 'session-remote-5'], 'https://example.com/task/1'],
        'array cannot override session' => [['attachId' => 42, 'sessionId' => 'other'], ['attachId' => 42, 'sessionId' => 'session-remote-5'], 'https://example.com/task/2'],
    ]);

    it('propagates frontend URL RPC errors', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $exception = new JsonRpcException(-32000, 'Remote lookup failed');
        $client->shouldReceive('request')
            ->once()
            ->with('session.remote.getFrontendUrl', ['sessionId' => 'session-remote-5'])
            ->andThrow($exception);

        try {
            (new PendingRemote($client, 'session-remote-5'))->getFrontendUrl();
            test()->fail('Expected the original JSON-RPC exception.');
        } catch (JsonRpcException $caught) {
            expect($caught)->toBe($exception);
        }
    });
});
