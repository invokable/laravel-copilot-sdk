<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\CanvasProviderInvokeActionRequest;

describe('CanvasProviderInvokeActionRequest', function () {
    it('roundtrips all fields', function () {
        $data = [
            'sessionId' => 'session-123',
            'extensionId' => 'extension-123',
            'canvasId' => 'canvas-123',
            'instanceId' => 'instance-123',
            'actionName' => 'update',
            'input' => ['value' => 'example'],
            'host' => ['name' => 'host'],
            'session' => ['name' => 'session'],
        ];

        $request = CanvasProviderInvokeActionRequest::fromArray($data);

        expect($request->sessionId)->toBe('session-123')
            ->and($request->extensionId)->toBe('extension-123')
            ->and($request->canvasId)->toBe('canvas-123')
            ->and($request->instanceId)->toBe('instance-123')
            ->and($request->actionName)->toBe('update')
            ->and($request->input)->toBe(['value' => 'example'])
            ->and($request->host)->toBe(['name' => 'host'])
            ->and($request->session)->toBe(['name' => 'session'])
            ->and($request->toArray())->toBe($data);
    });

    it('omits missing or null optional fields', function () {
        $required = [
            'sessionId' => 'session-123',
            'extensionId' => 'extension-123',
            'canvasId' => 'canvas-123',
            'instanceId' => 'instance-123',
            'actionName' => 'refresh',
        ];

        foreach ([$required, $required + ['input' => null, 'host' => null, 'session' => null]] as $data) {
            $request = CanvasProviderInvokeActionRequest::fromArray($data);

            expect($request->input)->toBeNull()
                ->and($request->host)->toBeNull()
                ->and($request->session)->toBeNull()
                ->and($request->toArray())->toBe($required);
        }
    });

    it('preserves false input and empty context arrays', function () {
        $data = [
            'sessionId' => 'session-123',
            'extensionId' => 'extension-123',
            'canvasId' => 'canvas-123',
            'instanceId' => 'instance-123',
            'actionName' => 'update',
            'input' => false,
            'host' => [],
            'session' => [],
        ];

        expect(CanvasProviderInvokeActionRequest::fromArray($data)->toArray())->toBe($data);
    });
});
