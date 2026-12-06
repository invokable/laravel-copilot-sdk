<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\CanvasListOpenResult;
use Revolution\Copilot\Types\Rpc\OpenCanvasInstance;

describe('CanvasListOpenResult', function () {
    it('converts canvas arrays to open canvas instances', function () {
        $canvas = [
            'canvasId' => 'canvas-123',
            'extensionId' => 'ext-456',
            'instanceId' => 'instance-789',
        ];

        $result = CanvasListOpenResult::fromArray(['openCanvases' => [$canvas]]);

        expect($result->openCanvases)->toHaveCount(1)
            ->and($result->openCanvases[0])->toBeInstanceOf(OpenCanvasInstance::class)
            ->and($result->openCanvases[0]->canvasId)->toBe('canvas-123')
            ->and($result->toArray())->toBe(['openCanvases' => [$canvas]]);
    });

    it('preserves open canvas instances', function () {
        $canvas = OpenCanvasInstance::fromArray([
            'canvasId' => 'canvas-123',
            'extensionId' => 'ext-456',
            'instanceId' => 'instance-789',
        ]);

        $result = CanvasListOpenResult::fromArray(['openCanvases' => [$canvas]]);

        expect($result->openCanvases[0])->toBe($canvas)
            ->and($result->toArray())->toBe(['openCanvases' => [$canvas->toArray()]]);
    });

    it('converts raw canvas arrays when serializing', function () {
        $canvas = [
            'canvasId' => 'canvas-123',
            'extensionId' => 'ext-456',
            'instanceId' => 'instance-789',
        ];

        expect((new CanvasListOpenResult(openCanvases: [$canvas]))->toArray())
            ->toBe(['openCanvases' => [$canvas]]);
    });

    it('defaults to an empty canvas list', function () {
        $result = CanvasListOpenResult::fromArray([]);

        expect($result->openCanvases)->toBe([])
            ->and($result->toArray())->toBe(['openCanvases' => []]);
    });
});
