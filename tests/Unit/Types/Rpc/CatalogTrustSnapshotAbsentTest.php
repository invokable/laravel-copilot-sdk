<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\CatalogTrustEligibility;
use Revolution\Copilot\Enums\CatalogTrustSource;
use Revolution\Copilot\Types\Rpc\CatalogTrustSnapshotAbsent;

describe('CatalogTrustSnapshotAbsent', function () {
    it('round-trips an absent trust snapshot', function () {
        $data = [
            'schemaVersion' => 'v1',
            'status' => 'absent',
            'eligibility' => 'unknown',
            'provenance' => [
                'source' => 'agent-finder',
                'observedAt' => '2024-01-01T00:00:00Z',
            ],
        ];

        $snapshot = CatalogTrustSnapshotAbsent::fromArray($data);

        expect($snapshot->eligibility)->toBe(CatalogTrustEligibility::Unknown)
            ->and($snapshot->provenance->source)->toBe(CatalogTrustSource::AgentFinder)
            ->and($snapshot->toArray())->toBe($data);
    });

    it('rejects an invalid eligibility', function () {
        expect(fn () => CatalogTrustSnapshotAbsent::fromArray([
            'eligibility' => 'invalid',
            'provenance' => ['source' => 'agent-finder', 'observedAt' => '2024-01-01T00:00:00Z'],
        ]))->toThrow(ValueError::class);
    });
});
