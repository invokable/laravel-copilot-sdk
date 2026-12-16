<?php

declare(strict_types=1);

namespace Revolution\Copilot;

use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Traits\Conditionable;
use Illuminate\Support\Traits\Macroable;
use InvalidArgumentException;
use Revolt\EventLoop;
use Revolution\Copilot\Concerns\Session\HasAutoModeSwitchHandler;
use Revolution\Copilot\Concerns\Session\HasCommandHandlers;
use Revolution\Copilot\Concerns\Session\HasElicitationHandler;
use Revolution\Copilot\Concerns\Session\HasExitPlanModeHandler;
use Revolution\Copilot\Concerns\Session\HasHooks;
use Revolution\Copilot\Concerns\Session\HasMcpAuthHandler;
use Revolution\Copilot\Concerns\Session\HasMemoryStoreHandler;
use Revolution\Copilot\Concerns\Session\HasPermissionHandler;
use Revolution\Copilot\Concerns\Session\HasSessionCreationHandler;
use Revolution\Copilot\Concerns\Session\HasSessionFs;
use Revolution\Copilot\Concerns\Session\HasShellAuthenticationHandler;
use Revolution\Copilot\Concerns\Session\HasSkillProvider;
use Revolution\Copilot\Concerns\Session\HasToolHandlers;
use Revolution\Copilot\Concerns\Session\HasUiApi;
use Revolution\Copilot\Concerns\Session\HasUserInputHandler;
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Enums\AgentMode;
use Revolution\Copilot\Enums\AutoTier;
use Revolution\Copilot\Enums\FusionTier;
use Revolution\Copilot\Enums\LogLevel;
use Revolution\Copilot\Enums\ReasoningEffort;
use Revolution\Copilot\Enums\SessionEventType;
use Revolution\Copilot\Events\Session\MessageSend;
use Revolution\Copilot\Events\Session\MessageSendAndWait;
use Revolution\Copilot\Events\Session\SessionEventReceived;
use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\Exceptions\SessionErrorException;
use Revolution\Copilot\Exceptions\SessionTimeoutException;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Support\CanvasError;
use Revolution\Copilot\Support\CanvasHandler;
use Revolution\Copilot\Support\TraceContext;
use Revolution\Copilot\Types\CanvasDeclaration;
use Revolution\Copilot\Types\ElicitationContext;
use Revolution\Copilot\Types\McpAuthRequest;
use Revolution\Copilot\Types\Rpc\CanvasAction;
use Revolution\Copilot\Types\Rpc\CanvasProviderCloseRequest;
use Revolution\Copilot\Types\Rpc\CanvasProviderInvokeActionRequest;
use Revolution\Copilot\Types\Rpc\CanvasProviderOpenRequest;
use Revolution\Copilot\Types\Rpc\CanvasProviderOpenResult;
use Revolution\Copilot\Types\Rpc\LogRequest;
use Revolution\Copilot\Types\Rpc\ModelCapabilitiesOverride;
use Revolution\Copilot\Types\Rpc\ModelSwitchAutoTierRequest;
use Revolution\Copilot\Types\Rpc\ModelSwitchAutoTierResult;
use Revolution\Copilot\Types\Rpc\ModelSwitchFusionTierRequest;
use Revolution\Copilot\Types\Rpc\ModelSwitchToRequest;
use Revolution\Copilot\Types\Rpc\OpenCanvasInstance;
use Revolution\Copilot\Types\Rpc\PermissionsSetModeResult;
use Revolution\Copilot\Types\Rpc\ResponseFormat;
use Revolution\Copilot\Types\Rpc\SessionManagementConfigureRequest;
use Revolution\Copilot\Types\Rpc\SessionManagementCreateHostRequest;
use Revolution\Copilot\Types\Rpc\SessionManagementCreateResult;
use Revolution\Copilot\Types\Rpc\SessionManagementPolicy;
use Revolution\Copilot\Types\SessionCapabilities;
use Revolution\Copilot\Types\SessionEvent;
use Revolution\Copilot\Types\Tool;
use Revolution\Copilot\Types\ToolTargetBinding;
use Revolution\Copilot\Types\TranscriptRecovery;
use Throwable;

/**
 * Represents a single conversation session with the Copilot CLI.
 */
class Session implements CopilotSession
{
    use Conditionable;
    use HasAutoModeSwitchHandler;
    use HasCommandHandlers;
    use HasElicitationHandler;
    use HasExitPlanModeHandler;
    use HasHooks;
    use HasMcpAuthHandler;
    use HasMemoryStoreHandler;
    use HasPermissionHandler;
    use HasSessionCreationHandler;
    use HasSessionFs;
    use HasShellAuthenticationHandler;
    use HasSkillProvider;
    use HasToolHandlers;
    use HasUiApi;
    use HasUserInputHandler;
    use Macroable;

    /**
     * Event handlers (wildcard).
     *
     * @var array<Closure(SessionEvent): void>
     */
    protected array $eventHandlers = [];

