<?php

declare(strict_types=1);

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Types\Tool;
use Revolution\Copilot\Types\ToolNamespace;
use Revolution\Copilot\Types\ToolTargetArguments;
use Revolution\Copilot\Types\ToolTargetBinding;

describe('Tool', function () {
    it('can be created from array', function () {
        $handler = fn () => 'result';

        $tool = Tool::fromArray([
            'name' => 'test_tool',
            'description' => 'A test tool',
            'parameters' => ['type' => 'object', 'properties' => []],
            'handler' => $handler,
        ]);

        expect($tool->name)->toBe('test_tool')
            ->and($tool->description)->toBe('A test tool')
            ->and($tool->parameters)->toBe(['type' => 'object', 'properties' => []])
            ->and($tool->handler)->toBe($handler);
    });

    it('can be created from array with minimal fields', function () {
        $handler = fn () => null;

        $tool = Tool::fromArray([
            'name' => 'simple_tool',
            'handler' => $handler,
        ]);

        expect($tool->name)->toBe('simple_tool')
            ->and($tool->description)->toBeNull()
            ->and($tool->parameters)->toBeNull()
            ->and($tool->handler)->toBe($handler)
            ->and($tool->overridesBuiltInTool)->toBeFalse();
    });

    it('can define a tool statically', function () {
        $handler = fn (string $message) => "Echo: $message";

        $toolArray = Tool::define(
            name: 'echo',
            description: 'Echoes a message',
            parameters: [
                'type' => 'object',
                'properties' => [
                    'message' => ['type' => 'string'],
                ],
                'required' => ['message'],
            ],
            handler: $handler,
        );

        expect($toolArray)->toBeArray()
            ->and($toolArray['name'])->toBe('echo')
            ->and($toolArray['description'])->toBe('Echoes a message')
            ->and($toolArray['parameters'])->toBe([
                'type' => 'object',
                'properties' => [
                    'message' => ['type' => 'string'],
                ],
                'required' => ['message'],
            ])
            ->and($toolArray['handler'])->toBe($handler);
    });

    it('can convert to array', function () {
        $handler = fn () => 'test';

        $tool = new Tool(
            name: 'my_tool',
            description: 'My tool description',
            parameters: ['type' => 'object'],
            handler: $handler,
        );

        $array = $tool->toArray();

        expect($array['name'])->toBe('my_tool')
            ->and($array['description'])->toBe('My tool description')
            ->and($array['parameters'])->toBe(['type' => 'object'])
            ->and($array['handler'])->toBe($handler);
    });

    it('includes null values in toArray', function () {
        $handler = fn () => null;

        $tool = new Tool(
            name: 'minimal_tool',
            description: null,
            parameters: null,
            handler: $handler,
        );

        $array = $tool->toArray();

        expect($array)->toHaveKey('description')
            ->and($array['description'])->toBeNull()
            ->and($array)->toHaveKey('parameters')
            ->and($array['parameters'])->toBeNull()
            ->and($array)->not->toHaveKey('overridesBuiltInTool')
            ->and($array)->not->toHaveKey('namespace');
    });

    it('includes overridesBuiltInTool in toArray when true', function () {
        $handler = fn () => null;

        $tool = new Tool(
            name: 'override_tool',
            description: null,
            parameters: null,
            handler: $handler,
            overridesBuiltInTool: true,
        );

        $array = $tool->toArray();

        expect($array)->toHaveKey('overridesBuiltInTool')
            ->and($array['overridesBuiltInTool'])->toBeTrue();
    });

    it('omits overridesBuiltInTool from toArray when false', function () {
        $handler = fn () => null;

        $tool = new Tool(
            name: 'normal_tool',
            description: null,
            parameters: null,
            handler: $handler,
            overridesBuiltInTool: false,
        );

        expect($tool->toArray())->not->toHaveKey('overridesBuiltInTool');
    });

    it('can define a tool with overridesBuiltInTool', function () {
        $handler = fn () => null;

        $toolArray = Tool::define(
            name: 'edit_file',
            description: 'Custom file editor',
            parameters: null,
            handler: $handler,
            overridesBuiltInTool: true,
        );

        expect($toolArray)->toHaveKey('overridesBuiltInTool')
            ->and($toolArray['overridesBuiltInTool'])->toBeTrue();
    });

    it('can create from array with overridesBuiltInTool', function () {
        $handler = fn () => null;

        $tool = Tool::fromArray([
            'name' => 'edit_file',
            'handler' => $handler,
            'overridesBuiltInTool' => true,
        ]);

        expect($tool->overridesBuiltInTool)->toBeTrue();
    });

    it('handler can be executed', function () {
        $tool = new Tool(
            name: 'add',
            description: 'Adds two numbers',
            parameters: null,
            handler: fn (int $a, int $b) => $a + $b,
        );

        $result = ($tool->handler)(2, 3);

        expect($result)->toBe(5);
    });

    it('implements Arrayable interface', function () {
        $tool = new Tool(
            name: 'test',
            description: null,
            parameters: null,
            handler: fn () => null,
        );

        expect($tool)->toBeInstanceOf(Arrayable::class);
    });

    it('supports terminal tools', function () {
        $tool = Tool::define(
            name: 'finish',
            description: 'Ends the current turn.',
            parameters: null,
            isTerminal: true,
        );

        expect($tool['isTerminal'])->toBeTrue()
            ->and(Tool::fromArray($tool)->isTerminal)->toBeTrue();
    });

    it('serializes title and idempotent metadata', function () {
        $tool = Tool::define(
            name: 'lookup_fact',
            description: 'Looks up a fact.',
            parameters: null,
            title: 'Fact lookup',
            idempotent: true,
        );

        expect($tool['title'])->toBe('Fact lookup')
            ->and($tool['idempotent'])->toBeTrue()
            ->and(Tool::fromArray($tool)->title)->toBe('Fact lookup')
            ->and(Tool::fromArray($tool)->idempotent)->toBeTrue();
    });

    it('omits unset title and false idempotent metadata', function () {
        $tool = Tool::define(
            name: 'lookup_fact',
            description: 'Looks up a fact.',
            parameters: null,
        );

        expect($tool)->not->toHaveKey('title')
            ->and($tool)->not->toHaveKey('idempotent');
    });

    it('can be created without a handler for declaration-only tools', function () {
        $tool = new Tool(
            name: 'declaration_tool',
            description: 'A declaration-only tool',
            parameters: ['type' => 'object'],
        );

        expect($tool->handler)->toBeNull();
    });

    it('can be created from array without handler', function () {
        $tool = Tool::fromArray([
            'name' => 'declaration_tool',
            'description' => 'A declaration-only tool',
        ]);

        expect($tool->name)->toBe('declaration_tool')
            ->and($tool->handler)->toBeNull();
    });

    it('can define a declaration-only tool', function () {
        $toolArray = Tool::define(
            name: 'read_only_tool',
            description: 'Exposed without a handler',
            parameters: null,
        );

        expect($toolArray['name'])->toBe('read_only_tool')
            ->and($toolArray['handler'])->toBeNull();
    });

    it('serializes an optional tool namespace without changing the tool name', function () {
        $tool = Tool::define(
            name: 'lookup_fruit',
            description: 'Looks up fruit.',
            parameters: null,
            namespace: new ToolNamespace('fruit', 'Fruit lookups'),
        );

        expect($tool['name'])->toBe('lookup_fruit')
            ->and($tool['namespace'])->toBe(['name' => 'fruit', 'description' => 'Fruit lookups'])
            ->and(Tool::fromArray($tool)->namespace)->toBeInstanceOf(ToolNamespace::class);
    });

    it('round trips tool exposure, override and target binding options', function () {
        $binding = ['target' => 'pullRequest', 'arguments' => ['repository' => 'repo', 'number' => 'pr']];
        $defined = Tool::define(
            name: 'review',
            description: null,
            parameters: null,
            onlyOverridesBuiltInTool: true,
            exposure: 'explicit',
            targetBinding: new ToolTargetBinding('pullRequest', new ToolTargetArguments('repo', 'pr')),
        );

        expect($defined)->toHaveKey('onlyOverridesBuiltInTool', true)
            ->and($defined)->toHaveKey('exposure', 'explicit')
            ->and($defined)->toHaveKey('targetBinding', $binding)
            ->and(Tool::fromArray($defined)->toArray())->toBe($defined)
            ->and(Tool::fromArray($defined)->targetBinding)->toBeInstanceOf(ToolTargetBinding::class)
            ->and(ToolTargetBinding::fromArray($binding)->toArray())->toBe($binding)
            ->and(ToolTargetBinding::fromArray(['target' => 'pullRequest'])->toArray())->toBe(['target' => 'pullRequest'])
            ->and(ToolTargetArguments::fromArray(['number' => 'pr'])->toArray())->toBe(['number' => 'pr']);
    });

    it('omits unspecified tool options and accepts an array binding', function () {
        $default = Tool::define('review', null, null);
        $binding = ['target' => 'pullRequest', 'arguments' => ['number' => 'pr']];
        $tool = Tool::fromArray(['name' => 'review', 'targetBinding' => $binding, 'exposure' => 'automatic']);

        expect($default)->not->toHaveKeys(['onlyOverridesBuiltInTool', 'exposure', 'targetBinding'])
            ->and($tool->toArray()['targetBinding'])->toBe($binding)
            ->and($tool->toArray()['exposure'])->toBe('automatic')
            ->and(Tool::define('review', null, null, targetBinding: $binding)['targetBinding'])->toBe($binding);
    });
});
