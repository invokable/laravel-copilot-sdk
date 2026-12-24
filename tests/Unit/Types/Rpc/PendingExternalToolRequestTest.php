<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\PendingExternalToolRequest;

describe('PendingExternalToolRequest', function () {
    it('roundtrips all fields', function () {
        $data = [
            'requestId' => 'request-1',
            'toolCallId' => 'call-1',
            'toolName' => 'lookup',
            'providerId' => 'provider-1',
            'agentId' => 'agent-1',
            'arguments' => ['query' => 'Laravel'],
        ];

        $request = PendingExternalToolRequest::fromArray($data);

        expect($request->requestId)->toBe('request-1')
            ->and($request->toolCallId)->toBe('call-1')
            ->and($request->toolName)->toBe('lookup')
            ->and($request->providerId)->toBe('provider-1')
            ->and($request->agentId)->toBe('agent-1')
            ->and($request->arguments)->toBe(['query' => 'Laravel'])
            ->and($request->toArray())->toBe($data);
    });

    it('defaults missing fields and omits optional values', function () {
        $request = PendingExternalToolRequest::fromArray([]);

        expect($request->arguments)->toBeNull()
            ->and($request->providerId)->toBeNull()
            ->and($request->agentId)->toBeNull()
            ->and($request->toArray())->toBe([
                'requestId' => '',
                'toolCallId' => '',
                'toolName' => '',
            ]);
    });

    it('preserves explicitly null arguments', function () {
        $request = PendingExternalToolRequest::fromArray(['arguments' => null]);

        expect($request->toArray())->toBe([
            'requestId' => '',
            'toolCallId' => '',
            'toolName' => '',
            'arguments' => null,
        ]);
    });

    it('serializes non-null arguments passed directly to the constructor', function () {
        $request = new PendingExternalToolRequest('request-1', 'call-1', 'lookup', false);

        expect($request->toArray())->toBe([
            'requestId' => 'request-1',
            'toolCallId' => 'call-1',
            'toolName' => 'lookup',
            'arguments' => false,
        ]);
    });
});
