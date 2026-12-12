<?php

declare(strict_types=1);

use Revolution\Copilot\Types\ModelWarningText;

describe('ModelWarningText', function () {
    it('can be created from array with data retention', function () {
        $warning = ModelWarningText::fromArray(['dataRetention' => 'Data is retained for 30 days.']);

        expect($warning->dataRetention)->toBe('Data is retained for 30 days.');
    });

    it('defaults data retention to null from empty array', function () {
        $warning = ModelWarningText::fromArray([]);

        expect($warning->dataRetention)->toBeNull();
    });

    it('converts to array with data retention', function () {
        $warning = new ModelWarningText(dataRetention: 'Data is retained for 30 days.');

        expect($warning->toArray())->toBe(['dataRetention' => 'Data is retained for 30 days.']);
    });

    it('filters null values from array', function () {
        $warning = new ModelWarningText;

        expect($warning->toArray())->toBe([]);
    });
});
