<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\McpPrompt;
use Revolution\Copilot\Types\Rpc\McpPromptsListResult;

describe('McpPromptsListResult', function () {
    it('round trips a page of prompts and optional fields', function () {
        $data = [
            'prompts' => [['name' => 'summarize', 'description' => 'Summarize a document']],
            'nextCursor' => 'next-page',
            '_meta' => ['source' => 'server'],
            'additionalProperties' => ['extra' => true],
        ];

        $result = McpPromptsListResult::fromArray($data);

        expect($result->prompts[0])->toBeInstanceOf(McpPrompt::class)
            ->and($result->prompts[0]->name)->toBe('summarize')
            ->and($result->nextCursor)->toBe('next-page')
            ->and($result->_meta)->toBe(['source' => 'server'])
            ->and($result->additionalProperties)->toBe(['extra' => true])
            ->and($result->toArray())->toBe($data);
    });

    it('defaults to an empty page and omits null optional fields', function () {
        $result = McpPromptsListResult::fromArray([]);

        expect($result->prompts)->toBe([])
            ->and($result->nextCursor)->toBeNull()
            ->and($result->_meta)->toBeNull()
            ->and($result->additionalProperties)->toBeNull()
            ->and($result->toArray())->toBe(['prompts' => []]);
    });

    it('preserves prompt instances during deserialization', function () {
        $prompt = new McpPrompt(name: 'summarize');

        $result = McpPromptsListResult::fromArray(['prompts' => [$prompt]]);

        expect($result->prompts[0])->toBe($prompt)
            ->and($result->toArray())->toBe(['prompts' => [['name' => 'summarize']]]);
    });

    it('preserves raw prompt arrays and empty optional values during serialization', function () {
        $prompt = ['name' => 'summarize'];
        $result = new McpPromptsListResult(
            prompts: [$prompt],
            nextCursor: '',
            _meta: [],
            additionalProperties: [],
        );

        expect($result->toArray())->toBe([
            'prompts' => [$prompt],
            'nextCursor' => '',
            '_meta' => [],
            'additionalProperties' => [],
        ]);
    });
});
