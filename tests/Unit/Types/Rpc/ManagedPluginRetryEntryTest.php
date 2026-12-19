<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\ManagedPluginRetryStatus;
use Revolution\Copilot\Types\Rpc\ManagedPluginRetryEntry;

describe('ManagedPluginRetryEntry', function () {
    it('round trips a known status and error', function () {
        $data = [
            'spec' => 'org/plugin@marketplace',
            'status' => 'failed',
            'error' => 'Unavailable',
        ];

        $entry = ManagedPluginRetryEntry::fromArray($data);

        expect($entry->status)->toBe(ManagedPluginRetryStatus::FAILED)
            ->and($entry->error)->toBe('Unavailable')
            ->and($entry->toArray())->toBe($data);
    });

    it('uses defaults and omits a null error', function () {
        $entry = ManagedPluginRetryEntry::fromArray([]);

        expect($entry->spec)->toBe('')
            ->and($entry->status)->toBe(ManagedPluginRetryStatus::FAILED)
            ->and($entry->error)->toBeNull()
            ->and($entry->toArray())->toBe(['spec' => '', 'status' => 'failed']);
    });

    it('preserves unknown statuses and empty error strings', function () {
        $data = ['spec' => 'plugin', 'status' => 'future_status', 'error' => ''];

        $entry = ManagedPluginRetryEntry::fromArray($data);

        expect($entry->status)->toBe('future_status')
            ->and($entry->toArray())->toBe($data);
    });
});
