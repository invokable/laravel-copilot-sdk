<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\AccountKind;
use Revolution\Copilot\Enums\AuthenticateMethod;
use Revolution\Copilot\Enums\QuotaCachePolicy;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\ServerRpc;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Types\Rpc\AccountAuthenticateAdvanceRequest;
use Revolution\Copilot\Types\Rpc\AccountAuthenticateBeginRequest;
use Revolution\Copilot\Types\Rpc\AccountSetActiveRequest;
use Revolution\Copilot\Types\Rpc\SessionAccountGetQuotaRequest;

describe('account RPC', function () {
    it('reads quota using the session account and overrides an injected session id', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()->with('session.account.getQuota', ['sessionId' => 's'])
            ->andReturn(['meters' => []]);
        $client->shouldReceive('request')->twice()->with('session.account.getQuota', ['cachePolicy' => 'refresh', 'sessionId' => 's'])
            ->andReturn(['meters' => [['id' => 'monthly', 'percentRemaining' => null, 'unlimited' => true]]]);
        $account = (new SessionRpc($client, 's'))->account();

        expect($account->getQuota()->meters)->toBe([])
            ->and($account->getQuota(new SessionAccountGetQuotaRequest(QuotaCachePolicy::REFRESH))->meters[0]->percentRemaining)->toBeNull()
            ->and($account->getQuota(['cachePolicy' => 'refresh', 'sessionId' => 'wrong'])->meters[0]->id)->toBe('monthly')
            ->and(method_exists(new SessionRpc($client, 's'), 'quota'))->toBeFalse();
    });

    it('uses the session account wire methods and overrides the session id', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->twice()->with('session.account.getActive', ['sessionId' => 's'])
            ->andReturn(['accountId' => 'a', 'host' => 'h', 'login' => 'l', 'kind' => 'gitHub', 'supportsInference' => true], null);
        $client->shouldReceive('request')->once()->with('session.account.lastErrors', ['sessionId' => 's'])
            ->andReturn([['message' => 'expired']]);
        $client->shouldReceive('request')->once()->with('session.account.setActive', ['accountId' => 'a', 'sessionId' => 's'])->andReturnNull();
        $client->shouldReceive('request')->once()->with('session.account.setActive', ['accountId' => 'b', 'sessionId' => 's'])->andReturnNull();
        $client->shouldReceive('request')->once()->with('session.account.logout', ['sessionId' => 's'])->andReturn(null);

        $rpc = new SessionRpc($client, 's');
        $account = $rpc->account();
        expect($account->getActive()->accountId)->toBe('a')
            ->and($account->getActive())->toBeNull()
            ->and($account->lastErrors()[0]->message)->toBe('expired')
            ->and(method_exists($rpc, 'accounts'))->toBeFalse();
        foreach (['begin', 'advance', 'cancel', 'setCredentials'] as $removed) {
            expect(method_exists($account, $removed))->toBeFalse();
        }
        $account->setActive(new AccountSetActiveRequest('a'));
        $account->setActive(['accountId' => 'b', 'sessionId' => 'wrong']);
        expect($account->logout())->toBeNull()
            ->and((new ReflectionMethod($account, 'logout'))->getReturnType()->getName())->toBe('void');
    });

    it('routes connection owned authentication with typed and array parameters', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()->with('account.authenticate.begin', ['kind' => 'gitHub', 'method' => 'device-code'])->andReturn(['flowId' => 'f']);
        $client->shouldReceive('request')->once()->with('account.authenticate.begin', ['kind' => 'entra'])->andReturn(['flowId' => 'g']);
        $client->shouldReceive('request')->once()->with('account.authenticate.advance', ['flowId' => 'f', 'allowPlaintext' => false])->andReturn(['kind' => 'plaintext-consent-required']);
        $client->shouldReceive('request')->once()->with('account.authenticate.advance', ['flowId' => 'f'])->andReturn(['kind' => 'open-url', 'url' => 'https://example.com']);
        $client->shouldReceive('request')->twice()->with('account.authenticate.cancel', ['flowId' => 'f'])->andReturnNull();

        $auth = (new ServerRpc($client))->account()->authenticate();
        $flow = $auth->begin(new AccountAuthenticateBeginRequest(AccountKind::GITHUB_DOT_COM, method: AuthenticateMethod::DeviceCode));
        expect($flow->flowId)->toBe('f')
            ->and($auth->begin(['kind' => 'entra'])->flowId)->toBe('g')
            ->and($auth->advance(new AccountAuthenticateAdvanceRequest('f', false))->kind->value)->toBe('plaintext-consent-required')
            ->and($auth->advance(['flowId' => 'f'])->url)->toBe('https://example.com');
        expect($auth->cancel($flow))->toBeNull()
            ->and($auth->cancel(['flowId' => 'f']))->toBeNull()
            ->and((new ReflectionMethod($auth, 'cancel'))->getReturnType()->getName())->toBe('void');
    });
});