    /**
     * Typed event handlers.
     *
     * @var array<string, array<Closure(SessionEvent): void>>
     */
    protected array $typedEventHandlers = [];

    /**
     * Wait state: whether the requested message has reached a terminal event.
     */
    protected bool $waitIdle = false;

    /**
     * Wait state: error message.
     */
    protected ?string $waitError = null;

    protected ?string $waitMessageId = null;

    protected bool $waitRequestStarted = false;

    /**
     * @var list<SessionEvent>
     */
    protected array $waitEvents = [];

    /**
     * Whether this session has been disconnected.
     */
    protected bool $disconnected = false;

    protected ?Closure $onDisconnected = null;

    protected ?TranscriptRecovery $transcriptRecovery = null;

    protected ?PermissionsSetModeResult $permissionModeResult = null;

    protected ?CanvasHandler $canvasHandler = null;

    /**
     * @var array<string, CanvasDeclaration>
     */
    protected array $canvasDeclarations = [];

    /**
     * @var array<string, OpenCanvasInstance>
     */
    protected array $openCanvases = [];

    /**
     * Wait state: last assistant message.
     */
    protected ?SessionEvent $waitLastAssistantMessage = null;

    /**
     * Wait state: event handler.
     */
    protected ?Closure $waitHandler = null;

    public function __construct(
        public readonly string $sessionId,
        protected JsonRpcClient $client,
        public ?string $workspacePath = null,
        protected bool $managedSettingsEnabled = false,
    ) {
        //
    }

    /**
     * Get the session ID.
     */
    public function id(): string
    {
        return $this->sessionId;
    }

    /** @internal */
    public function isDisconnected(): bool
    {
        return $this->disconnected;
    }

    public function setOnDisconnected(?Closure $callback): void
    {
        $this->onDisconnected = $callback;
    }

    /**
     * Path to the session workspace directory when infinite sessions are enabled.
     * Contains checkpoints/, plan.md, and files/ subdirectories.
     * Null if infinite sessions are disabled.
     */
    public function workspacePath(): ?string
    {
        return $this->workspacePath;
    }

    /** @internal */
    public function setWorkspacePath(?string $workspacePath): void
    {
        $this->workspacePath = $workspacePath;
    }

    /** Recovery details reported while resuming this session, or null when none occurred. */
    public function transcriptRecovery(): ?TranscriptRecovery
    {
        return $this->transcriptRecovery;
    }

    /** @internal */
    public function setTranscriptRecovery(?TranscriptRecovery $recovery): void
    {
        $this->transcriptRecovery = $recovery;
    }

    /** Result of applying the requested permission mode at session creation or resume, or null when none was reported. */
    public function permissionModeResult(): ?PermissionsSetModeResult
    {
        return $this->permissionModeResult;
    }

    /** @internal */
    public function setPermissionModeResult(?PermissionsSetModeResult $result): void
    {
        $this->permissionModeResult = $result;
    }

    /** @internal */
    public function registerCanvasHandler(?CanvasHandler $handler, ?array $canvases = null): void
    {
        $this->canvasHandler = $handler;
        $this->canvasDeclarations = [];

        foreach ($canvases ?? [] as $canvas) {
            $declaration = $canvas instanceof CanvasDeclaration
                ? $canvas
                : CanvasDeclaration::fromArray($canvas);
            $this->canvasDeclarations[$declaration->id] = $declaration;
        }
    }

    /** @internal */
    public function canvasHandler(): ?CanvasHandler
    {
        return $this->canvasHandler;
    }

    /** @internal */
    public function hasCanvas(string $canvasId): bool
    {
        return isset($this->canvasDeclarations[$canvasId]);
    }

    /** @internal */
    public function handleCanvasOpen(CanvasProviderOpenRequest $request): CanvasProviderOpenResult
    {
        $result = $this->canvasHandler->open($request);

        return $result instanceof CanvasProviderOpenResult
            ? $result
            : CanvasProviderOpenResult::fromArray($result);
    }

    /** @internal */
    public function handleCanvasClose(CanvasProviderCloseRequest $request): void
    {
        $this->canvasHandler->close($request);
    }

    /** @internal */
    public function handleCanvasActionInvoke(CanvasProviderInvokeActionRequest $request): mixed
    {
        $declaration = $this->canvasDeclarations[$request->canvasId];

        foreach ($declaration->actions ?? [] as $action) {
            $actionName = $action instanceof CanvasAction ? $action->name : ($action['name'] ?? null);

            if ($actionName === $request->actionName) {
                return $this->canvasHandler->invoke($request);
            }
        }

        throw CanvasError::noHandler();
    }

    /**
     * Get a defensive snapshot of the canvas instances currently known to be open.
     *
     * @return OpenCanvasInstance[]
     */
    public function openCanvases(): array
    {
        return array_values($this->openCanvases);
    }

    /** @internal */
    public function setOpenCanvases(array $canvases): void
    {
        $this->openCanvases = [];

        foreach ($canvases as $canvas) {
            $instance = $canvas instanceof OpenCanvasInstance
                ? $canvas
                : OpenCanvasInstance::fromArray($canvas);
            $this->upsertOpenCanvas($instance);
        }
    }

