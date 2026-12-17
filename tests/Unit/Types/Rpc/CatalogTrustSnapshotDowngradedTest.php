<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\CatalogTrustEligibility;
use Revolution\Copilot\Enums\CatalogTrustSource;
use Revolution\Copilot\Types\Rpc\CatalogTrustSnapshotDowngraded;

describe('CatalogTrustSnapshotDowngraded', function () {
    it('round-trips a downgraded trust snapshot', function () {
        $data = [
            'schemaVersion' => 'v1',
            'status' => 'downgraded',
            'eligibility' => 'hidden',
            'provenance' => [
                'source' => 'agent-finder',
                'observedAt' => '2024-01-01T00:00:00Z',
            ],
        ];

        $snapshot = CatalogTrustSnapshotDowngraded::fromArray($data);

        expect($snapshot->eligibility)->toBe(CatalogTrustEligibility::Hidden)
            ->and($snapshot->provenance->source)->toBe(CatalogTrustSource::AgentFinder)
            ->and($snapshot->toArray())->toBe($data);
    });

    it('sets the discriminator when only required fields are provided', function () {
        $snapshot = CatalogTrustSnapshotDowngraded::fromArray([
            'eligibility' => 'unknown',
            'provenance' => ['source' => 'agent-finder', 'observedAt' => '2024-01-01T00:00:00Z'],
        ]);

        expect($snapshot->schemaVersion)->toBe('v1')
            ->and($snapshot->status)->toBe('downgraded')
            ->and($snapshot->eligibility)->toBe(CatalogTrustEligibility::Unknown);
    });

    it('rejects an invalid eligibility', function () {
        expect(fn () => CatalogTrustSnapshotDowngraded::fromArray([
            'eligibility' => 'invalid',
            'provenance' => ['source' => 'agent-finder', 'observedAt' => '2024-01-01T00:00:00Z'],
        ]))->toThrow(ValueError::class);
    });
});
