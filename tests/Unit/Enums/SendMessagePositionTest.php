<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\SendMessagePosition;

describe('SendMessagePosition', function () {
    it('has the expected values and can be created from strings', function () {
        expect(SendMessagePosition::Start->value)->toBe('start')
            ->and(SendMessagePosition::End->value)->toBe('end')
            ->and(SendMessagePosition::from('start'))->toBe(SendMessagePosition::Start)
            ->and(SendMessagePosition::from('end'))->toBe(SendMessagePosition::End);
    });
});
