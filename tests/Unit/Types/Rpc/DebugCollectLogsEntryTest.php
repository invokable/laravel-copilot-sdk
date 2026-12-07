<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\DebugCollectLogsEntryKind;
use Revolution\Copilot\Enums\DebugCollectLogsRedaction;
use Revolution\Copilot\Types\Rpc\DebugCollectLogsEntry;

describe('DebugCollectLogsEntry', function () {
    it('converts known enum values and round trips all fields', function () {
        $data = [
            'kind' => 'file',
            'path' => '/tmp/app.log',
            'bundlePath' => 'application/app.log',
            'redaction' => 'plain-text',
            'required' => false,
        ];

        $entry = DebugCollectLogsEntry::fromArray($data);

        expect($entry->kind)->toBe(DebugCollectLogsEntryKind::File)
            ->and($entry->redaction)->toBe(DebugCollectLogsRedaction::PlainText)
            ->and($entry->required)->toBeFalse()
            ->and($entry->toArray())->toBe($data);
    });

    it('preserves unknown enum values as strings', function () {
        $entry = DebugCollectLogsEntry::fromArray([
            'kind' => 'future-kind',
            'path' => '/tmp/app.log',
            'bundlePath' => 'application/app.log',
            'redaction' => 'future-redaction',
        ]);

        expect($entry->kind)->toBe('future-kind')
            ->and($entry->redaction)->toBe('future-redaction')
            ->and($entry->toArray())->toBe([
                'kind' => 'future-kind',
                'path' => '/tmp/app.log',
                'bundlePath' => 'application/app.log',
                'redaction' => 'future-redaction',
            ]);
    });

    it('accepts enum instances and omits unset optional fields', function () {
        $entry = DebugCollectLogsEntry::fromArray([
            'kind' => DebugCollectLogsEntryKind::Directory,
            'path' => '/tmp/logs',
            'bundlePath' => 'logs',
            'redaction' => DebugCollectLogsRedaction::None,
        ]);

        expect($entry->kind)->toBe(DebugCollectLogsEntryKind::Directory)
            ->and($entry->redaction)->toBe(DebugCollectLogsRedaction::None)
            ->and($entry->required)->toBeNull()
            ->and($entry->toArray())->toBe([
                'kind' => 'directory',
                'path' => '/tmp/logs',
                'bundlePath' => 'logs',
                'redaction' => 'none',
            ]);
    });
});
