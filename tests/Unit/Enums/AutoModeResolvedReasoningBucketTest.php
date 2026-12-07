<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\AutoModeResolvedReasoningBucket;

describe('AutoModeResolvedReasoningBucket', function () {
    it('has correct values', function () {
        expect(AutoModeResolvedReasoningBucket::Low->value)->toBe('low')
            ->and(AutoModeResolvedReasoningBucket::Medium->value)->toBe('medium')
            ->and(AutoModeResolvedReasoningBucket::High->value)->toBe('high');
    });

    it('can be created from value', function () {
        expect(AutoModeResolvedReasoningBucket::from('high'))->toBe(AutoModeResolvedReasoningBucket::High);
    });
});
