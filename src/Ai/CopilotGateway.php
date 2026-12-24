<?php

declare(strict_types=1);

namespace Revolution\Copilot\Ai;

use Exception;
use Generator;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Gateway\StepTextGateway;
use Laravel\Ai\Contracts\Providers\TextProvider;
use Laravel\Ai\Contracts\Tool as LaravelTool;
use Laravel\Ai\Gateway\StepContext;
use Laravel\Ai\Gateway\StepResponse;
use Laravel\Ai\Gateway\TextGenerationOptions;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\MessageRole;
use Laravel\Ai\Messages\ToolResultMessage;
use Laravel\Ai\ObjectSchema;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Streaming\Events\StreamEvent;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolCall as ToolCallEvent;
use Laravel\Ai\Tools\ToolNameResolver;
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Contracts\Factory;
use Revolution\Copilot\CopilotManager;
use Revolution\Copilot\Enums\CopilotClientMode;
use Revolution\Copilot\Enums\SessionEventType;
use Revolution\Copilot\Support\ToolSet;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\SessionEvent;
use Revolution\Copilot\Types\SystemMessageConfig;
use Revolution\Copilot\Types\Tool;

/**
 * Laravel AI SDK Integration.
 */
class CopilotGateway implements StepTextGateway
{
    protected Factory $copilot;

    public function __construct(?Factory $copilot = null)
    {
        $config = config('copilot', []);
        $config['mode'] = CopilotClientMode::Empty;
        $config['url'] = null;
        $config['base_directory'] = $config['base_directory']
            ?? $config['copilot_home']
            ?? storage_path('app/copilot');

        $this->copilot = $copilot ?? new CopilotManager($config);
    }

    /**
     * Generate text representing the next message in a conversation.
     *
     * @param  array<string, Type>|null  $schema
     *
     * @throws Exception
     */
    public function generateTextStep(
        TextProvider $provider,
        string $model,
        ?string $instructions,
        array $messages,
        array $tools,
        ?array $schema,
        ?TextGenerationOptions $options,
        ?int $timeout,
        StepContext $stepContext,
    ): StepResponse {
        $toolCalls = [];
        $convertedTools = $this->toCopilotTools($tools, $toolCalls);
        $usage = ['inputTokens' => 0, 'outputTokens' => 0, 'reported' => false];
        $config = new SessionConfig(
            model: $model,
            systemMessage: new SystemMessageConfig(
                content: $instructions,
            ),
            tools: $convertedTools,
            availableTools: $this->availableTools($convertedTools),
        );

        $prompt = $this->formatMessages($messages);
        $response = $this->copilot->start(function (CopilotSession $session) use ($prompt, &$usage, $timeout) {
            $session->on(SessionEventType::ASSISTANT_USAGE, function (SessionEvent $event) use (&$usage): void {
                $usage['reported'] = true;
                $usage['inputTokens'] += is_int($event->data['inputTokens'] ?? null) ? $event->data['inputTokens'] : 0;
                $usage['outputTokens'] += is_int($event->data['outputTokens'] ?? null) ? $event->data['outputTokens'] : 0;
            });

            return $session->sendAndWait($prompt, timeout: $timeout === null ? null : (float) $timeout);
        }, config: $config);

        return new StepResponse(
            text: $response?->content() ?? '',
            toolCalls: $toolCalls,
            finishReason: $toolCalls === [] ? FinishReason::Stop : FinishReason::ToolCalls,
            usage: new TextUsage(
                inputTokens: $usage['inputTokens'],
                outputTokens: $usage['reported'] ? $usage['outputTokens'] : ($response?->integer('outputTokens') ?? 0),
            ),
            meta: new Meta(
                provider: $provider->name(),
                model: $model,
            ),
        );
    }

