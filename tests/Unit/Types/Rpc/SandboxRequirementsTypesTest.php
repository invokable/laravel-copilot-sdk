<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\SandboxRequirementFix;
use Revolution\Copilot\Enums\SandboxRequirementKind;
use Revolution\Copilot\Enums\SandboxRequirementStatus;
use Revolution\Copilot\Types\Rpc\SandboxCheckRequirementsResult;
use Revolution\Copilot\Types\Rpc\SandboxFixCommand;
use Revolution\Copilot\Types\Rpc\SandboxInstallPlan;
use Revolution\Copilot\Types\Rpc\SandboxRequirement;
use Revolution\Copilot\Types\Rpc\SandboxVerificationCheck;
use Revolution\Copilot\Types\Rpc\SandboxVerifyRequirementsResult;

describe('sandbox requirements types', function () {
    it('preserves unknown requirement enum values', function () {
        $data = ['id' => 'new', 'label' => 'New', 'kind' => 'future_kind', 'status' => 'future_status', 'fix' => 'future_fix'];
        $requirement = SandboxRequirement::fromArray($data);

        expect($requirement->kind)->toBe('future_kind')
            ->and($requirement->status)->toBe('future_status')
            ->and($requirement->fix)->toBe('future_fix')
            ->and($requirement->toArray())->toBe($data);
    });

    it('supports all known requirement enum values', function () {
        expect(array_column(SandboxRequirementFix::cases(), 'value'))->toBe(['install', 'manual', 'none'])
            ->and(array_column(SandboxRequirementKind::cases(), 'value'))->toBe(['package', 'version', 'capability', 'device'])
            ->and(array_column(SandboxRequirementStatus::cases(), 'value'))->toBe(['ok', 'missing', 'outdated', 'blocked', 'unknown']);
    });

    it('defaults missing required fields and omits optional fields', function () {
        expect(SandboxCheckRequirementsResult::fromArray([])->toArray())->toBe(['requirements' => []])
            ->and(SandboxVerifyRequirementsResult::fromArray([])->toArray())->toBe(['passed' => false, 'restartRequired' => false, 'checks' => []])
            ->and(SandboxRequirement::fromArray([])->toArray())->toBe(['id' => '', 'label' => '', 'kind' => '', 'status' => '', 'fix' => ''])
            ->and(SandboxVerificationCheck::fromArray([])->toArray())->toBe(['id' => '', 'passed' => false])
            ->and(SandboxInstallPlan::fromArray([])->toArray())->toBe(['packageManager' => '', 'packages' => [], 'argv' => []])
            ->and(SandboxFixCommand::fromArray([])->toArray())->toBe(['argv' => [], 'lowersSecurity' => false]);
    });
});
