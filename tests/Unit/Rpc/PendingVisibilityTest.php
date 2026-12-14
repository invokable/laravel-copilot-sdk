<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\SessionVisibilityStatus;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingVisibility;
use Revolution\Copilot\Types\Rpc\VisibilityGetResult;
use Revolution\Copilot\Types\Rpc\VisibilitySetRequest;
use Revolution\Copilot\Types\Rpc\VisibilitySetResult;

describe('PendingVisibility', function () {
    it('calls session.visibility.get and returns result', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.visibility.get', ['sessionId' => 'session-abc'])
            ->andReturn([
                'synced' => true,
                'status' => 'repo',
                'shareUrl' => 'https://github.com/...',
            ]);

        $pending = new PendingVisibility($client, 'session-abc');
        $result = $pending->get();

        expect($result)->toBeInstanceOf(VisibilityGetResult::class)
            ->and($result->synced)->toBeTrue()
            ->and($result->status)->toBe(SessionVisibilityStatus::REPO)
            ->and($result->shareUrl)->toBe('https://github.com/...');
    });

    it('calls session.visibility.get with unsynced result', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.visibility.get', ['sessionId' => 'session-abc'])
            ->andReturn(['synced' => false]);

        $pending = new PendingVisibility($client, 'session-abc');
        $result = $pending->get();

        expect($result->synced)->toBeFalse()
            ->and($result->status)->toBeNull()
            ->and($result->shareUrl)->toBeNull();
    });

    it('calls session.visibility.set with typed params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.visibility.set',
                Mockery::on(fn ($p) => $p['sessionId'] === 'session-abc' && $p['status'] === 'unshared'),
            )
            ->andReturn(['synced' => true, 'status' => 'unshared']);

        $pending = new PendingVisibility($client, 'session-abc');
        $result = $pending->set(new VisibilitySetRequest(status: SessionVisibilityStatus::UNSHARED));

        expect($result)->toBeInstanceOf(VisibilitySetResult::class)
            ->and($result->status)->toBe(SessionVisibilityStatus::UNSHARED);
    });

    it('calls session.visibility.set with array params', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'session.visibility.set',
                Mockery::on(fn ($p) => $p['status'] === 'repo'),
            )
            ->andReturn(['synced' => true, 'status' => 'repo']);

        $pending = new PendingVisibility($client, 'session-abc');
        $result = $pending->set(['status' => 'repo']);

        expect($result->status)->toBe(SessionVisibilityStatus::REPO);
    });
});
