<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\QuotaCachePolicy;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingServerAccount;
use Revolution\Copilot\Rpc\ServerRpc;
use Revolution\Copilot\Types\Rpc\Account;
use Revolution\Copilot\Types\Rpc\AccountGetHostUrlRequest;
use Revolution\Copilot\Types\Rpc\AccountGetHostUrlResult;
use Revolution\Copilot\Types\Rpc\AccountGetQuotaRequest;
use Revolution\Copilot\Types\Rpc\AccountGetQuotaResult;
use Revolution\Copilot\Types\Rpc\AccountLoginRequest;
use Revolution\Copilot\Types\Rpc\AccountLogoutRequest;
use Revolution\Copilot\Types\Rpc\AccountSubscribeCopilotFreeRequest;
use Revolution\Copilot\Types\Rpc\AccountSubscribeCopilotFreeResult;
use Revolution\Copilot\Types\Rpc\AuthIdentity;
use Revolution\Copilot\Types\Rpc\AuthProviderDescriptor;
use Revolution\Copilot\Types\Rpc\QuotaSnapshot;

describe('PendingServerAccount', function () {
    it('reads selected account quotas with cache policy and provider details', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('account.getQuota', ['accountId' => 'saved', 'cachePolicy' => 'cacheOnly'])
            ->andReturn([
                'meters' => [['id' => 'monthly', 'percentRemaining' => null, 'unlimited' => true]],
                'details' => ['provider' => 'copilot', 'snapshots' => []],
                'quotaSnapshots' => [],
            ]);
        $client->shouldReceive('request')->once()
            ->with('account.getQuota', ['accountId' => 'saved', 'cachePolicy' => 'future'])
            ->andReturn([
                'meters' => [],
                'details' => ['provider' => 'm365', 'providerId' => 'tenant', 'snapshot' => ['hasQuota' => null]],
                'quotaSnapshots' => [],
            ]);
        $account = (new ServerRpc($client))->account();
        $copilot = $account->getQuota(new AccountGetQuotaRequest(accountId: 'saved', cachePolicy: QuotaCachePolicy::CACHE_ONLY));
        $m365 = $account->getQuota(['accountId' => 'saved', 'cachePolicy' => 'future']);

        expect($copilot->meters[0]->percentRemaining)->toBeNull()
            ->and($copilot->details->provider)->toBe('copilot')
            ->and($copilot->toArray()['details']['snapshots'])->toBe([])
            ->and($m365->meters)->toBe([])
            ->and($m365->details->snapshot->toArray())->toBe(['hasQuota' => null]);
    });

    it('lists saved accounts and authentication providers through server RPC', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->twice()->with('account.list', [])
            ->andReturn([['accountId' => 'id', 'host' => 'github.com', 'login' => 'octocat', 'kind' => 'gitHub', 'supportsInference' => false]], []);
        $client->shouldReceive('request')->twice()->with('account.authProvider.list', [])
            ->andReturn([['kind' => 'entra', 'label' => 'Entra', 'available' => false]], []);

        $account = (new ServerRpc($client))->account();
        $accounts = $account->list();
        $providers = $account->authProvider()->list();

        expect($accounts[0])->toBeInstanceOf(Account::class)
            ->and($accounts[0]->accountId)->toBe('id')
            ->and($accounts[0]->supportsInference)->toBeFalse()
            ->and($providers[0])->toBeInstanceOf(AuthProviderDescriptor::class)
            ->and($providers[0]->available)->toBeFalse()
            ->and($account->list())->toBe([])
            ->and($account->authProvider()->list())->toBe([]);
    });

    it('calls account.getQuota and returns result with snapshots', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('account.getQuota', [])
            ->andReturn([
                'quotaSnapshots' => [
                    'chat' => [
                        'entitlementRequests' => 1000,
                        'usedRequests' => 250,
                        'remainingPercentage' => 75.0,
                        'overage' => 0,
                        'overageAllowedWithExhaustedQuota' => false,
                        'resetDate' => '2026-05-01',
                    ],
                ],
            ]);

        $pending = new PendingServerAccount($client);
        $result = $pending->getQuota();

        expect($result)->toBeInstanceOf(AccountGetQuotaResult::class)
            ->and($result->quotaSnapshots)->toHaveKey('chat')
            ->and($result->quotaSnapshots['chat'])->toBeInstanceOf(QuotaSnapshot::class)
            ->and($result->quotaSnapshots['chat']->entitlementRequests)->toBe(1000)
            ->and($result->quotaSnapshots['chat']->usedRequests)->toBe(250)
            ->and($result->quotaSnapshots['chat']->remainingPercentage)->toBe(75.0);
    });

    it('calls account.getQuota and returns empty snapshots', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('account.getQuota', [])
            ->andReturn(['quotaSnapshots' => []]);

        $pending = new PendingServerAccount($client);
        $result = $pending->getQuota();

        expect($result)->toBeInstanceOf(AccountGetQuotaResult::class)
            ->and($result->quotaSnapshots)->toBeEmpty();
    });

    it('calls account.getQuota with gitHubToken param', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('account.getQuota', ['gitHubToken' => 'ghs_abc'])
            ->andReturn(['quotaSnapshots' => []]);

        $pending = new PendingServerAccount($client);
        $result = $pending->getQuota(new AccountGetQuotaRequest(gitHubToken: 'ghs_abc'));

        expect($result)->toBeInstanceOf(AccountGetQuotaResult::class);
    });

    it('calls account.getQuota with array param containing gitHubToken', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('account.getQuota', ['gitHubToken' => 'ghs_xyz'])
            ->andReturn(['quotaSnapshots' => []]);

        $pending = new PendingServerAccount($client);
        $result = $pending->getQuota(['gitHubToken' => 'ghs_xyz']);

        expect($result)->toBeInstanceOf(AccountGetQuotaResult::class);
    });

    it('calls account.getHostUrl and returns the resolved URL', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('account.getHostUrl', [
                'copilotGhHost' => 'github.example.com',
                'ghHost' => 'github.com',
            ])
            ->andReturn(['url' => 'https://github.example.com']);

        $pending = new PendingServerAccount($client);
        $result = $pending->getHostUrl(new AccountGetHostUrlRequest(
            copilotGhHost: 'github.example.com',
            ghHost: 'github.com',
        ));

        expect($result)->toBeInstanceOf(AccountGetHostUrlResult::class)
            ->and($result->url)->toBe('https://github.example.com');
    });

    it('calls account.getHostUrl without params and with an array', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('account.getHostUrl', [])
            ->andReturn(['url' => 'https://github.com']);
        $client->shouldReceive('request')
            ->once()
            ->with('account.getHostUrl', ['ghHost' => 'github.example.com'])
            ->andReturn(['url' => 'https://github.example.com']);

        $pending = new PendingServerAccount($client);

        expect($pending->getHostUrl()->url)->toBe('https://github.com')
            ->and($pending->getHostUrl(['ghHost' => 'github.example.com'])->url)->toBe('https://github.example.com');
    });

    it('calls account.subscribeCopilotFree and returns the enrollment outcome', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('account.subscribeCopilotFree', [
                'identity' => [
                    'type' => 'token',
                    'host' => 'https://github.com',
                    'login' => 'octocat',
                ],
            ])
            ->andReturn([
                'kind' => 'subscribed',
                'status' => 'already_subscribed',
                'message' => 'Already enrolled',
            ]);

        $pending = new PendingServerAccount($client);
        $result = $pending->subscribeCopilotFree([
            'identity' => [
                'type' => 'token',
                'host' => 'https://github.com',
                'login' => 'octocat',
            ],
        ]);

        expect($result)->toBeInstanceOf(AccountSubscribeCopilotFreeResult::class)
            ->and($result->kind)->toBe('subscribed')
            ->and($result->status)->toBe('already_subscribed')
            ->and($result->message)->toBe('Already enrolled');
    });

    it('serializes an identity DTO when subscribing to Copilot Free', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('account.subscribeCopilotFree', [
                'identity' => [
                    'type' => 'token',
                    'host' => 'https://github.com',
                    'login' => 'octocat',
                ],
            ])
            ->andReturn(['kind' => 'subscribed', 'status' => 'subscribed']);

        $result = (new PendingServerAccount($client))->subscribeCopilotFree(new AccountSubscribeCopilotFreeRequest(
            new AuthIdentity(type: 'token', host: 'https://github.com', login: 'octocat'),
        ));

        expect($result->kind)->toBe('subscribed')
            ->and($result->status)->toBe('subscribed');
    });

    it('returns typed current authentication and all authenticated users', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('account.getCurrentAuth', [])
            ->andReturn([
                'authErrors' => ['Previous token expired'],
                'authInfo' => ['type' => 'token', 'host' => 'https://github.com', 'login' => 'octocat'],
            ]);
        $client->shouldReceive('request')
            ->twice()
            ->with('account.getAllUsers', [])
            ->andReturn([
                ['authInfo' => ['type' => 'token', 'host' => 'https://github.com', 'login' => 'octocat'], 'token' => 'gho_example'],
            ], []);

        $pending = new PendingServerAccount($client);
        $auth = $pending->getCurrentAuth();
        $users = $pending->getAllUsers();

        expect($auth->authErrors)->toBe(['Previous token expired'])
            ->and($auth->authInfo)->toBeInstanceOf(AuthIdentity::class)
            ->and($auth->authInfo->login)->toBe('octocat')
            ->and($users[0]->authInfo)->toBeInstanceOf(AuthIdentity::class)
            ->and($users[0]->token)->toBe('gho_example')
            ->and($pending->getAllUsers())->toBe([]);
    });

    it('stores credentials and logs out using request DTOs or arrays', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('account.login', ['host' => 'https://github.com', 'login' => 'octocat', 'token' => 'gho_example'])
            ->andReturn(['storedInVault' => true]);
        $client->shouldReceive('request')
            ->once()
            ->with('account.login', ['host' => 'https://github.example.com', 'token' => 'ghp_example'])
            ->andReturn(['storedInVault' => false]);
        $client->shouldReceive('request')
            ->once()
            ->with('account.logout', ['authInfo' => ['type' => 'token', 'host' => 'https://github.com', 'login' => 'octocat']])
            ->andReturn(['hasMoreUsers' => true]);
        $client->shouldReceive('request')
            ->once()
            ->with('account.logout', ['authInfo' => ['type' => 'token', 'host' => 'https://github.example.com']])
            ->andReturn(['hasMoreUsers' => false]);

        $pending = new PendingServerAccount($client);
        $login = $pending->login(new AccountLoginRequest('https://github.com', 'gho_example', 'octocat'));
        $arrayLogin = $pending->login(['host' => 'https://github.example.com', 'token' => 'ghp_example']);
        $logout = $pending->logout(new AccountLogoutRequest(new AuthIdentity(type: 'token', host: 'https://github.com', login: 'octocat')));
        $arrayLogout = $pending->logout(['authInfo' => ['type' => 'token', 'host' => 'https://github.example.com', 'token' => 'example-token', 'hmac' => 'example-hmac', 'apiKey' => 'example-key']]);

        expect($login->storedInVault)->toBeTrue()
            ->and($arrayLogin->storedInVault)->toBeFalse()
            ->and($logout->hasMoreUsers)->toBeTrue()
            ->and($arrayLogout->hasMoreUsers)->toBeFalse();
    });

    it('returns the result of signing out the current account', function (bool $result) {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('account.logoutCurrent', [])
            ->andReturn($result);

        $pending = new PendingServerAccount($client);

        expect($pending->logoutCurrent())->toBe($result);
    })->with([
        'signed out' => true,
        'no active account' => false,
    ]);
});