    private function upsertOpenCanvas(OpenCanvasInstance $canvas): void
    {
        $this->openCanvases[$canvas->instanceId] = $canvas;
    }

    private function updateCanvasState(SessionEvent $event): void
    {
        if ($event->type === SessionEventType::SESSION_CANVAS_OPENED) {
            $data = $event->data;

            if (
                is_string($data['instanceId'] ?? null)
                && $data['instanceId'] !== ''
                && is_string($data['canvasId'] ?? null)
                && $data['canvasId'] !== ''
                && is_string($data['extensionId'] ?? null)
                && $data['extensionId'] !== ''
            ) {
                $this->upsertOpenCanvas(OpenCanvasInstance::fromArray($data));
            }

            return;
        }

        if (
            $event->type === SessionEventType::SESSION_CANVAS_CLOSED
            && is_string($instanceId = $event->data['instanceId'] ?? null)
            && $instanceId !== ''
        ) {
            unset($this->openCanvases[$instanceId]);
        }
    }

    /**
     * Replace the complete set of tools supplied by this connection.
     * Existing handlers remain active if the runtime rejects the replacement.
     *
     * @param  array<Tool|array{name: string, handler?: Closure, description?: ?string, parameters?: ?array}>  $tools
     *
     * @throws JsonRpcException
     */
    public function setTools(array $tools): void
    {
        $normalized = array_map(
            static fn (Tool|array $tool): array => $tool instanceof Tool ? $tool->toArray() : $tool,
            $tools,
        );

        $definitions = array_map(static fn (array $tool): array => array_filter([
            'name' => $tool['name'],
            'description' => $tool['description'] ?? '',
            'parameters' => $tool['parameters'] ?? [],
            'overridesBuiltInTool' => $tool['overridesBuiltInTool'] ?? null,
            'onlyOverridesBuiltInTool' => $tool['onlyOverridesBuiltInTool'] ?? null,
            'exposure' => $tool['exposure'] ?? null,
            'targetBinding' => ToolTargetBinding::forRequest($tool['targetBinding'] ?? null),
            'skipPermission' => $tool['skipPermission'] ?? null,
            'defer' => $tool['defer'] ?? null,
            'metadata' => $tool['metadata'] ?? null,
            'isTerminal' => $tool['isTerminal'] ?? null,
            'namespace' => $tool['namespace'] ?? null,
        ], static fn ($value) => $value !== null), $normalized);

        $this->rpc()->tools()->set(['tools' => $definitions]);
        $this->registerTools($normalized);
    }

    /**
     * Typed session-scoped RPC methods.
     */
    public function rpc(): SessionRpc
    {
        return new SessionRpc($this->client, $this->sessionId);
    }

    /**
     * Register the host callback for session-management create requests.
     *
     * @param  Closure(SessionManagementCreateHostRequest): SessionManagementCreateResult|array  $handler
     */
    public function setSessionCreationHandler(?Closure $handler): SessionManagementPolicy
    {
        $previousHandler = $this->sessionCreationHandler;
        $this->registerSessionCreationHandler($handler);

        try {
            return $this->rpc()->management()->configure(
                new SessionManagementConfigureRequest(hasCreateHandler: $handler !== null),
            );
        } catch (Throwable $exception) {
            if ($this->sessionCreationHandler === $handler) {
                $this->registerSessionCreationHandler($previousHandler);
            }

            throw $exception;
        }
    }

    /**
     * Send a message to this session.
     *
     * @param  string  $prompt  The prompt/message to send
     * @param  array<array{type: string, path: string, displayName?: string}>|null  $attachments  File or directory attachments. type: "file" | "directory"
     * @param  ?string  $mode  Message delivery mode. "enqueue": Queue for processing after current turn (default). "immediate": Inject into current turn (steering). Omit for normal use.
     * @param  ?array<string, string>  $requestHeaders  Custom HTTP headers to include in outbound model requests for this turn.
     * @param  AgentMode|string|null  $agentMode  Per-message UI mode: "interactive", "plan", "autopilot", or "shell".
     * @param  ?string  $source  Optional message provenance: "user", "system", or "agent-{id}" for an identified agent. See Support\MessageSource. Omitted by default to preserve the runtime's default for user messages.
     * @param  ResponseFormat|array|null  $responseFormat  Provider-native structured output format for this turn.
     *
     * @throws JsonRpcException
     */
    public function send(
        string $prompt,
        ?array $attachments = null,
        ?string $mode = null,
        AgentMode|string|null $agentMode = null,
        ?array $requestHeaders = null,
        ?string $source = null,
        ResponseFormat|array|null $responseFormat = null,
    ): string {
        $agentMode = $agentMode instanceof AgentMode ? $agentMode->value : $agentMode;
        $responseFormat = $responseFormat instanceof ResponseFormat ? $responseFormat->toArray() : $responseFormat;

        $response = $this->client->request('session.send', array_filter([
            ...TraceContext::get(),
            'sessionId' => $this->sessionId,
            'prompt' => $prompt,
            'source' => $source,
            'attachments' => $attachments,
            'mode' => $mode,
            'agentMode' => $agentMode,
            'requestHeaders' => $requestHeaders,
            'responseFormat' => $responseFormat,
        ], fn ($v) => $v !== null));

        MessageSend::dispatch($this->sessionId, $response['messageId'] ?? '', $prompt, $attachments, $mode, $source);

        return $response['messageId'] ?? '';
    }

