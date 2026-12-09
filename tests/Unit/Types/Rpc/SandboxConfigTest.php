<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\SandboxConfig;
use Revolution\Copilot\Types\Rpc\SandboxConfigAuth;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicy;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicyExperimental;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicyExperimentalSeatbelt;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicyFilesystem;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicyFilesystemPlatform;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicyFilesystemPlatforms;
use Revolution\Copilot\Types\Rpc\SandboxCredentialsConfig;
use Revolution\Copilot\Types\Rpc\SandboxMaskedEnvVar;

describe('SandboxConfig', function () {
    it('round-trips auth, credentials, and experimental policy from arrays', function () {
        $data = [
            'enabled' => true,
            'userPolicy' => [
                'experimental' => [
                    'seatbelt' => ['keychainAccess' => false],
                ],
            ],
            'auth' => ['git' => true, 'gh' => false],
            'credentials' => [
                'envVars' => [
                    'APP_CREDENTIAL' => ['injectHosts' => ['registry.example.com']],
                ],
            ],
        ];

        $config = SandboxConfig::fromArray($data);

        expect($config->auth)->toBeInstanceOf(SandboxConfigAuth::class)
            ->and($config->credentials)->toBeInstanceOf(SandboxCredentialsConfig::class)
            ->and($config->credentials->envVars['APP_CREDENTIAL'])->toBeInstanceOf(SandboxMaskedEnvVar::class)
            ->and($config->userPolicy)->toBeInstanceOf(SandboxConfigUserPolicy::class)
            ->and($config->userPolicy->experimental)->toBeInstanceOf(SandboxConfigUserPolicyExperimental::class)
            ->and($config->userPolicy->experimental->seatbelt)->toBeInstanceOf(SandboxConfigUserPolicyExperimentalSeatbelt::class)
            ->and($config->toArray())->toBe($data);
    });

    describe('SandboxConfigUserPolicyFilesystem platform rules', function () {
        it('round-trips enumerate paths and nested platform arrays', function () {
            $data = [
                'readwritePaths' => ['/workspace'],
                'enumeratePaths' => ['/shared'],
                'platforms' => [
                    'windows' => ['readonlyPaths' => ['C:\\shared']],
                    'linux' => ['readwritePaths' => ['/tmp/work']],
                    'macos' => ['deniedPaths' => ['/private']],
                ],
            ];

            $filesystem = SandboxConfigUserPolicyFilesystem::fromArray($data);

            expect($filesystem->platforms)->toBeInstanceOf(SandboxConfigUserPolicyFilesystemPlatforms::class)
                ->and($filesystem->platforms->linux)->toBeInstanceOf(SandboxConfigUserPolicyFilesystemPlatform::class)
                ->and($filesystem->toArray())->toBe($data);
        });

        it('serializes typed platform rules and enumerate paths', function () {
            $filesystem = new SandboxConfigUserPolicyFilesystem(
                enumeratePaths: ['/shared'],
                platforms: new SandboxConfigUserPolicyFilesystemPlatforms(
                    linux: new SandboxConfigUserPolicyFilesystemPlatform(readwritePaths: ['/tmp/work']),
                ),
            );

            expect($filesystem->toArray())->toBe([
                'enumeratePaths' => ['/shared'],
                'platforms' => ['linux' => ['readwritePaths' => ['/tmp/work']]],
            ]);
        });

        it('omits unspecified filesystem platform fields', function () {
            expect(SandboxConfigUserPolicyFilesystem::fromArray([])->toArray())->toBe([])
                ->and(SandboxConfigUserPolicyFilesystemPlatforms::fromArray([])->toArray())->toBe([])
                ->and(SandboxConfigUserPolicyFilesystemPlatform::fromArray([])->toArray())->toBe([]);
        });
    });

    it('serializes typed auth, credentials, and experimental policy', function () {
        $config = new SandboxConfig(
            enabled: true,
            userPolicy: new SandboxConfigUserPolicy(
                experimental: new SandboxConfigUserPolicyExperimental(
                    seatbelt: new SandboxConfigUserPolicyExperimentalSeatbelt(keychainAccess: false),
                ),
            ),
            auth: new SandboxConfigAuth(git: true, gh: false),
            credentials: new SandboxCredentialsConfig(
                envVars: [
                    'APP_CREDENTIAL' => new SandboxMaskedEnvVar(injectHosts: ['registry.example.com']),
                ],
            ),
        );

        expect($config->toArray())->toBe([
            'enabled' => true,
            'userPolicy' => [
                'experimental' => [
                    'seatbelt' => ['keychainAccess' => false],
                ],
            ],
            'auth' => ['git' => true, 'gh' => false],
            'credentials' => [
                'envVars' => [
                    'APP_CREDENTIAL' => ['injectHosts' => ['registry.example.com']],
                ],
            ],
        ]);
    });
});
