<?php

declare(strict_types=1);

use Revolution\Copilot\Types\HostPolicyPreCheckOptions;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\SessionConfig;

describe('host policy pre-check options', function () {
    it('round trips options and the callback in both session configs', function () {
        $handler = fn () => null;
        $data = ['policyRevision' => 42, 'onRequest' => $handler];
        $options = HostPolicyPreCheckOptions::fromArray($data);

        foreach ([SessionConfig::class, ResumeSessionConfig::class] as $configClass) {
            foreach ([$data, $options] as $value) {
                $config = $configClass::fromArray(['hostPolicyPreCheck' => $value]);

                expect($config->hostPolicyPreCheck)->toBeInstanceOf(HostPolicyPreCheckOptions::class)
                    ->and($config->toArray()['hostPolicyPreCheck'])->toBe($data)
                    ->and($configClass::fromArray($config->toArray())->hostPolicyPreCheck->onRequest)->toBe($handler)
                    ->and((new $configClass(hostPolicyPreCheck: $value))->toArray()['hostPolicyPreCheck'])->toBe($data);
            }

            expect((new $configClass)->toArray())->not->toHaveKey('hostPolicyPreCheck');
        }
    });

    it('accepts both revision boundaries', function () {
        $handler = fn () => null;

        foreach ([0, 9007199254740991] as $revision) {
            expect(HostPolicyPreCheckOptions::fromArray(['policyRevision' => $revision, 'onRequest' => $handler])->policyRevision)
                ->toBe($revision);
        }
    });

    it('rejects invalid array options', function (array $data) {
        HostPolicyPreCheckOptions::fromArray($data);
    })->with([
        'missing revision' => [['onRequest' => fn () => null]],
        'null revision' => [['policyRevision' => null, 'onRequest' => fn () => null]],
        'string revision' => [['policyRevision' => '1', 'onRequest' => fn () => null]],
        'float revision' => [['policyRevision' => 1.0, 'onRequest' => fn () => null]],
        'negative revision' => [['policyRevision' => -1, 'onRequest' => fn () => null]],
        'unsafe revision' => [['policyRevision' => 9007199254740992, 'onRequest' => fn () => null]],
        'missing handler' => [['policyRevision' => 0]],
        'non-closure handler' => [['policyRevision' => 0, 'onRequest' => 'strlen']],
    ])->throws(InvalidArgumentException::class);

    it('validates raw options passed directly to either config', function (string $configClass) {
        new $configClass(hostPolicyPreCheck: ['policyRevision' => -1, 'onRequest' => fn () => null]);
    })->with([SessionConfig::class, ResumeSessionConfig::class])->throws(InvalidArgumentException::class);
});
