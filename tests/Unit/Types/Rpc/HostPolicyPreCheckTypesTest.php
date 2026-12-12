<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\HostPolicyPreCheckDecision;
use Revolution\Copilot\Types\Rpc\HostPolicyPreCheckRequest;
use Revolution\Copilot\Types\Rpc\HostPolicyPreCheckResult;
use Revolution\Copilot\Types\Rpc\PermissionsCapabilities;
use Revolution\Copilot\Types\Rpc\PermissionsConfigureHostPolicyPreCheck;
use Revolution\Copilot\Types\Rpc\PermissionsConfigureParams;

describe('host policy pre-check RPC types', function () {
    it('preserves arbitrary request payloads including null and optional agent mode', function () {
        $data = [
            'sessionId' => 'session',
            'requestId' => 'request',
            'permissionRequest' => ['kind' => 'read', 'nested' => [1, false]],
            'promptRequest' => null,
            'policyRevision' => 0,
            'agentMode' => 'interactive',
        ];

        expect(HostPolicyPreCheckRequest::fromArray($data)->toArray())->toBe($data);
        unset($data['agentMode']);
        expect(HostPolicyPreCheckRequest::fromArray($data)->toArray())->toBe($data);
    });

    it('rejects requests missing required JSON payloads', function () {
        HostPolicyPreCheckRequest::fromArray([
            'sessionId' => 'session',
            'requestId' => 'request',
            'permissionRequest' => null,
            'policyRevision' => 0,
        ]);
    })->throws(InvalidArgumentException::class);

    it('round trips valid decisions and rejects invalid ones', function () {
        foreach (HostPolicyPreCheckDecision::cases() as $decision) {
            $data = ['decision' => $decision->value, 'policyRevision' => 9007199254740991];
            expect(HostPolicyPreCheckResult::fromArray($data)->toArray())->toBe($data)
                ->and((new HostPolicyPreCheckResult($decision->value, $data['policyRevision']))->toArray())->toBe($data);
        }

        expect(fn () => new HostPolicyPreCheckResult('deny', 0))->toThrow(ValueError::class);
    });

    it('round trips the capability and configure declaration, retaining false', function () {
        foreach ([false, true] as $enabled) {
            $capabilities = ['assistedApproval' => true, 'bypassPermissions' => false, 'hostPolicyPreCheck' => $enabled];
            $declaration = ['enabled' => $enabled, 'policyRevision' => 0];
            $params = ['hostPolicyPreCheck' => $declaration];

            expect(PermissionsCapabilities::fromArray($capabilities)->toArray())->toBe($capabilities)
                ->and(PermissionsConfigureParams::fromArray($params)->toArray())->toBe($params)
                ->and((new PermissionsConfigureParams(hostPolicyPreCheck: new PermissionsConfigureHostPolicyPreCheck($enabled, 0)))->toArray())->toBe($params)
                ->and((new PermissionsConfigureParams(hostPolicyPreCheck: $declaration))->toArray())->toBe($params);
        }
    });

    it('validates revision bounds for request, result and declaration', function (int $revision) {
        expect(fn () => new HostPolicyPreCheckRequest('session', 'request', [], [], $revision))->toThrow(InvalidArgumentException::class)
            ->and(fn () => new HostPolicyPreCheckResult(HostPolicyPreCheckDecision::Defer, $revision))->toThrow(InvalidArgumentException::class)
            ->and(fn () => new PermissionsConfigureHostPolicyPreCheck(false, $revision))->toThrow(InvalidArgumentException::class);
    })->with([-1, 9007199254740992]);
});
