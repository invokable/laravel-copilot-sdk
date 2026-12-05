<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\CanvasList;
use Revolution\Copilot\Types\Rpc\DiscoveredCanvas;

describe('CanvasList', function () {
    it('converts canvas arrays to discovered canvas instances', function () {
        $canvas = [
            'canvasId' => 'canvas-123',
            'description' => 'A test canvas',
            'displayName' => 'Test Canvas',
            'extensionId' => 'ext-456',
        ];

        $list = CanvasList::fromArray(['canvases' => [$canvas]]);

        expect($list->canvases)->toHaveCount(1)
            ->and($list->canvases[0])->toBeInstanceOf(DiscoveredCanvas::class)
            ->and($list->canvases[0]->canvasId)->toBe('canvas-123')
            ->and($list->toArray())->toBe(['canvases' => [$canvas]]);
    });

    it('preserves discovered canvas instances', function () {
        $canvas = DiscoveredCanvas::fromArray([
            'canvasId' => 'canvas-123',
            'description' => 'A test canvas',
            'displayName' => 'Test Canvas',
            'extensionId' => 'ext-456',
        ]);

        $list = CanvasList::fromArray(['canvases' => [$canvas]]);

        expect($list->canvases[0])->toBe($canvas)
            ->and($list->toArray())->toBe(['canvases' => [$canvas->toArray()]]);
    });

    it('converts raw canvas arrays when serializing', function () {
        $canvas = [
            'canvasId' => 'canvas-123',
            'description' => 'A test canvas',
            'displayName' => 'Test Canvas',
            'extensionId' => 'ext-456',
        ];

        expect((new CanvasList(canvases: [$canvas]))->toArray())->toBe(['canvases' => [$canvas]]);
    });

    it('defaults to an empty canvas list', function () {
        $list = CanvasList::fromArray([]);

        expect($list->canvases)->toBe([])
            ->and($list->toArray())->toBe(['canvases' => []]);
    });
});
