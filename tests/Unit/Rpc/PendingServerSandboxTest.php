<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\SandboxRequirementFix;
use Revolution\Copilot\Enums\SandboxRequirementKind;
use Revolution\Copilot\Enums\SandboxRequirementStatus;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingServerSandbox;
use Revolution\Copilot\Rpc\ServerRpc;
use Revolution\Copilot\Types\Rpc\SandboxCheckRequirementsResult;
use Revolution\Copilot\Types\Rpc\SandboxFixCommand;
use Revolution\Copilot\Types\Rpc\SandboxHostSupport;
use Revolution\Copilot\Types\Rpc\SandboxInstallPlan;
use Revolution\Copilot\Types\Rpc\SandboxPathGrantWarningParams;
use Revolution\Copilot\Types\Rpc\SandboxPathGrantWarningResult;
use Revolution\Copilot\Types\Rpc\SandboxRequirement;
use Revolution\Copilot\Types\Rpc\SandboxVerificationCheck;
use Revolution\Copilot\Types\Rpc\SandboxVerifyRequirementsResult;

describe('PendingServerSandbox', function () {
    it('checks sandbox requirements without changing the host', function () {
        $payload = [
            'requirements' => [[
                'id' => 'bubblewrap',
                'label' => 'Bubblewrap',
                'kind' => 'package',
                'status' => 'missing',
                'expected' => 'installed',
                'actual' => 'missing',
                'fix' => 'install',
                'package' => 'bubblewrap',
                'detail' => 'Install the package.',
                'fixCommand' => ['argv' => ['sudo', 'example'], 'lowersSecurity' => true],
            ]],
            'install' => ['packageManager' => 'apt', 'packages' => ['bubblewrap'], 'argv' => ['sudo', 'apt', 'install', 'bubblewrap']],
            'blockedReason' => 'unsupported host',
        ];
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('sandbox.checkRequirements', Mockery::on(fn ($params) => $params instanceof stdClass && json_encode($params) === '{}'))
            ->andReturn($payload);

        $result = (new ServerRpc($client))->sandbox()->checkRequirements();

        expect($result)->toBeInstanceOf(SandboxCheckRequirementsResult::class)
            ->and($result->requirements[0])->toBeInstanceOf(SandboxRequirement::class)
            ->and($result->requirements[0]->kind)->toBe(SandboxRequirementKind::Package)
            ->and($result->requirements[0]->status)->toBe(SandboxRequirementStatus::Missing)
            ->and($result->requirements[0]->fix)->toBe(SandboxRequirementFix::Install)
            ->and($result->requirements[0]->fixCommand)->toBeInstanceOf(SandboxFixCommand::class)
            ->and($result->requirements[0]->fixCommand->lowersSecurity)->toBeTrue()
            ->and($result->install)->toBeInstanceOf(SandboxInstallPlan::class)
            ->and($result->blockedReason)->toBe('unsupported host')
            ->and($result->toArray())->toBe($payload);
    });

    it('verifies sandbox requirements without the standard request timeout', function () {
        $payload = [
            'passed' => true,
            'restartRequired' => true,
            'checks' => [
                ['id' => 'sandboxFilesystem', 'passed' => true],
                ['id' => 'network', 'passed' => false, 'detail' => 'offline'],
            ],
        ];
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('sandbox.verifyRequirements', Mockery::on(fn ($params) => $params instanceof stdClass && json_encode($params) === '{}'), null)
            ->andReturn($payload);

        $result = (new ServerRpc($client))->sandbox()->verifyRequirements();

        expect($result)->toBeInstanceOf(SandboxVerifyRequirementsResult::class)
            ->and($result->passed)->toBeTrue()
            ->and($result->restartRequired)->toBeTrue()
            ->and($result->checks[1])->toBeInstanceOf(SandboxVerificationCheck::class)
            ->and($result->checks[1]->passed)->toBeFalse()
            ->and($result->checks[1]->detail)->toBe('offline')
            ->and($result->toArray())->toBe($payload);
    });

    it('returns host sandbox support and capabilities', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('sandbox.getHostSupport', [])
            ->andReturn([
                'supported' => true,
                'capabilities' => [
                    ['name' => 'network', 'supported' => false, 'reason' => 'install helper'],
                ],
            ]);

        $result = (new PendingServerSandbox($client))->getHostSupport();

        expect($result)->toBeInstanceOf(SandboxHostSupport::class)
            ->and($result->supported)->toBeTrue()
            ->and($result->reason)->toBeNull()
            ->and($result->capabilities[0]->name)->toBe('network')
            ->and($result->capabilities[0]->supported)->toBeFalse()
            ->and($result->capabilities[0]->reason)->toBe('install helper');
    });

    it('returns a runtime warning for a sandbox path grant', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('sandbox.getPathGrantWarning', [
                'resolvedPath' => 'C:\\',
                'readOnly' => false,
            ])
            ->andReturn(['warning' => 'Grant a folder instead of the drive root.']);

        $result = (new ServerRpc($client))->sandbox()->getPathGrantWarning(new SandboxPathGrantWarningParams(
            resolvedPath: 'C:\\',
            readOnly: false,
        ));

        expect($result)->toBeInstanceOf(SandboxPathGrantWarningResult::class)
            ->and($result->warning)->toBe('Grant a folder instead of the drive root.');
    });
});
