<?php

declare(strict_types=1);

use Illuminate\Contracts\JsonSchema\JsonSchema as JsonSchemaContract;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Providers\TextProvider;
use Laravel\Ai\Contracts\Tool as LaravelTool;
use Laravel\Ai\Gateway\StepContext;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\ToolResultMessage;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\Data\ToolCall as LaravelToolCall;
use Laravel\Ai\Responses\Data\ToolResult;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolCall as ToolCallEvent;
use Laravel\Ai\Tools\Request;
use Revolution\Copilot\Ai\CopilotGateway;
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Contracts\Factory;
use Revolution\Copilot\CopilotManager;
use Revolution\Copilot\Enums\CopilotClientMode;
use Revolution\Copilot\Enums\SessionEventType;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\SessionEvent;

final class AiGatewayTestTool implements LaravelTool
{
    public function name(): string
    {
        return 'lookup';
    }

    public function description(): string
    {
        return 'Looks something up.';
    }

    public function handle(Request $request): string
    {
        return 'handled';
    }

    public function schema(JsonSchemaContract $schema): array
    {
        return [
            'query' => $schema->string()->required(),
        ];
    }
}

function gatewayProvider(): TextProvider
{
    $provider = Mockery::mock(TextProvider::class);
    $provider->shouldReceive('name')->andReturn('copilot');

    return $provider;
}

function gatewayEvent(SessionEventType $type, array $data): SessionEvent
{
    return new SessionEvent(
        id: 'event-'.Str::uuid(),
        timestamp: now()->toIso8601String(),
        parentId: null,
        type: $type,
        data: $data,
    );
}