    /**
     * Send a message and wait for the request to complete.
     *
     * @param  string  $prompt  The prompt/message to send
     * @param  array<array{type: string, path: string, displayName?: string}>|null  $attachments  File or directory attachments. type: "file" | "directory"
     * @param  ?string  $mode  Message delivery mode. "enqueue": Queue for processing after current turn (default). "immediate": Inject into current turn (steering). Omit for normal use.
     * @param  ?float  $timeout  Maximum time to wait for request completion, in seconds
     * @param  ?array<string, string>  $requestHeaders  Custom HTTP headers to include in outbound model requests for this turn.
     * @param  AgentMode|string|null  $agentMode  Per-message UI mode: "interactive", "plan", "autopilot", or "shell".
     * @param  ?string  $source  Optional message provenance: "user", "system", or "agent-{id}" for an identified agent. See Support\MessageSource. Omitted by default to preserve the runtime's default for user messages.
     * @param  ResponseFormat|array|null  $responseFormat  Provider-native structured output format for this turn.
     */
    public function sendAndWait(
        string $prompt,
        ?array $attachments = null,
        ?string $mode = null,
        AgentMode|string|null $agentMode = null,
        ?array $requestHeaders = null,
        ?float $timeout = null,
        ?string $source = null,
        ResponseFormat|array|null $responseFormat = null,
    ): ?SessionEvent {
        $timeout = $timeout ?? config('copilot.timeout', 60.0);

        $this->prepareWait();

        try {
            $messageId = $this->send(
                prompt: $prompt,
                attachments: $attachments,
                mode: $mode,
                agentMode: $agentMode,
                requestHeaders: $requestHeaders,
                source: $source,
                responseFormat: $responseFormat,
            );
            $this->setWaitMessageId($messageId);
            $this->wait($timeout);

            MessageSendAndWait::dispatch($this->sessionId, $this->waitLastAssistantMessage, $prompt, $attachments, $mode, $source);

            return $this->waitLastAssistantMessage;
        } catch (JsonRpcException $e) {
            $event = new SessionEvent(
                id: '',
                timestamp: now()->toDateTimeString(),
                parentId: $this->sessionId,
                type: SessionEventType::SESSION_ERROR,
                data: [
                    'message' => $e->getMessage(),
                ],
                exception: $e,
            );
            $this->dispatchEvent($event);

            return $event;
        } finally {
            $this->cleanupWait();
        }
    }

    /**
     * Prepare wait state and register event handler.
     */
    protected function prepareWait(): void
    {
        $this->waitIdle = false;
        $this->waitError = null;
        $this->waitLastAssistantMessage = null;
        $this->waitMessageId = null;
        $this->waitRequestStarted = false;
        $this->waitEvents = [];

        $this->waitHandler = function (SessionEvent $event): void {
            if ($event->agentId !== null || ! in_array($event->type, [
                SessionEventType::USER_MESSAGE,
                SessionEventType::SESSION_WARNING,
                SessionEventType::ASSISTANT_MESSAGE,
                SessionEventType::SESSION_IDLE,
                SessionEventType::SESSION_AUTOPILOT_STOPPED,
                SessionEventType::SESSION_ERROR,
            ], true)) {
                return;
            }

            if ($this->waitMessageId === null) {
                $this->waitEvents[] = $event;

                return;
            }

            $this->handleWaitEvent($event);
        };

        $this->on($this->waitHandler);
    }

    /**
     * Correlate buffered events after send() returns the request ID.
     */
    protected function setWaitMessageId(string $messageId): void
    {
        $this->waitMessageId = $messageId;

        foreach ($this->waitEvents as $event) {
            $this->handleWaitEvent($event);
        }

        $this->waitEvents = [];
    }

