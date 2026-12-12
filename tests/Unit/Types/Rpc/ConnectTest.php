<?php

declare(strict_types=1);

use Revolution\Copilot\Types\EntraAuthConfig;
use Revolution\Copilot\Types\Rpc\ConnectRequest;
use Revolution\Copilot\Types\Rpc\ConnectResult;

describe('ConnectRequest', function () {
    it('can be created from array with token', function () {
        $request = ConnectRequest::fromArray(['token' => 'my-secret-token']);

        expect($request->token)->toBe('my-secret-token');
    });

    it('can be created from empty array', function () {
        $request = ConnectRequest::fromArray([]);

        expect($request->token)->toBeNull();
    });

    it('filters null values in toArray', function () {
        $request = new ConnectRequest;

        expect($request->toArray())->not->toHaveKey('token');
    });

    it('includes token in toArray when set', function () {
        $request = new ConnectRequest(token: 'abc');

        expect($request->toArray())->toHaveKey('token', 'abc');
    });

    it('round-trips the host Entra registration', function () {
        $request = ConnectRequest::fromArray([
            'entra' => ['clientId' => 'host-application-id'],
        ]);

        expect($request->entra)->toEqual(new EntraAuthConfig(clientId: 'host-application-id'))
            ->and($request->toArray())->toBe([
                'entra' => ['clientId' => 'host-application-id'],
            ]);
    });

    it('round-trips and omits optional GitHub OAuth client credentials', function () {
        $credentials = ['githubClientId' => 'app-id', 'githubClientSecret' => 'example-secret'];
        $request = ConnectRequest::fromArray($credentials);

        expect($request->githubClientId)->toBe('app-id')
            ->and($request->githubClientSecret)->toBe('example-secret')
            ->and($request->toArray())->toBe($credentials)
            ->and((new ConnectRequest)->toArray())->not->toHaveKeys(['githubClientId', 'githubClientSecret'])
            ->and((new ConnectRequest(githubClientId: 'app-id'))->toArray())->toBe(['githubClientId' => 'app-id']);
    });
});

describe('ConnectResult', function () {
    it('round-trips optional provider negotiation flags', function () {
        foreach ([true, false] as $flag) {
            expect(ConnectRequest::fromArray(['entraTokenProvider' => $flag])->toArray())
                ->toBe(['entraTokenProvider' => $flag])
                ->and(ConnectResult::fromArray(['entraTokenProvider' => $flag])->toArray()['entraTokenProvider'])->toBe($flag);
        }

        expect((new ConnectRequest)->toArray())->not->toHaveKey('entraTokenProvider')
            ->and(ConnectResult::fromArray([])->toArray())->not->toHaveKey('entraTokenProvider');
    });
    it('can be created from array', function () {
        $result = ConnectResult::fromArray([
            'ok' => true,
            'protocolVersion' => 3,
            'version' => '1.0.0-beta.1',
        ]);

        expect($result->ok)->toBeTrue()
            ->and($result->protocolVersion)->toBe(3)
            ->and($result->version)->toBe('1.0.0-beta.1');
    });

    it('can be created from empty array with defaults', function () {
        $result = ConnectResult::fromArray([]);

        expect($result->ok)->toBeFalse()
            ->and($result->protocolVersion)->toBe(0)
            ->and($result->version)->toBe('');
    });

    it('converts to array', function () {
        $result = new ConnectResult(ok: true, protocolVersion: 3, version: '1.0.0');

        expect($result->toArray())->toBe([
            'ok' => true,
            'protocolVersion' => 3,
            'version' => '1.0.0',
        ]);
    });
});
