<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\CatalogTrustEligibility;
use Revolution\Copilot\Enums\CatalogTrustSource;
use Revolution\Copilot\Types\Rpc\CatalogTrustSnapshotMalformed;

describe('CatalogTrustSnapshotMalformed', function () {
    it('round-trips a malformed trust snapshot', function () {
        $data = [
            'schemaVersion' => 'v1',
            'status' => 'malformed',
            'eligibility' => 'unknown',
            'provenance' => [
                'source' => 'agent-finder',
                'observedAt' => '2024-01-01T00:00:00Z',
            ],
        ];

        $snapshot = CatalogTrustSnapshotMalformed::fromArray($data);

        expect($snapshot->eligibility)->toBe(CatalogTrustEligibility::Unknown)
            ->and($snapshot->provenance->source)->toBe(CatalogTrustSource::AgentFinder)
            ->and($snapshot->toArray())->toBe($data);
    });

    it('sets the discriminator when only required fields are provided', function () {
        $snapshot = CatalogTrustSnapshotMalformed::fromArray([
            'eligibility' => 'hidden',
            'provenance' => ['source' => 'agent-finder', 'observedAt' => '2024-01-01T00:00:00Z'],
        ]);

        expect($snapshot->schemaVersion)->toBe('v1')
            ->and($snapshot->status)->toBe('malformed')
            ->and($snapshot->eligibility)->toBe(CatalogTrustEligibility::Hidden);
    });

    it('rejects an invalid eligibility', function () {
        expect(fn () => CatalogTrustSnapshotMalformed::fromArray([
            'eligibility' => 'invalid',
            'provenance' => ['source' => 'agent-finder', 'observedAt' => '2024-01-01T00:00:00Z'],
        ]))->toThrow(ValueError::class);
    });

    it('rejects an invalid provenance source', function () {
        expect(fn () => CatalogTrustSnapshotMalformed::fromArray([
            'eligibility' => 'unknown',
            'provenance' => ['source' => 'invalid', 'observedAt' => '2024-01-01T00:00:00Z'],
        ]))->toThrow(ValueError::class);
    });
});