    /**
     * Update wait state only for events associated with the requested message.
     */
    protected function handleWaitEvent(SessionEvent $event): void
    {
        if ($this->waitIdle || $this->waitError !== null) {
            return;
        }

        if ($event->is(SessionEventType::USER_MESSAGE)) {
            if (($event->data['messageId'] ?? null) === $this->waitMessageId) {
                $this->waitRequestStarted = true;
            }

            return;
        }

        if ($event->is(SessionEventType::SESSION_WARNING)) {
            if (($event->data['warningType'] ?? null) === 'policy_blocked'
                && ($event->data['originatingMessageId'] ?? null) === $this->waitMessageId) {
                $this->waitRequestStarted = true;
            }

            return;
        }

        if ($event->is(SessionEventType::ASSISTANT_MESSAGE)) {
            $originatingMessageId = $event->data['originatingMessageId'] ?? null;

            if ($originatingMessageId === $this->waitMessageId || (! $originatingMessageId && $this->waitRequestStarted)) {
                $this->waitLastAssistantMessage = $event;

                if ($originatingMessageId === $this->waitMessageId) {
                    $this->waitRequestStarted = true;
                }
            }

            return;
        }

        if ($event->is(SessionEventType::SESSION_IDLE)) {
            if ($this->waitRequestStarted && ($event->data['mode'] ?? null) !== 'autopilot') {
                if (($event->data['aborted'] ?? false) === true) {
                    $this->waitError = 'The requested run was aborted before completion.';
                } else {
                    $this->waitIdle = true;
                }
            }

            return;
        }

        if ($event->is(SessionEventType::SESSION_AUTOPILOT_STOPPED)) {
            if (($event->data['requestId'] ?? null) !== $this->waitMessageId) {
                return;
            }

            if (($event->data['reason'] ?? null) === 'error') {
                $this->waitError = 'Autopilot request failed';
            } elseif (($event->data['reason'] ?? null) === 'aborted') {
                $this->waitError = 'The requested run was aborted before completion.';
            } else {
                $this->waitIdle = true;
            }

            return;
        }

        if ($event->is(SessionEventType::SESSION_ERROR)) {
            $originatingMessageId = $event->data['originatingMessageId'] ?? null;

            if (! $originatingMessageId || $originatingMessageId === $this->waitMessageId) {
                $this->waitError = $event->errorMessage() ?? 'Unknown error';
            }
        }
    }

    /**
     * Wait until the session becomes idle or an error occurs.
     *
     * @param  float  $timeout  Maximum time to wait, in seconds
     */
    public function wait(float $timeout = 60.0): void
    {
        $suspension = EventLoop::getSuspension();

        $timeoutId = EventLoop::delay($timeout, function () use ($suspension): void {
            $suspension->resume();
        });

        $checkId = EventLoop::repeat(0.01, function () use ($suspension): void {
            if ($this->waitIdle || $this->waitError !== null) {
                $suspension->resume();
            }
        });

        $suspension->suspend();

        EventLoop::cancel($timeoutId);
        EventLoop::cancel($checkId);

        if ($this->waitError !== null) {
            $event = new SessionEvent(
                id: '',
                timestamp: now()->toDateTimeString(),
                parentId: $this->sessionId,
                type: SessionEventType::SESSION_ERROR,
                data: [
                    'message' => $this->waitError,
                ],
                exception: new SessionErrorException($this->waitError),
            );

            $this->dispatchEvent($event);
        }

        if (! $this->waitIdle && $this->waitError === null) {
            $event = new SessionEvent(
                id: '',
                timestamp: now()->toDateTimeString(),
                parentId: $this->sessionId,
                type: SessionEventType::SESSION_ERROR,
                data: [
                    'message' => 'Session wait timed out after '.$timeout.' seconds',
                ],
                exception: new SessionTimeoutException($timeout),
            );

            $this->dispatchEvent($event);
        }
    }

    /**
     * Cleanup wait state and unregister event handler.
     */
    protected function cleanupWait(): void
    {
        if ($this->waitHandler !== null) {
            $this->off($this->waitHandler);
            $this->waitHandler = null;
        }

        $this->waitMessageId = null;
        $this->waitRequestStarted = false;
        $this->waitEvents = [];
    }

    /**
     * Subscribe to events from this session.
     *
     * When called with a single Closure argument, subscribes to all events.
     * When called with an event type and Closure, subscribes only to that specific event type.
     *
     * @param  string|SessionEventType|Closure|null  $type  Event type to filter, or handler for all events
     * @param  Closure(SessionEvent): void|null  $handler  Handler when type is specified
     * @return Closure(): void Unsubscribe function
     *
     * @example Typed event subscription
     * ```php
     * $session->on(SessionEventType::ASSISTANT_MESSAGE, function (SessionEvent $event) {
     *     echo $event->content();
     * });
     *
     * $session->on('assistant.message_delta', function (SessionEvent $event) {
     *     echo $event->data['deltaContent'] ?? '';
     * });
     * ```
     * @example Wildcard subscription (all events)
     * ```php
     * $session->on(function (SessionEvent $event) {
     *     echo $event->type();
     * });
     *
     * $session->on(handler: function (SessionEvent $event) {
     *      echo $event->type();
     *  });
     * ```
     */
    public function on(string|SessionEventType|Closure|null $type = null, ?Closure $handler = null): Closure
    {
        // Overload 1: on(type, handler) - typed event subscription
        if ($type !== null && $handler !== null) {
            $eventType = $type instanceof SessionEventType ? $type->value : (string) $type;

            $this->typedEventHandlers[$eventType] ??= [];
            $this->typedEventHandlers[$eventType][] = $handler;

            return function () use ($eventType, $handler): void {
                $this->typedEventHandlers[$eventType] = array_filter(
                    $this->typedEventHandlers[$eventType] ?? [],
                    fn ($h) => $h !== $handler,
                );
            };
        }

        // Overload 2: on(handler) - wildcard subscription
        if ($type instanceof Closure) {
            $this->eventHandlers[] = $type;

            return fn () => $this->off($type);
        }

        // Overload 3: on(handler: handler) - Named Parameters
        if ($type === null && $handler instanceof Closure) {
            $this->eventHandlers[] = $handler;

            return fn () => $this->off($handler);
        }

        // Invalid call: type without handler
        throw new InvalidArgumentException('Handler must be provided when specifying an event type');
    }

