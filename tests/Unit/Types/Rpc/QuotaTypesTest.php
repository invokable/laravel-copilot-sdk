<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\M365QuotaAcquisitionStatus;
use Revolution\Copilot\Types\Rpc\CopilotQuotaSnapshot;
use Revolution\Copilot\Types\Rpc\M365QuotaSnapshot;
use Revolution\Copilot\Types\Rpc\Quota;
use Revolution\Copilot\Types\Rpc\QuotaDetails;
use Revolution\Copilot\Types\Rpc\QuotaMeter;

it('round trips an empty quota and a meter with an unknown remaining percentage', function () {
    $quota = Quota::fromArray([
        'meters' => [
            [
                'id' => 'premium_interactions',
                'percentRemaining' => null,
                'unlimited' => false,
            ],
        ],
    ]);

    expect(Quota::fromArray(['meters' => []])->toArray())->toBe(['meters' => []])
        ->and($quota->meters[0])->toBeInstanceOf(QuotaMeter::class)
        ->and($quota->toArray()['meters'][0])->toHaveKey('percentRemaining', null);
});

it('serializes a directly constructed meter with a null percentage', function () {
    $meter = new QuotaMeter(id: 'premium_interactions', percentRemaining: null, unlimited: false);

    expect($meter->toArray())->toBe([
        'id' => 'premium_interactions',
        'percentRemaining' => null,
        'unlimited' => false,
    ]);
});

it('preserves null versus omitted fields in Microsoft 365 snapshots', function () {
    $snapshot = M365QuotaSnapshot::fromArray([
        'availableQuantity' => null,
        'consumedQuantity' => 0,
        'usageState' => null,
    ]);

    expect($snapshot->toArray())->toBe([
        'availableQuantity' => null,
        'consumedQuantity' => 0,
        'usageState' => null,
    ]);
});

it('round trips known quota providers and retains unknown provider data and statuses', function () {
    $copilot = QuotaDetails::fromArray([
        'provider' => 'copilot',
        'snapshots' => [
            'chat' => [
                'entitlementRequests' => 100,
                'isUnlimitedEntitlement' => false,
                'overage' => 0,
                'overageAllowedWithExhaustedQuota' => false,
                'remainingPercentage' => 100,
                'usageAllowedWithExhaustedQuota' => false,
                'usedRequests' => 0,
            ],
        ],
    ]);
    $unknown = QuotaDetails::fromArray([
        'provider' => 'future-provider',
        'acquisitionStatus' => 'new-outcome',
        'custom' => ['preserved' => true],
        'snapshots' => ['future-meter' => null],
        'snapshot' => ['futureField' => 42],
    ]);

    expect($copilot->snapshots['chat'])->toBeInstanceOf(CopilotQuotaSnapshot::class)
        ->and($copilot->toArray()['snapshots']['chat']['usedRequests'])->toBe(0)
        ->and($unknown->acquisitionStatus)->toBe('new-outcome')
        ->and($unknown->toArray())->toBe([
            'provider' => 'future-provider',
            'acquisitionStatus' => 'new-outcome',
            'custom' => ['preserved' => true],
            'snapshots' => ['future-meter' => null],
            'snapshot' => ['futureField' => 42],
        ]);
});

it('decodes known Microsoft 365 acquisition statuses and snapshot details', function () {
    $details = QuotaDetails::fromArray([
        'provider' => 'm365',
        'providerId' => 'm365-model',
        'acquisitionStatus' => 'succeeded',
        'snapshot' => ['hasQuota' => false],
    ]);

    expect($details->acquisitionStatus)->toBe(M365QuotaAcquisitionStatus::SUCCEEDED)
        ->and($details->snapshot)->toBeInstanceOf(M365QuotaSnapshot::class)
        ->and($details->toArray()['snapshot'])->toBe(['hasQuota' => false]);
});

it('round trips arbitrary fields for unknown providers without coercing them', function () {
    $data = [
        'provider' => 'future-provider',
        'snapshots' => null,
        'providerId' => ['opaque' => false],
        'snapshot' => 'not-a-snapshot-object',
        'acquisitionStatus' => ['future' => 'status'],
        'acquisitionError' => false,
        'admission' => 17,
        'httpStatus' => ['unexpected' => true],
        'custom' => null,
    ];

    expect(QuotaDetails::fromArray($data)->toArray())->toBe($data);
});