    /**
     * Stream text representing the next message in a conversation.
     *
     * @param  array<string, Type>|null  $schema
     */
    public function generateStreamStep(
        string $invocationId,
        TextProvider $provider,
        string $model,
        ?string $instructions,
        array $messages,
        array $tools,
        ?array $schema,
        ?TextGenerationOptions $options,
        ?int $timeout,
        StepContext $stepContext,
    ): Generator {
        $toolCalls = [];
        $convertedTools = $this->toCopilotTools($tools, $toolCalls);
        $config = new SessionConfig(
            model: $model,
            systemMessage: new SystemMessageConfig(
                content: $instructions,
            ),
            tools: $convertedTools,
            availableTools: $this->availableTools($convertedTools),
        );

        $prompt = $this->formatMessages($messages);
        $text = '';
        $usage = ['inputTokens' => 0, 'outputTokens' => 0];
        $messageId = Str::ulid()->toString();

        $events = $this->copilot->stream(function (CopilotSession $session) use ($prompt, $timeout) {
            foreach ($session->sendAndStream($prompt, timeout: $timeout === null ? null : (float) $timeout) as $event) {
                yield $event;
            }
        }, config: $config);

        foreach ($events as $event) {
            if ($event->type === SessionEventType::ASSISTANT_USAGE) {
                $usage['inputTokens'] += is_int($event->data['inputTokens'] ?? null) ? $event->data['inputTokens'] : 0;
                $usage['outputTokens'] += is_int($event->data['outputTokens'] ?? null) ? $event->data['outputTokens'] : 0;
            }

            if ($event->isAssistantMessageDelta()) {
                $text .= $event->deltaContent() ?? '';
            }

            if (! is_null($event = $this->toLaravelStreamEvent(
                $invocationId, $event, $provider->name(), $model, $messageId,
            ))) {
                yield $event;
            }
        }

        foreach ($toolCalls as $toolCall) {
            yield (new ToolCallEvent(Str::ulid()->toString(), $toolCall, now()->timestamp))
                ->withInvocationId($invocationId);
        }

        return new StepResponse(
            text: $text,
            toolCalls: $toolCalls,
            finishReason: $toolCalls === [] ? FinishReason::Stop : FinishReason::ToolCalls,
            usage: new TextUsage(
                inputTokens: $usage['inputTokens'],
                outputTokens: $usage['outputTokens'],
            ),
            meta: new Meta(
                provider: $provider->name(),
                model: $model,
            ),
        );
    }

    /**
     * @param  array<int, LaravelTool>  $tools
     * @param  array<int, ToolCall>  $toolCalls
     * @return array<int, array<string, mixed>>
     */
    protected function toCopilotTools(array $tools, array &$toolCalls): array
    {
        return array_map(function (LaravelTool $tool) use (&$toolCalls): array {
            $name = ToolNameResolver::resolve($tool);
            $schema = $tool->schema(new JsonSchemaTypeFactory);
            $parameters = Arr::except((new ObjectSchema($schema))->toSchema(), ['name']);

            return Tool::define(
                name: $name,
                description: (string) $tool->description(),
                parameters: $parameters,
                handler: function (mixed $arguments, array $invocation) use (&$toolCalls, $name): string {
                    $toolCalls[] = new ToolCall(
                        id: $invocation['toolCallId'] ?? Str::uuid()->toString(),
                        name: $name,
                        arguments: is_array($arguments) ? $arguments : [],
                    );

                    return 'captured';
                },
                skipPermission: true,
                isTerminal: true,
            );
        }, $tools);
    }

    /**
     * @param  array<int, array<string, mixed>>  $tools
     */
    protected function availableTools(array $tools): ToolSet
    {
        $availableTools = new ToolSet;

        foreach ($tools as $tool) {
            $availableTools->addCustom($tool['name']);
        }

        return $availableTools;
    }

    protected function formatMessages(array $messages): string
    {
        if ($messages === []) {
            throw new \InvalidArgumentException('At least one message is required.');
        }

        if (count($messages) === 1 && $messages[0]->role === MessageRole::User) {
            return $messages[0]->content ?? '';
        }

        $prompt = 'Continue the following conversation. Tool results shown are already available; do not repeat a tool call whose result is shown. Respond to the last user message, calling tools only if still needed.'."\n";

        foreach ($messages as $message) {
            if ($message instanceof ToolResultMessage) {
                foreach ($message->toolResults as $toolResult) {
                    $label = $toolResult->successful()
                        ? "Tool result ({$toolResult->name})"
                        : "Tool error ({$toolResult->name})";

                    $prompt .= "\n{$label}: {$toolResult->text()}\n";
                }

                continue;
            }

            if ($message->role === MessageRole::Assistant) {
                if ($message->content !== null && $message->content !== '') {
                    $prompt .= "\nAssistant: {$message->content}\n";
                }

                if ($message instanceof AssistantMessage) {
                    foreach ($message->toolCalls as $toolCall) {
                        $arguments = json_encode(
                            $toolCall->arguments,
                            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR,
                        );
                        $prompt .= "\nAssistant: (called tool {$toolCall->name} with ".($arguments ?: '{}').")\n";
                    }
                }

                continue;
            }

            $prompt .= "\nUser: ".($message->content ?? '')."\n";
        }

        return $prompt;
    }

    protected function toLaravelStreamEvent($invocationId, SessionEvent $event, $provider, $model, string $messageId): ?StreamEvent
    {
        return tap(match (true) {
            $event->isAssistantMessageDelta() => new TextDelta(
                id: $event->id,
                messageId: $messageId,
                delta: $event->deltaContent(),
                timestamp: now()->timestamp,
            ),
            default => null,
        }, function ($event) use ($invocationId) {
            $event?->withInvocationId($invocationId);
        });
    }
}
