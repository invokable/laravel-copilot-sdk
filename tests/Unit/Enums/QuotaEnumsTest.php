<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\M365QuotaAcquisitionStatus;
use Revolution\Copilot\Enums\QuotaCachePolicy;

it('defines quota cache policy wire values', function () {
    expect(QuotaCachePolicy::DEFAULT->value)->toBe('default')
        ->and(QuotaCachePolicy::CACHE_ONLY->value)->toBe('cacheOnly')
        ->and(QuotaCachePolicy::REFRESH->value)->toBe('refresh');
});

it('defines Microsoft 365 quota acquisition outcomes', function () {
    expect(M365QuotaAcquisitionStatus::SUCCEEDED->value)->toBe('succeeded')
        ->and(M365QuotaAcquisitionStatus::UNAVAILABLE->value)->toBe('unavailable')
        ->and(M365QuotaAcquisitionStatus::FAILED->value)->toBe('failed');
});
