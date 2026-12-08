<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\AccountKind;
use Revolution\Copilot\Enums\LoginProviderKind;
use Revolution\Copilot\Types\Rpc\Account;
use Revolution\Copilot\Types\Rpc\AccountsSetActiveRequest;
use Revolution\Copilot\Types\Rpc\AccountsSetCredentialsRequest;
use Revolution\Copilot\Types\Rpc\AuthLoginBeginRequest;
use Revolution\Copilot\Types\Rpc\AuthProviderDescriptor;
use Revolution\Copilot\Types\Rpc\AuthReadValue;

describe('account RPC types', function () {
    it('round trips every account field and preserves false values and unknown kinds', function () {
        $data = [
            'accountId' => 'account-1',
            'host' => 'github.com',
            'login' => 'octocat',
            'label' => 'Octocat',
            'kind' => 'future-account-kind',
            'authSource' => 'gh',
            'derivedFrom' => 'base-1',
            'supportsInference' => false,
            'health' => 'future-health',
            'statusMessage' => 'Unavailable',
        ];
        $account = Account::fromArray($data);

        expect($account->kind)->toBe('future-account-kind')
            ->and($account->toArray())->toEqual($data)
            ->and(Account::fromArray(['kind' => 'entra'])->kind)->toBe(AccountKind::ENTRA)
            ->and(Account::fromArray(['accountId' => 'id', 'host' => 'h', 'login' => 'l', 'kind' => 'entra', 'supportsInference' => false])->toArray())
            ->toBe(['host' => 'h', 'login' => 'l', 'kind' => 'entra', 'supportsInference' => false, 'accountId' => 'id']);
    });

    it('hydrates accounts nested in auth read values', function () {
        $data = ['accountId' => 'id', 'host' => 'github.com', 'login' => 'octocat', 'kind' => 'entra', 'supportsInference' => true];
        $legacy = AuthReadValue::fromArray(['kind' => 'account', 'account' => $data]);

        expect($legacy->account)->toBeInstanceOf(Account::class)
            ->and($legacy->toArray()['account'])->toEqual($data);
    });

    it('round trips account requests and omits only null options', function () {
        expect(AccountsSetActiveRequest::fromArray(['accountId' => 'account-1'])->toArray())->toBe(['accountId' => 'account-1'])
            ->and(AccountsSetActiveRequest::fromArray([])->toArray())->toBe(['accountId' => ''])
            ->and(AccountsSetCredentialsRequest::fromArray(['host' => 'github.com', 'login' => 'octocat', 'token' => 'example'])->toArray())
            ->toBe(['host' => 'github.com', 'login' => 'octocat', 'token' => 'example']);
    });

    it('round trips known and unknown login provider kinds', function () {
        $descriptor = AuthProviderDescriptor::fromArray(['kind' => 'entra', 'label' => 'Entra', 'available' => false]);

        expect($descriptor->kind)->toBe(LoginProviderKind::ENTRA)
            ->and($descriptor->toArray())->toBe(['kind' => 'entra', 'label' => 'Entra', 'available' => false])
            ->and(AuthProviderDescriptor::fromArray(['kind' => 'future-provider', 'label' => 'Future', 'available' => true])->toArray())
            ->toBe(['kind' => 'future-provider', 'label' => 'Future', 'available' => true]);
    });

    it('hydrates and round trips current account kinds', function (string $wireKind, AccountKind $kind) {
        $data = ['host' => 'github.com', 'login' => 'octocat', 'kind' => $wireKind, 'supportsInference' => false, 'accountId' => 'id'];
        $account = Account::fromArray($data);

        expect($account->kind)->toBe($kind)
            ->and($account->toArray())->toBe($data);
    })->with([
        ['gitHub', AccountKind::GITHUB_DOT_COM],
        ['gitHubEnterpriseCloud', AccountKind::PROXIMA],
        ['entraEmu', AccountKind::ENTRA_EMU],
        ['entra', AccountKind::ENTRA],
        ['microsoft365Copilot', AccountKind::LOKI],
    ]);

    it('hydrates provider kinds and serializes them for login begin', function (string $wireKind, LoginProviderKind $kind) {
        $descriptor = AuthProviderDescriptor::fromArray(['kind' => $wireKind, 'label' => 'Provider', 'available' => false]);

        expect($descriptor->kind)->toBe($kind)
            ->and($descriptor->toArray())->toBe(['kind' => $wireKind, 'label' => 'Provider', 'available' => false])
            ->and((new AuthLoginBeginRequest($kind))->toArray())->toBe(['kind' => $wireKind]);
    })->with([
        ['gitHub', LoginProviderKind::GITHUB_DOT_COM],
        ['gitHubEnterpriseCloud', LoginProviderKind::PROXIMA],
        ['entra', LoginProviderKind::ENTRA],
    ]);

    it('preserves unknown provider strings in login begin', function () {
        expect((new AuthLoginBeginRequest('future-provider'))->toArray())->toBe(['kind' => 'future-provider']);
    });
});
