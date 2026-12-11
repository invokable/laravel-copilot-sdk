<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\AccountAuthenticateFailure;
use Revolution\Copilot\Enums\AccountAuthenticateStepKind;
use Revolution\Copilot\Enums\AccountKind;
use Revolution\Copilot\Enums\AuthenticateInteraction;
use Revolution\Copilot\Enums\AuthenticateMethod;
use Revolution\Copilot\Types\Rpc\Account;
use Revolution\Copilot\Types\Rpc\AccountAuthenticateAdvanceRequest;
use Revolution\Copilot\Types\Rpc\AccountAuthenticateBeginRequest;
use Revolution\Copilot\Types\Rpc\AccountAuthenticateFlow;
use Revolution\Copilot\Types\Rpc\AccountAuthenticateStep;

describe('account authentication types', function () {
    it('round trips each provider request variant', function (array $data, AccountKind $kind) {
        $request = AccountAuthenticateBeginRequest::fromArray($data);

        expect($request->kind)->toBe($kind)->and($request->toArray())->toEqual($data);
    })->with([
        [['kind' => 'gitHub', 'method' => 'device-code'], AccountKind::GITHUB_DOT_COM],
        [['kind' => 'gitHubEnterpriseCloud', 'host' => 'host', 'method' => 'web'], AccountKind::PROXIMA],
        [['kind' => 'entra', 'accountId' => 'a', 'interaction' => 'silentOnly'], AccountKind::ENTRA],
        [['kind' => 'entraEmu', 'baseAccountId' => 'a', 'interaction' => 'forceInteractive'], AccountKind::ENTRA_EMU],
        [['kind' => 'microsoft365Copilot', 'baseAccountId' => 'a'], AccountKind::LOKI],
    ]);

    it('omits optional defaults and preserves future enum values', function () {
        expect((new AccountAuthenticateBeginRequest(AccountKind::ENTRA))->toArray())->toBe(['kind' => 'entra'])
            ->and(AccountAuthenticateBeginRequest::fromArray(['kind' => 'future', 'method' => 'future', 'interaction' => 'future'])->toArray())
            ->toBe(['kind' => 'future', 'method' => 'future', 'interaction' => 'future'])
            ->and(AccountAuthenticateBeginRequest::fromArray(['kind' => 'gitHub', 'method' => 'web'])->method)->toBe(AuthenticateMethod::Web)
            ->and(AccountAuthenticateBeginRequest::fromArray(['kind' => 'entra', 'interaction' => 'silentThenInteractive'])->interaction)->toBe(AuthenticateInteraction::SilentThenInteractive);
    });

    it('preserves explicit plaintext decisions and flow identifiers', function () {
        expect(AccountAuthenticateAdvanceRequest::fromArray(['flowId' => 'f'])->toArray())->toBe(['flowId' => 'f'])
            ->and(AccountAuthenticateAdvanceRequest::fromArray(['flowId' => 'f', 'allowPlaintext' => false])->toArray())->toBe(['flowId' => 'f', 'allowPlaintext' => false])
            ->and((new AccountAuthenticateAdvanceRequest('f', true))->toArray())->toBe(['flowId' => 'f', 'allowPlaintext' => true])
            ->and(AccountAuthenticateFlow::fromArray(['flowId' => 'f'])->toArray())->toBe(['flowId' => 'f']);
    });

    it('round trips each authentication step variant', function (array $data, AccountAuthenticateStepKind $kind) {
        $step = AccountAuthenticateStep::fromArray($data);

        expect($step->kind)->toBe($kind)->and($step->toArray())->toEqual($data);
        if ($kind === AccountAuthenticateStepKind::Completed) {
            expect($step->account)->toBeInstanceOf(Account::class);
        }
        if ($kind === AccountAuthenticateStepKind::Failed) {
            expect($step->reason)->toBe(AccountAuthenticateFailure::StorageDeclined);
        }
    })->with([
        [['kind' => 'open-url', 'url' => 'https://example.com'], AccountAuthenticateStepKind::OpenUrl],
        [['kind' => 'device-code', 'userCode' => 'ABCD', 'verificationUri' => 'https://example.com', 'expiresIn' => 900, 'interval' => 5], AccountAuthenticateStepKind::DeviceCode],
        [['kind' => 'plaintext-consent-required'], AccountAuthenticateStepKind::PlaintextConsentRequired],
        [['kind' => 'completed', 'account' => ['accountId' => 'a', 'host' => 'h', 'login' => 'l', 'kind' => 'entra', 'supportsInference' => false]], AccountAuthenticateStepKind::Completed],
        [['kind' => 'failed', 'reason' => 'storage-declined', 'message' => 'declined'], AccountAuthenticateStepKind::Failed],
    ]);

    it('preserves unknown step and failure values', function () {
        $data = ['kind' => 'future', 'reason' => 'future-reason'];
        expect(AccountAuthenticateStep::fromArray($data)->toArray())->toBe($data);
    });
});