    /**
     * Unsubscribe from events.
     *
     * @param  Closure(SessionEvent): void  $handler
     */
    public function off(Closure $handler): void
    {
        $this->eventHandlers = array_filter(
            $this->eventHandlers,
            fn ($h) => $h !== $handler,
        );
    }

    /**
     * Send a message and yield events as a Generator until the session becomes idle.
     *
     * @param  string  $prompt  The prompt/message to send
     * @param  array<array{type: string, path: string, displayName?: string}>|null  $attachments  File or directory attachments
     * @param  ?string  $mode  Message delivery mode. "enqueue": Queue for processing after current turn (default). "immediate": Inject into current turn (steering). Omit for normal use.
     * @param  AgentMode|string|null  $agentMode  Per-message UI mode: "interactive", "plan", "autopilot", or "shell".
     * @param  ?array<string, string>  $requestHeaders  Custom HTTP headers to include in outbound model requests for this turn.
     * @param  float|null  $timeout  Maximum time to wait for idle state, in seconds
     * @param  ?string  $source  Optional message provenance: "user", "system", or "agent-{id}" for an identified agent. See Support\MessageSource. Omitted by default to preserve the runtime's default for user messages.
     * @return iterable<SessionEvent>
     */
    public function sendAndStream(
        string $prompt,
        ?array $attachments = null,
        ?string $mode = null,
        AgentMode|string|null $agentMode = null,
        ?array $requestHeaders = null,
        ?float $timeout = null,
        ?string $source = null,
    ): iterable {
        $this->send(prompt: $prompt, attachments: $attachments, mode: $mode, agentMode: $agentMode, requestHeaders: $requestHeaders, source: $source);

        yield from $this->stream($timeout);
    }

    /**
     * Yield events as a Generator until the session becomes idle.
     *
     * @param  float|null  $timeout  Maximum time to wait for idle state, in seconds
     * @return iterable<SessionEvent>
     */
    public function stream(?float $timeout = null): iterable
    {
        $timeout = $timeout ?? config('copilot.timeout', 60.0);
        $queue = new \SplQueue;
        $idle = false;
        $error = null;

        $handler = function (SessionEvent $event) use ($queue, &$idle, &$error): void {
            $queue->enqueue($event);

            if ($event->isIdle()) {
                $idle = true;
            } elseif ($event->failed()) {
                $error = $event->errorMessage() ?? 'Unknown error';
            }
        };

        $this->on($handler);

        $startTime = microtime(true);

        try {
            while (! $idle && $error === null) {
                // Check timeout
                if ((microtime(true) - $startTime) > $timeout) {
                    $event = new SessionEvent(
                        id: '',
                        timestamp: now()->toDateTimeString(),
                        parentId: $this->sessionId,
                        type: SessionEventType::SESSION_ERROR,
                        data: [
                            'message' => 'Session stream timed out after '.$timeout.' seconds',
                        ],
                        exception: new SessionTimeoutException($timeout),
                    );
                    yield $event;

                    return;
                }

                // Yield all queued events
                while (! $queue->isEmpty()) {
                    yield $queue->dequeue();
                }

                // Small delay to prevent busy loop, allow event loop to process
                $suspension = EventLoop::getSuspension();
                EventLoop::delay(0.001, fn () => $suspension->resume());
                $suspension->suspend();
            }

            // Yield remaining events
            while (! $queue->isEmpty()) {
                yield $queue->dequeue();
            }

            // Yield error event if any
            if ($error !== null) {
                $event = new SessionEvent(
                    id: '',
                    timestamp: now()->toDateTimeString(),
                    parentId: $this->sessionId,
                    type: SessionEventType::SESSION_ERROR,
                    data: [
                        'message' => $error,
                    ],
                    exception: new SessionErrorException($error),
                );
                yield $event;
            }
        } finally {
            $this->off($handler);
        }
    }

    /**
     * Dispatch an event to all registered handlers.
     * Also handles broadcast request events internally (external tool calls, permissions).
     *
     * @internal
     */
    public function dispatchEvent(SessionEvent $event): void
    {
        $this->updateCanvasState($event);
        SessionEventReceived::dispatch($this->sessionId, $event);

        // Handle broadcast request events internally (protocol v3+) before dispatching to user handlers.
        // Fire-and-forget: responses are sent asynchronously via RPC using a new Fiber.
        $this->handleBroadcastEvent($event);

        // Dispatch to typed handlers for this specific event type
        $eventType = $event->type();
        if (isset($this->typedEventHandlers[$eventType])) {
            foreach ($this->typedEventHandlers[$eventType] as $handler) {
                try {
                    $handler($event);
                } catch (Throwable) {
                    // Ignore handler errors
                }
            }
        }

        // Dispatch to wildcard handlers
        foreach ($this->eventHandlers as $handler) {
            try {
                $handler($event);
            } catch (Throwable) {
                // Ignore handler errors
            }
        }
    }

