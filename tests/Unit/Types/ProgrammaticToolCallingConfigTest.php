<?php

declare(strict_types=1);

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Types\ProgrammaticToolCallingConfig;

describe('ProgrammaticToolCallingConfig', function () {
    it('can be created with defaults', function () {
        $config = new ProgrammaticToolCallingConfig;

        expect($config->enabled)->toBeNull()
            ->and($config->toArray())->toBe([]);
    });

    it('can be created from array', function () {
        $config = ProgrammaticToolCallingConfig::fromArray(['enabled' => true]);

        expect($config->enabled)->toBeTrue()
            ->and($config)->toBeInstanceOf(Arrayable::class);
    });

    it('keeps explicit false values when converting to array', function () {
        $config = new ProgrammaticToolCallingConfig(enabled: false);

        expect($config->toArray())->toBe(['enabled' => false]);
    });

    it('round trips through array', function () {
        $data = ['enabled' => true];

        expect(ProgrammaticToolCallingConfig::fromArray($data)->toArray())->toBe($data);
    });
});
