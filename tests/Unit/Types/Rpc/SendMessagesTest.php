<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\SendMessageLifetime;
use Revolution\Copilot\Enums\SendMessagePosition;
use Revolution\Copilot\Enums\SendMessageRole;
use Revolution\Copilot\Types\Rpc\JsonSchemaResponseFormat;
use Revolution\Copilot\Types\Rpc\ResponseFormat;
use Revolution\Copilot\Types\Rpc\SendMessageItem;
use Revolution\Copilot\Types\Rpc\SendMessagesRequest;
use Revolution\Copilot\Types\Rpc\SendMessagesResult;

describe('SendMessageItem', function () {
    it('can be created with prompt only', function () {
        $item = new SendMessageItem(prompt: 'Hello');

        expect($item->prompt)->toBe('Hello')
            ->and($item->displayPrompt)->toBeNull()
            ->and($item->attachments)->toBeNull()
            ->and($item->requiredTool)->toBeNull()
            ->and($item->role)->toBeNull()
            ->and($item->lifetime)->toBeNull()
            ->and($item->position)->toBeNull();
    });

    it('can be created from array', function () {
        $item = SendMessageItem::fromArray([
            'prompt' => 'Tell me something',
            'displayPrompt' => 'Show this',
            'requiredTool' => 'my_tool',
        ]);

        expect($item->prompt)->toBe('Tell me something')
            ->and($item->displayPrompt)->toBe('Show this')
            ->and($item->requiredTool)->toBe('my_tool');
    });

    it('converts to array excluding nulls', function () {
        $item = new SendMessageItem(prompt: 'Hi');

        expect($item->toArray())->toBe(['prompt' => 'Hi'])
            ->and(SendMessageItem::fromArray(['prompt' => 'Hi'])->toArray())->toBe(['prompt' => 'Hi'])
            ->and(SendMessageItem::fromArray(['prompt' => 'Hi', 'role' => null, 'lifetime' => null])->toArray())
            ->toBe(['prompt' => 'Hi']);
    });

    it('round trips roles and lifetimes with existing fields', function (SendMessageRole $role, SendMessageLifetime $lifetime) {
        $data = [
            'prompt' => 'Instructions',
            'displayPrompt' => 'Display',
            'attachments' => [['type' => 'file', 'path' => '/tmp/example']],
            'requiredTool' => 'tool',
            'role' => $role->value,
            'lifetime' => $lifetime->value,
        ];
        $item = SendMessageItem::fromArray($data);

        expect($item->role)->toBe($role)
            ->and($item->lifetime)->toBe($lifetime)
            ->and($item->toArray())->toBe($data);
    })->with([
        [SendMessageRole::User, SendMessageLifetime::Session],
        [SendMessageRole::System, SendMessageLifetime::Turn],
        [SendMessageRole::Developer, SendMessageLifetime::Turn],
    ]);

    it('preserves unknown role and lifetime strings', function () {
        $data = ['prompt' => 'Hi', 'role' => 'future-role', 'lifetime' => 'future-lifetime'];
        $item = SendMessageItem::fromArray($data);

        expect($item->role)->toBe('future-role')
            ->and($item->lifetime)->toBe('future-lifetime')
            ->and($item->toArray())->toBe($data);
    });

    it('round trips positions', function (SendMessagePosition $position) {
        $data = ['prompt' => 'Instructions', 'position' => $position->value];
        $item = SendMessageItem::fromArray($data);

        expect($item->position)->toBe($position)
            ->and($item->toArray())->toBe($data);
    })->with([
        SendMessagePosition::Start,
        SendMessagePosition::End,
    ]);

    it('omits an unset position and preserves unknown position strings', function () {
        $data = ['prompt' => 'Instructions', 'position' => 'future-position'];

        expect((new SendMessageItem(prompt: 'Instructions'))->toArray())->toBe(['prompt' => 'Instructions'])
            ->and(SendMessageItem::fromArray($data)->position)->toBe('future-position')
            ->and(SendMessageItem::fromArray($data)->toArray())->toBe($data);
    });

    it('preserves existing positional arguments', function () {
        $item = new SendMessageItem('Hi', 'Display', [], 'tool');

        expect($item->toArray())->toBe([
            'prompt' => 'Hi', 'displayPrompt' => 'Display', 'attachments' => [], 'requiredTool' => 'tool',
        ]);
    });
});

describe('SendMessagesRequest', function () {
    it('can be created from array with messages', function () {
        $request = SendMessagesRequest::fromArray([
            'messages' => [
                ['prompt' => 'Hello'],
                ['prompt' => 'World'],
            ],
        ]);

        expect($request->messages)->toHaveCount(2)
            ->and($request->messages[0])->toBeInstanceOf(SendMessageItem::class)
            ->and($request->messages[0]->prompt)->toBe('Hello')
            ->and($request->mode)->toBeNull();
    });

    it('can be created with all options', function () {
        $request = new SendMessagesRequest(
            messages: [new SendMessageItem(prompt: 'Hi')],
            mode: 'immediate',
            prepend: true,
            wait: true,
        );

        expect($request->mode)->toBe('immediate')
            ->and($request->prepend)->toBeTrue()
            ->and($request->wait)->toBeTrue();
    });

    it('converts to array excluding nulls', function () {
        $request = new SendMessagesRequest(
            messages: [new SendMessageItem(prompt: 'Hi')],
        );

        expect($request->toArray())->toBe([
            'messages' => [['prompt' => 'Hi']],
        ]);
    });

    it('can be created with a responseFormat', function () {
        $request = SendMessagesRequest::fromArray([
            'messages' => [['prompt' => 'Hi']],
            'responseFormat' => [
                'jsonSchema' => ['name' => 'my_schema', 'schema' => ['type' => 'object']],
            ],
        ]);

        expect($request->responseFormat)->toBeInstanceOf(ResponseFormat::class);
    });

    it('converts responseFormat to array', function () {
        $request = new SendMessagesRequest(
            messages: [new SendMessageItem(prompt: 'Hi')],
            responseFormat: new ResponseFormat(
                jsonSchema: new JsonSchemaResponseFormat(name: 'n', schema: []),
            ),
        );

        expect($request->toArray()['responseFormat'])->toBe([
            'jsonSchema' => ['name' => 'n', 'schema' => []],
            'type' => 'json_schema',
        ]);
    });
});

describe('SendMessagesResult', function () {
    it('can be created from array', function () {
        $result = SendMessagesResult::fromArray([
            'messageIds' => ['id1', 'id2'],
        ]);

        expect($result->messageIds)->toBe(['id1', 'id2']);
    });

    it('handles empty messageIds', function () {
        $result = SendMessagesResult::fromArray(['messageIds' => []]);

        expect($result->messageIds)->toBeEmpty();
    });

    it('converts to array', function () {
        $result = new SendMessagesResult(messageIds: ['abc']);

        expect($result->toArray())->toBe(['messageIds' => ['abc']]);
    });
});