    /**
     * Handle broadcast request events (protocol v3+) by executing local handlers
     * and responding via RPC. Uses a new Fiber to allow async RPC calls (fire-and-forget).
     *
     * @internal
     */
    protected function handleBroadcastEvent(SessionEvent $event): void
    {
        if ($event->is(SessionEventType::EXTERNAL_TOOL_REQUESTED)) {
            $requestId = $event->data['requestId'] ?? null;
            $toolName = $event->data['toolName'] ?? null;
            $arguments = $event->data['arguments'] ?? [];
            $toolCallId = $event->data['toolCallId'] ?? null;
            $traceparent = $event->data['traceparent'] ?? null;
            $tracestate = $event->data['tracestate'] ?? null;

            if ($requestId === null || $toolName === null) {
                return;
            }

            $handler = $this->getToolHandler($toolName);

            if ($handler === null) {
                return; // This client doesn't handle this tool; another client will.
            }

            $this->executeToolAndRespond($requestId, $toolName, $toolCallId, $arguments, $handler, $traceparent, $tracestate, $event->agentId);
        } elseif ($event->is(SessionEventType::PERMISSION_REQUESTED)) {
            $requestId = $event->data['requestId'] ?? null;
            $permissionRequest = $event->data['permissionRequest'] ?? [];
            $promptRequest = $event->data['promptRequest'] ?? null;
            $assistedApprovalAssessment = $event->data['assistedApprovalAssessment'] ?? null;
            $commandSummary = $event->data['commandSummary'] ?? null;
            $resolvedByHook = $event->data['resolvedByHook'] ?? false;

            if ($resolvedByHook) {
                return; // Already resolved by a permissionRequest hook; no client action needed.
            }

            if ($requestId === null || $this->permissionHandler === null) {
                return;
            }

            $this->executePermissionAndRespond(
                $requestId,
                $permissionRequest,
                is_array($promptRequest) ? $promptRequest : null,
                is_array($assistedApprovalAssessment) ? $assistedApprovalAssessment : null,
                is_string($commandSummary) ? $commandSummary : null,
            );
        } elseif ($event->is(SessionEventType::COMMAND_EXECUTE)) {
            $requestId = $event->data['requestId'] ?? null;
            $commandName = $event->data['commandName'] ?? null;
            $command = $event->data['command'] ?? '';
            $args = $event->data['args'] ?? '';

            if ($requestId === null || $commandName === null) {
                return;
            }

            $this->executeCommandAndRespond($requestId, $commandName, $command, $args);
        } elseif ($event->is(SessionEventType::ELICITATION_REQUESTED)) {
            if ($this->elicitationHandler !== null) {
                $requestId = $event->data['requestId'] ?? null;

                if ($requestId === null) {
                    return;
                }

                $context = new ElicitationContext(
                    sessionId: $this->sessionId,
                    message: $event->data['message'] ?? '',
                    requestedSchema: $event->data['requestedSchema'] ?? null,
                    mode: $event->data['mode'] ?? null,
                    elicitationSource: $event->data['elicitationSource'] ?? null,
                    url: $event->data['url'] ?? null,
                    elicitationSourceDisplayName: $event->data['elicitationSourceDisplayName'] ?? null,
                );

                $this->handleElicitationRequest($context, $requestId);
            }
        } elseif ($event->is(SessionEventType::MCP_OAUTH_REQUIRED)) {
            $requestId = $event->data['requestId'] ?? null;

            if (! is_string($requestId) || $requestId === '') {
                return;
            }

            if ($this->mcpAuthHandler === null) {
                Log::warning('Received MCP OAuth request without a registered MCP auth handler.', [
                    'sessionId' => $this->sessionId,
                    'requestId' => $requestId,
                ]);

                return;
            }

            $this->executeMcpAuthAndRespond(McpAuthRequest::fromArray($event->data));
        } elseif ($event->is(SessionEventType::CAPABILITIES_CHANGED)) {
            $this->mergeCapabilities($event->data);
        }
    }

    /**
     * Get all events from this session's history.
     *
     * @return array<SessionEvent>
     *
     * @throws JsonRpcException
     */
    public function getEvents(): array
    {
        $response = $this->client->request('session.getMessages', [
            'sessionId' => $this->sessionId,
        ]);

        $events = $response['events'] ?? [];

        return array_map(
            fn (array $event) => SessionEvent::fromArray($event),
            $events,
        );
    }

