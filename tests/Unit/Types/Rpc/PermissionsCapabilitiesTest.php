<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\PermissionsCapabilities;

describe('PermissionsCapabilities', function () {
    it('can be created from array', function () {
        $capabilities = PermissionsCapabilities::fromArray([
            'assistedApproval' => true,
            'bypassPermissions' => false,
        ]);

        expect($capabilities->assistedApproval)->toBeTrue()
            ->and($capabilities->bypassPermissions)->toBeFalse();
    });

    it('can convert to array', function () {
        $capabilities = new PermissionsCapabilities(
            assistedApproval: false,
            bypassPermissions: true,
        );

        expect($capabilities->toArray())->toBe([
            'assistedApproval' => false,
            'bypassPermissions' => true,
        ]);
    });

    it('round trips through array', function () {
        $data = [
            'assistedApproval' => true,
            'bypassPermissions' => true,
        ];

        expect(PermissionsCapabilities::fromArray($data)->toArray())->toBe($data);
    });

    it('preserves delegated user messages capability when present', function (bool $supported) {
        $data = [
            'assistedApproval' => true,
            'bypassPermissions' => false,
            'delegatedUserMessages' => $supported,
        ];

        $capabilities = PermissionsCapabilities::fromArray($data);

        expect($capabilities->delegatedUserMessages)->toBe($supported)
            ->and($capabilities->toArray())->toBe($data);
    })->with([true, false]);

    it('preserves the optional bound targets capability', function (bool $supported) {
        $data = [
            'assistedApproval' => true,
            'bypassPermissions' => false,
            'boundTargets' => $supported,
        ];

        $capabilities = PermissionsCapabilities::fromArray($data);

        expect($capabilities->boundTargets)->toBe($supported)
            ->and($capabilities->toArray())->toBe($data)
            ->and(PermissionsCapabilities::fromArray(['assistedApproval' => true, 'bypassPermissions' => false])->boundTargets)->toBeNull();
    })->with([true, false]);

    it('preserves the optional authority grants capability', function (bool $supported) {
        $data = [
            'assistedApproval' => true,
            'bypassPermissions' => false,
            'authorityGrants' => $supported,
        ];

        $capabilities = PermissionsCapabilities::fromArray($data);

        expect($capabilities->authorityGrants)->toBe($supported)
            ->and($capabilities->toArray())->toBe($data)
            ->and(PermissionsCapabilities::fromArray(['assistedApproval' => true, 'bypassPermissions' => false])->authorityGrants)->toBeNull();
    })->with([true, false]);

    it('requires both flags', function () {
        PermissionsCapabilities::fromArray([
            'assistedApproval' => true,
        ]);
    })->throws(InvalidArgumentException::class);
});
