<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\InstallationCatalogueIdentity;
use Revolution\Copilot\Types\Rpc\PluginInstallationLocation;
use Revolution\Copilot\Types\Rpc\PluginInstallationSource;
use Revolution\Copilot\Types\Rpc\PluginInstallationSummary;

describe('PluginInstallationSummary', function () {
    it('hydrates and round trips a complete installation summary', function () {
        $data = [
            'catalogue' => [
                'displayName' => 'Example Plugin',
                'source' => 'Agent Finder',
                'description' => 'An example',
                'itemUrl' => 'https://example.test/plugin',
                'publisher' => 'Example',
                'resourceId' => 'resource-1',
                'trustAtInstall' => ['verified' => true],
                'version' => '1.0.0',
            ],
            'enabled' => true,
            'installedAt' => '2026-10-15T10:00:00Z',
            'name' => 'example-plugin',
            'operationId' => 'operation-1',
            'source' => [
                'bundleDigest' => 'sha256:bundle',
                'catalogRevisionId' => 'revision-1',
                'descriptorDigest' => 'sha256:descriptor',
                'repository' => 'owner/repo',
                'repositoryId' => '12345',
                'resourceId' => 'resource-1',
                'revision' => 'abcdef',
                'root' => 'plugins/example',
            ],
            'target' => [
                'displayLabel' => 'Example Plugin',
                'relativePath' => 'installed-plugins/example',
            ],
        ];

        $summary = PluginInstallationSummary::fromArray($data);

        expect($summary->catalogue)->toBeInstanceOf(InstallationCatalogueIdentity::class)
            ->and($summary->enabled)->toBeTrue()
            ->and($summary->installedAt)->toBe($data['installedAt'])
            ->and($summary->name)->toBe('example-plugin')
            ->and($summary->operationId)->toBe('operation-1')
            ->and($summary->source)->toBeInstanceOf(PluginInstallationSource::class)
            ->and($summary->target)->toBeInstanceOf(PluginInstallationLocation::class)
            ->and($summary->toArray())->toBe($data);
    });

    it('preserves a disabled installation with minimal catalogue details', function () {
        $data = [
            'catalogue' => ['displayName' => '', 'source' => ''],
            'enabled' => false,
            'installedAt' => '',
            'name' => '',
            'operationId' => '',
            'source' => [
                'bundleDigest' => '',
                'catalogRevisionId' => '',
                'descriptorDigest' => '',
                'repository' => '',
                'repositoryId' => '',
                'resourceId' => '',
                'revision' => '',
                'root' => '',
            ],
            'target' => ['displayLabel' => '', 'relativePath' => ''],
        ];

        $summary = PluginInstallationSummary::fromArray($data);

        expect($summary->enabled)->toBeFalse()
            ->and($summary->catalogue->description)->toBeNull()
            ->and($summary->toArray())->toBe($data);
    });
});
