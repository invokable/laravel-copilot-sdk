<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\AuthLoginMethod;
use Revolution\Copilot\Enums\AuthLoginMode;
use Revolution\Copilot\Enums\AuthLoginStepKind;
use Revolution\Copilot\Enums\LoginProviderKind;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingSessionAccounts;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Types\Rpc\Account;
use Revolution\Copilot\Types\Rpc\AccountsSetActiveRequest;
use Revolution\Copilot\Types\Rpc\AccountsSetCredentialsRequest;
use Revolution\Copilot\Types\Rpc\AuthLoginBeginRequest;
use Revolution\Copilot\Types\Rpc\AuthValidationError;

describe('PendingSessionAccounts', function () {
    it('gets the active account or null and recent authentication errors', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->twice()->with('session.accounts.getActive', ['sessionId' => 'session-1'])
            ->andReturn(['accountId' => 'id', 'host' => 'github.com', 'login' => 'octocat', 'kind' => 'gitHub', 'supportsInference' => true], null);
        $client->shouldReceive('request')->once()->with('session.accounts.lastErrors', ['sessionId' => 'session-1'])
            ->andReturn([['message' => 'Expired', 'githubMessage' => 'Token expired']]);

        $accounts = new PendingSessionAccounts($client, 'session-1');
        $active = $accounts->getActive();
        $errors = $accounts->lastErrors();
        expect($active)->toBeInstanceOf(Account::class)
            ->and($active->accountId)->toBe('id')
            ->and($active->supportsInference)->toBeTrue()
            ->and($accounts->getActive())->toBeNull()
            ->and($errors[0])->toBeInstanceOf(AuthValidationError::class)
            ->and($errors[0]->githubMessage)->toBe('Token expired');
    });

    it('sends account changes and preserves boolean logout results', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()->with('session.accounts.setActive', ['accountId' => 'id', 'sessionId' => 'session-1'])->andReturnNull();
        $client->shouldReceive('request')->once()->with('session.accounts.setActive', ['accountId' => 'other', 'sessionId' => 'session-1'])->andReturnNull();
        $client->shouldReceive('request')->twice()->with('session.accounts.logout', ['sessionId' => 'session-1'])->andReturn(false, true);
        $client->shouldReceive('request')->once()->with('session.accounts.setCredentials', [
            'host' => 'github.com', 'login' => 'octocat', 'token' => 'example', 'sessionId' => 'session-1',
        ])->andReturnNull();

        $accounts = new PendingSessionAccounts($client, 'session-1');
        $accounts->setActive(new AccountsSetActiveRequest('id'));
        $accounts->setActive(['accountId' => 'other', 'sessionId' => 'wrong']);
        expect($accounts->logout())->toBeFalse()
            ->and($accounts->logout())->toBeTrue();
        $accounts->setCredentials(new AccountsSetCredentialsRequest('github.com', 'octocat', 'example'));
    });

    it('does not expose removed session account APIs', function () {
        $rpc = new SessionRpc(Mockery::mock(JsonRpcClient::class), 'session-1');
        expect(method_exists($rpc, 'authProviders'))->toBeFalse()
            ->and(method_exists($rpc->accounts(), 'list'))->toBeFalse()
            ->and(method_exists($rpc->accounts(), 'switchActive'))->toBeFalse()
            ->and(method_exists($rpc->accounts(), 'loginList'))->toBeFalse();
    });

    it('sends login mode and opaque account ID unchanged', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.accounts.login.begin', [
                'sessionId' => 'session-1',
                'kind' => 'entra',
                'mode' => 'default',
                'accountId' => 'entra:opaque-base-identity',
            ])
            ->andReturn(['flowId' => 'flow-1', 'step' => ['kind' => 'awaiting']]);

        $result = (new PendingSessionAccounts($client, 'session-1'))->begin(new AuthLoginBeginRequest(
            LoginProviderKind::ENTRA,
            AuthLoginMode::Default,
            'entra:opaque-base-identity',
        ));

        expect($result->flowId)->toBe('flow-1');
    });

    it('keeps the existing provider-only login call shape', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.accounts.login.begin', [
                'sessionId' => 'session-1',
                'kind' => 'entra',
            ])
            ->andReturn(['flowId' => 'flow-2', 'step' => ['kind' => 'awaiting']]);

        $result = (new PendingSessionAccounts($client, 'session-1'))->begin(LoginProviderKind::ENTRA);

        expect($result->flowId)->toBe('flow-2');
    });

    it('sends current provider values for login begin', function (LoginProviderKind $kind, string $wireKind) {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('session.accounts.login.begin', ['sessionId' => 'session-1', 'kind' => $wireKind])
            ->andReturn(['flowId' => 'flow-1', 'step' => ['kind' => 'awaiting']]);

        $accounts = new PendingSessionAccounts($client, 'session-1');

        expect($accounts->begin($kind)->flowId)->toBe('flow-1');
    })->with([
        [LoginProviderKind::GITHUB_DOT_COM, 'gitHub'],
        [LoginProviderKind::PROXIMA, 'gitHubEnterpriseCloud'],
        [LoginProviderKind::ENTRA, 'entra'],
    ]);

    it('sends the device-code method and returns its typed login step', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('session.accounts.login.begin', [
                'sessionId' => 'session-1',
                'kind' => 'entra',
                'method' => 'device-code',
            ])
            ->andReturn([
                'flowId' => 'flow-3',
                'step' => [
                    'kind' => 'device-code',
                    'userCode' => 'ABCD-EFGH',
                    'verificationUri' => 'https://github.com/login/device',
                    'expiresIn' => 900,
                    'interval' => 5,
                ],
            ]);

        $result = (new PendingSessionAccounts($client, 'session-1'))->begin(new AuthLoginBeginRequest(
            LoginProviderKind::ENTRA,
            method: AuthLoginMethod::DEVICE_CODE,
        ));

        expect($result->step->kind)->toBe(AuthLoginStepKind::DEVICE_CODE)
            ->and($result->step->userCode)->toBe('ABCD-EFGH')
            ->and($result->step->verificationUri)->toBe('https://github.com/login/device')
            ->and($result->step->expiresIn)->toBe(900)
            ->and($result->step->interval)->toBe(5);
    });
});
