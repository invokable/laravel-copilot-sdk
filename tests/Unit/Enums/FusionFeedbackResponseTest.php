<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\FusionFeedbackResponse;

it('has the upstream response values', function () {
    expect(FusionFeedbackResponse::Positive->value)->toBe('positive')
        ->and(FusionFeedbackResponse::Negative->value)->toBe('negative');
});
