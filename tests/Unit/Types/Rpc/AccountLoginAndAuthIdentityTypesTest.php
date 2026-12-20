<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\AuthInfoType;
use Revolution\Copilot\Types\Rpc\AccountAllUsers;
use Revolution\Copilot\Types\Rpc\AccountGetCurrentAuthResult;
use Revolution\Copilot\Types\Rpc\AccountLoginRequest;
use Revolution\Copilot\Types\Rpc\AccountLoginResult;
use Revolution\Copilot\Types\Rpc\AccountLogoutRequest;
use Revolution\Copilot\Types\Rpc\AccountLogoutResult;
use Revolution\Copilot\Types\Rpc\AuthIdentity;

describe('AccountLoginRequest', function () {
    it('can be created with required fields', function () {
        $request = new AccountLoginRequest(
            host: 'https://github.com',
            login: 'octocat',
            token: 'gho_secret123',
        );

        expect($request->host)->toBe('https://github.com')
            ->and($request->login)->toBe('octocat')
            ->and($request->token)->toBe('gho_secret123');
    });

    it('can be created without login', function () {
        $request = new AccountLoginRequest(
            host: 'https://github.com',
            token: 'gho_secret123',
        );

        expect($request->login)->toBeNull()
            ->and($request->toArray())->not->toHaveKey('login');
    });

    it('roundtrips via array', function () {
        $data = ['host' => 'https://github.com', 'login' => 'octocat', 'token' => 'gho_token'];
        $request = AccountLoginRequest::fromArray($data);

        expect($request->toArray())->toBe($data);
    });

    it('roundtrips via array without login', function () {
        $data = ['host' => 'https://github.com', 'token' => 'gho_token'];
        $request = AccountLoginRequest::fromArray($data);

        expect($request->login)->toBeNull()
            ->and($request->toArray())->toBe($data);
    });
});

describe('AccountLoginResult', function () {
    it('can be created from array', function () {
        $result = AccountLoginResult::fromArray(['storedInVault' => true]);
        expect($result->storedInVault)->toBeTrue();
    });

    it('defaults storedInVault to false', function () {
        $result = AccountLoginResult::fromArray([]);
        expect($result->storedInVault)->toBeFalse();
    });

    it('roundtrips via array', function () {
        $result = new AccountLoginResult(storedInVault: true);
        expect($result->toArray())->toBe(['storedInVault' => true]);
    });
});

describe('AccountLogoutRequest', function () {
    it('can be created from array', function () {
        $request = AccountLogoutRequest::fromArray([
            'authInfo' => [
                'host' => 'https://github.com',
                'type' => 'token',
                'login' => 'octocat',
            ],
        ]);

        expect($request->authInfo)->toBeInstanceOf(AuthIdentity::class)
            ->and($request->authInfo->host)->toBe('https://github.com')
            ->and($request->toArray())->toBe([
                'authInfo' => ['type' => 'token', 'host' => 'https://github.com', 'login' => 'octocat'],
            ]);
    });

    it('roundtrips via array', function () {
        $authInfo = new AuthIdentity(host: 'https://github.com', type: AuthInfoType::TOKEN, login: 'octocat');
        $request = new AccountLogoutRequest(authInfo: $authInfo);
        $array = $request->toArray();

        expect($array)->toBe([
            'authInfo' => ['type' => 'token', 'host' => 'https://github.com', 'login' => 'octocat'],
        ]);
    });
});

describe('AccountLogoutResult', function () {
    it('can be created from array', function () {
        $result = AccountLogoutResult::fromArray(['hasMoreUsers' => true]);
        expect($result->hasMoreUsers)->toBeTrue();
    });

    it('defaults hasMoreUsers to false', function () {
        $result = AccountLogoutResult::fromArray([]);
        expect($result->hasMoreUsers)->toBeFalse();
    });

    it('roundtrips via array', function () {
        $result = new AccountLogoutResult(hasMoreUsers: false);
        expect($result->toArray())->toBe(['hasMoreUsers' => false]);
    });
});

describe('AccountGetCurrentAuthResult', function () {
    it('can be created with all fields', function () {
        $data = [
            'authErrors' => ['error1', 'error2'],
            'authInfo' => ['type' => 'token', 'host' => 'https://github.com', 'login' => 'octocat', 'envVar' => 'GH_TOKEN', 'registrationId' => 'registration', 'copilotUser' => ['active' => true]],
        ];
        $result = AccountGetCurrentAuthResult::fromArray($data);

        expect($result->authErrors)->toBe(['error1', 'error2'])
            ->and($result->authInfo)->toBeInstanceOf(AuthIdentity::class)
            ->and($result->toArray())->toBe($data);
    });

    it('defaults to nulls', function () {
        $result = new AccountGetCurrentAuthResult;
        expect($result->authErrors)->toBeNull()
            ->and($result->authInfo)->toBeNull();
    });

    it('omits nulls in toArray', function () {
        $result = new AccountGetCurrentAuthResult;
        expect($result->toArray())->toBe([]);
    });

    it('roundtrips auth errors', function () {
        $result = AccountGetCurrentAuthResult::fromArray(['authErrors' => ['err']]);
        expect($result->toArray()['authErrors'])->toBe(['err']);
    });

    it('handles a null auth identity', function () {
        $result = AccountGetCurrentAuthResult::fromArray(['authInfo' => null]);

        expect($result->authInfo)->toBeNull()
            ->and($result->toArray())->toBe([]);
    });
});

describe('AccountAllUsers', function () {
    it('can be created from array', function () {
        $data = [
            'authInfo' => ['type' => 'token', 'host' => 'https://github.com', 'login' => 'octocat'],
            'token' => 'gho_token',
        ];
        $user = AccountAllUsers::fromArray($data);

        expect($user->authInfo)->toBeInstanceOf(AuthIdentity::class)
            ->and($user->token)->toBe('gho_token')
            ->and($user->toArray())->toBe($data);
    });

    it('token is optional', function () {
        $user = AccountAllUsers::fromArray([
            'authInfo' => ['host' => 'https://github.com', 'type' => 'token'],
        ]);

        expect($user->token)->toBeNull();
        expect($user->toArray())->not->toHaveKey('token');
    });
});

describe('account auth identities', function () {
    it('does not retain credential fields from array input', function (string $class) {
        $data = [
            'authInfo' => [
                'type' => 'token',
                'host' => 'https://github.com',
                'token' => 'example-token',
                'hmac' => 'example-hmac',
                'apiKey' => 'example-key',
            ],
        ];

        expect($class::fromArray($data)->toArray())->toBe([
            'authInfo' => ['type' => 'token', 'host' => 'https://github.com'],
        ]);
    })->with([AccountAllUsers::class, AccountGetCurrentAuthResult::class, AccountLogoutRequest::class]);
});
