<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\McpPromptMessage;
use Revolution\Copilot\Types\Rpc\McpPromptsGetResult;

describe('McpPromptsGetResult', function () {
    it('round trips messages and optional fields', function () {
        $data = [
            'messages' => [['role' => 'user', 'content' => ['type' => 'text', 'text' => 'Hello']]],
            'description' => 'A greeting',
            '_meta' => ['source' => 'server'],
            'additionalProperties' => ['extra' => true],
        ];

        $result = McpPromptsGetResult::fromArray($data);

        expect($result->messages[0])->toBeInstanceOf(McpPromptMessage::class)
            ->and($result->messages[0]->role)->toBe('user')
            ->and($result->description)->toBe('A greeting')
            ->and($result->_meta)->toBe(['source' => 'server'])
            ->and($result->additionalProperties)->toBe(['extra' => true])
            ->and($result->toArray())->toBe($data);
    });

    it('defaults to empty messages and omits null optional fields', function () {
        $result = McpPromptsGetResult::fromArray([]);

        expect($result->messages)->toBe([])
            ->and($result->description)->toBeNull()
            ->and($result->_meta)->toBeNull()
            ->and($result->additionalProperties)->toBeNull()
            ->and($result->toArray())->toBe(['messages' => []]);
    });

    it('preserves message instances during deserialization', function () {
        $message = new McpPromptMessage(role: 'assistant', content: ['type' => 'text', 'text' => 'Hello']);
        $result = McpPromptsGetResult::fromArray(['messages' => [$message]]);

        expect($result->messages[0])->toBe($message)
            ->and($result->toArray())->toBe(['messages' => [['role' => 'assistant', 'content' => ['type' => 'text', 'text' => 'Hello']]]]);
    });

    it('preserves raw message arrays and empty optional values during serialization', function () {
        $message = ['role' => 'user', 'content' => ['type' => 'text', 'text' => 'Hello']];
        $result = new McpPromptsGetResult(messages: [$message], description: '', _meta: [], additionalProperties: []);

        expect($result->toArray())->toBe([
            'messages' => [$message],
            'description' => '',
            '_meta' => [],
            'additionalProperties' => [],
        ]);
    });
});