describe('Copilot AI gateway', function () {
    it('uses an isolated empty-mode manager with a configurable base directory', function () {
        config([
            'copilot.mode' => 'copilot-cli',
            'copilot.url' => 'tcp://127.0.0.1:12345',
            'copilot.base_directory' => '/tmp/ai-copilot',
        ]);

        $gateway = new CopilotGateway;
        $copilot = (new ReflectionProperty($gateway, 'copilot'))->getValue($gateway);
        $config = (new ReflectionProperty(CopilotManager::class, 'config'))->getValue($copilot);

        expect($copilot)->toBeInstanceOf(CopilotManager::class)
            ->and($config['mode'])->toBe(CopilotClientMode::Empty)
            ->and($config['url'])->toBeNull()
            ->and($config['base_directory'])->toBe('/tmp/ai-copilot');

        config([
            'copilot.base_directory' => null,
            'copilot.copilot_home' => null,
        ]);
        $defaultGateway = new CopilotGateway;
        $defaultManager = (new ReflectionProperty($defaultGateway, 'copilot'))->getValue($defaultGateway);
        $defaultConfig = (new ReflectionProperty(CopilotManager::class, 'config'))->getValue($defaultManager);

        expect($defaultConfig['base_directory'])->toBe(storage_path('app/copilot'));
    });

    it('replays history, captures parallel tool calls, and reports usage', function () {
        $session = Mockery::mock(CopilotSession::class);
        $session->shouldReceive('on')
            ->once()
            ->with(SessionEventType::ASSISTANT_USAGE, Mockery::type(Closure::class))
            ->andReturnUsing(function (SessionEventType $type, Closure $handler) {
                $handler(gatewayEvent($type, ['inputTokens' => 17, 'outputTokens' => 8]));

                return fn () => null;
            });
        $session->shouldReceive('sendAndWait')->once()->andReturnUsing(function (string $prompt) {
            expect($prompt)->toContain('User: Find the item')
                ->toContain('Assistant: Searching')
                ->toContain('Assistant: (called tool lookup with {"query":"old"})')
                ->toContain('Tool result (lookup): found')
                ->toContain('User: Summarize the result');

            return gatewayEvent(SessionEventType::ASSISTANT_MESSAGE, [
                'content' => 'Found it.',
                'outputTokens' => 8,
            ]);
        });

        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('start')->once()->andReturnUsing(function ($callback, SessionConfig $config) use ($session): ?SessionEvent {
            expect($config->availableTools->toArray())->toBe(['custom:lookup'])
                ->and($config->tools)->toHaveCount(1)
                ->and($config->tools[0]['skipPermission'])->toBeTrue()
                ->and($config->tools[0]['isTerminal'])->toBeTrue()
                ->and($config->tools[0]['parameters']['properties'])->toHaveKey('query');

            ($config->tools[0]['handler'])(['query' => 'one'], ['toolCallId' => 'call-1']);
            ($config->tools[0]['handler'])(['query' => 'two'], ['toolCallId' => 'call-2']);

            return $callback($session);
        });

        $messages = [
            new UserMessage('Find the item'),
            new AssistantMessage('Searching', new Collection([
                new LaravelToolCall('old-call', 'lookup', ['query' => 'old']),
            ])),
            new ToolResultMessage(new Collection([
                new ToolResult('old-call', 'lookup', ['query' => 'old'], 'found'),
            ])),
            new UserMessage('Summarize the result'),
        ];

        $response = (new CopilotGateway($factory))->generateTextStep(
            gatewayProvider(),
            'gpt-6-luna',
            'Be concise.',
            $messages,
            [new AiGatewayTestTool],
            null,
            null,
            30,
            new StepContext,
        );

        expect($response->text)->toBe('Found it.')
            ->and($response->finishReason)->toBe(FinishReason::ToolCalls)
            ->and($response->usage->inputTokens)->toBe(17)
            ->and($response->usage->outputTokens)->toBe(8)
            ->and($response->toolCalls)->toHaveCount(2)
            ->and($response->toolCalls[0]->id)->toBe('call-1')
            ->and($response->toolCalls[1]->arguments)->toBe(['query' => 'two']);
    });

    it('streams text and captured tool calls with an empty available-tools list when no tools are supplied', function () {
        $session = Mockery::mock(CopilotSession::class);
        $session->shouldReceive('sendAndStream')
            ->once()
            ->with('Hello', null, null, null, null, null)
            ->andReturn([
                gatewayEvent(SessionEventType::ASSISTANT_MESSAGE_DELTA, ['deltaContent' => 'Hel']),
                gatewayEvent(SessionEventType::ASSISTANT_USAGE, ['inputTokens' => 12, 'outputTokens' => 2]),
                gatewayEvent(SessionEventType::ASSISTANT_MESSAGE_DELTA, ['deltaContent' => 'lo']),
            ]);

        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('stream')->once()->andReturnUsing(function ($callback, SessionConfig $config) use ($session): Generator {
            expect($config->availableTools->toArray())->toBe([])
                ->and($config->tools)->toBe([]);

            return $callback($session);
        });

        $stream = (new CopilotGateway($factory))->generateStreamStep(
            'invocation-id',
            gatewayProvider(),
            'gpt-6-luna',
            null,
            [new UserMessage('Hello')],
            [],
            null,
            null,
            null,
            new StepContext,
        );

        $events = iterator_to_array($stream);
        $response = $stream->getReturn();

        expect($events)->toHaveCount(2)
            ->and($events[0])->toBeInstanceOf(TextDelta::class)
            ->and($events[0]->messageId)->toBe($events[1]->messageId)
            ->and($response->text)->toBe('Hello')
            ->and($response->usage->inputTokens)->toBe(12)
            ->and($response->usage->outputTokens)->toBe(2);
    });

    it('streams calls captured from custom Laravel tools', function () {
        $session = Mockery::mock(CopilotSession::class);
        $session->shouldReceive('sendAndStream')
            ->once()
            ->with('Search', null, null, null, null, null)
            ->andReturn([
                gatewayEvent(SessionEventType::SESSION_IDLE, []),
            ]);

        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('stream')->once()->andReturnUsing(function ($callback, SessionConfig $config) use ($session): Generator {
            expect($config->availableTools->toArray())->toBe(['custom:lookup']);
            ($config->tools[0]['handler'])(['query' => 'value'], ['toolCallId' => 'stream-call']);

            return $callback($session);
        });

        $stream = (new CopilotGateway($factory))->generateStreamStep(
            'invocation-id',
            gatewayProvider(),
            'gpt-6-luna',
            null,
            [new UserMessage('Search')],
            [new AiGatewayTestTool],
            null,
            null,
            null,
            new StepContext,
        );

        $events = iterator_to_array($stream);
        $response = $stream->getReturn();

        expect($events)->toHaveCount(1)
            ->and($events[0])->toBeInstanceOf(ToolCallEvent::class)
            ->and($events[0]->toolCall->id)->toBe('stream-call')
            ->and($response->finishReason)->toBe(FinishReason::ToolCalls)
            ->and($response->toolCalls)->toHaveCount(1);
    });
});