    /**
     * Disconnect this session and release all in-memory resources (event handlers,
     * tool handlers, permission handlers).
     *
     * Session state on disk (conversation history, planning state, artifacts) is
     * preserved, so the conversation can be resumed later via resumeSession().
     * To permanently remove all session data including files on disk, use
     * deleteSession() instead.
     *
     * This method is idempotent — calling it multiple times is safe and will
     * not raise an error if the session is already disconnected.
     *
     * @param  ?float  $timeout  Maximum total time to wait for session.detach across retries, in seconds. Null waits without a limit.
     *
     * @throws JsonRpcException
     */
    public function disconnect(?float $timeout = 30.0): void
    {
        if ($this->disconnected) {
            return;
        }

        $this->cancelPendingShellAuthenticationRequests();
        $this->cancelPendingHostPolicyPreChecks();

        $deadline = $timeout === null ? null : microtime(true) + $timeout;
        $response = ['success' => false];
        for ($attempt = 0; $attempt < 2 && ! ($response['success'] ?? false); $attempt++) {
            $response = $this->client->request('session.detach', [
                'sessionId' => $this->sessionId,
            ], $deadline === null ? null : max(0.0, $deadline - microtime(true)));
        }

        if (! ($response['success'] ?? false)) {
            throw new \RuntimeException(sprintf(
                'Failed to disconnect session %s: %s',
                $this->sessionId,
                $response['error'] ?? 'Unknown error',
            ));
        }

        $this->disconnected = true;

        if ($this->onDisconnected !== null) {
            ($this->onDisconnected)();
        }
        $this->onDisconnected = null;
        $this->eventHandlers = [];
        $this->typedEventHandlers = [];
        $this->toolHandlers = [];
        $this->commandHandlers = [];
        $this->permissionHandler = null;
        $this->hostPolicyPreCheckHandler = null;
        $this->userInputHandler = null;
        $this->elicitationHandler = null;
        $this->exitPlanModeHandler = null;
        $this->autoModeSwitchHandler = null;
        $this->hooks = null;
        $this->skillProvider = null;
        $this->sessionFsProvider = null;
        $this->sessionCreationHandler = null;
        $this->registerMemoryStoreHandler(null);
        $this->canvasHandler = null;
        $this->canvasDeclarations = [];
        $this->openCanvases = [];
        $this->capabilities = new SessionCapabilities;
    }

    /**
     * Switch the model for this session.
     *
     * @param  AutoTier|string|null  $autoTier  Auto routing preference to apply when $model is "auto". Rejected when $model is not "auto".
     * @param  FusionTier|string|null  $fusionTier  Copilot Fusion tier to apply when $model is "fusion" or "auto". Cannot be combined with $autoTier.
     *
     * @throws JsonRpcException
     */
    public function setModel(string $model, ReasoningEffort|string|null $reasoningEffort = null, ModelCapabilitiesOverride|array|null $modelCapabilities = null, AutoTier|string|null $autoTier = null, FusionTier|string|null $fusionTier = null): void
    {
        $caps = match (true) {
            $modelCapabilities instanceof ModelCapabilitiesOverride => $modelCapabilities,
            is_array($modelCapabilities) => ModelCapabilitiesOverride::fromArray($modelCapabilities),
            default => null,
        };

        $this->rpc()->model()->switchTo(new ModelSwitchToRequest(modelId: $model, reasoningEffort: $reasoningEffort, modelCapabilities: $caps, autoTier: $autoTier, fusionTier: $fusionTier));
    }

    /**
     * Change the Auto routing preference without changing the selected model.
     *
     * @experimental Part of an experimental Auto routing surface and may change or be removed in a future release.
     *
     * @throws JsonRpcException
     */
    public function setAutoTier(AutoTier|string|null $autoTier): ModelSwitchAutoTierResult
    {
        return $this->rpc()->model()->switchAutoTier(new ModelSwitchAutoTierRequest(autoTier: $autoTier));
    }

    /**
     * Change the Copilot Fusion tier without changing the selected model.
     *
     * @experimental Part of an experimental Auto routing surface and may change or be removed in a future release.
     *
     * @throws JsonRpcException
     */
    public function setFusionTier(FusionTier|string $fusionTier): ModelSwitchAutoTierResult
    {
        return $this->rpc()->model()->switchFusionTier(new ModelSwitchFusionTierRequest(fusionTier: $fusionTier));
    }

    /**
     * Log a message to the session timeline.
     * The message appears in the session event stream and is visible to SDK consumers
     * and (for non-ephemeral messages) persisted to the session event log on disk.
     *
     * @param  string  $message  Human-readable message text
     * @param  LogLevel|null  $level  Log severity. Defaults to info.
     * @param  bool|null  $ephemeral  When true, the message is not persisted to the session event log on disk.
     * @return string Event ID of the created log entry.
     *
     * @throws JsonRpcException
     */
    public function log(string $message, ?LogLevel $level = null, ?bool $ephemeral = null): string
    {
        $result = $this->rpc()->log()->log(new LogRequest(
            message: $message,
            level: $level,
            ephemeral: $ephemeral,
        ));

        return $result->eventId;
    }

    /**
     * Abort the currently processing message.
     *
     * @throws JsonRpcException
     */
    public function abort(): void
    {
        $this->client->request('session.abort', [
            'sessionId' => $this->sessionId,
        ]);
    }
}
