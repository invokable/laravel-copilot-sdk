<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\PluginUpdateAllEntry;

describe('PluginUpdateAllEntry', function () {
    it('hydrates and round trips all fields', function () {
        $data = [
            'marketplace' => 'official',
            'name' => 'example',
            'success' => true,
            'error' => 'warning',
            'newVersion' => '2.0',
            'previousVersion' => '1.0',
            'skillsInstalled' => 3,
        ];

        $entry = PluginUpdateAllEntry::fromArray($data);

        expect($entry->marketplace)->toBe('official')
            ->and($entry->name)->toBe('example')
            ->and($entry->success)->toBeTrue()
            ->and($entry->error)->toBe('warning')
            ->and($entry->newVersion)->toBe('2.0')
            ->and($entry->previousVersion)->toBe('1.0')
            ->and($entry->skillsInstalled)->toBe(3)
            ->and($entry->toArray())->toBe($data);
    });

    it('uses defaults and omits null optional fields', function () {
        $entry = PluginUpdateAllEntry::fromArray(['marketplace' => '', 'name' => '', 'success' => false]);

        expect($entry->marketplace)->toBe('')
            ->and($entry->name)->toBe('')
            ->and($entry->success)->toBeFalse()
            ->and($entry->error)->toBeNull()
            ->and($entry->newVersion)->toBeNull()
            ->and($entry->previousVersion)->toBeNull()
            ->and($entry->skillsInstalled)->toBeNull()
            ->and($entry->toArray())->toBe(['marketplace' => '', 'name' => '', 'success' => false]);
    });

    it('rejects missing required fields', function () {
        expect(fn () => PluginUpdateAllEntry::fromArray([]))->toThrow(InvalidArgumentException::class);
    });

    it('preserves falsey values and omits explicitly null fields', function () {
        $entry = PluginUpdateAllEntry::fromArray([
            'marketplace' => 'team',
            'name' => 'example',
            'success' => false,
            'error' => '',
            'newVersion' => null,
            'previousVersion' => null,
            'skillsInstalled' => 0,
        ]);

        expect($entry->toArray())->toBe([
            'marketplace' => 'team',
            'name' => 'example',
            'success' => false,
            'error' => '',
            'skillsInstalled' => 0,
        ]);
    });
});
