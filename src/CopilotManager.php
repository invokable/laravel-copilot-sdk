<?php

declare(strict_types=1);

namespace Revolution\Copilot;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Traits\Conditionable;
use Illuminate\Support\Traits\Macroable;
use Revolution\Copilot\Contracts\CopilotClient;
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Contracts\Factory;
use Revolution\Copilot\Enums\AgentMode;
use Revolution\Copilot\Enums\CopilotClientMode;
use Revolution\Copilot\Support\CopilotRequestHandler;
use Revolution\Copilot\Support\PermissionHandler;
use Revolution\Copilot\Testing\WithFake;
use Revolution\Copilot\Types\EntraAuthConfig;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\Rpc\ExtensionLaunchProviderResolveRequest;
use Revolution\Copilot\Types\Rpc\ExtensionLaunchProviderResolveResult;
use Revolution\Copilot\Types\Rpc\GitHubTelemetryNotification;
use Revolution\Copilot\Types\Rpc\ResponseFormat;
use Revolution\Copilot\Types\RuntimeConnection;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\SessionEvent;
use Revolution\Copilot\Types\SessionFsConfig;
use Revolution\Copilot\Types\TelemetryConfig;
use RuntimeException;

/**
 * Copilot Manager - Laravel-friendly wrapper for CopilotClient.
 */
class CopilotManager implements Factory
{
    use Conditionable;
    use Macroable;
    use WithFake;

    protected ?CopilotClient $client = null;

    /**
     * The process ID that created this instance.
     * Used to prevent cleanup in forked child processes.
     */
    protected int $ownerPid;

    public function __construct(
        protected array $config = [],
    ) {
        $this->ownerPid = getmypid();
    }

    /**
     * Run a single prompt and return the response.
     *
     * @param  string  $prompt  The prompt/message to send
     * @param  array<array{type: string, path: string, displayName?: string}>|null  $attachments  File or directory attachments. type: "file" | "directory"
     * @param  ?string  $mode  Message delivery mode. "enqueue": Queue for processing after current turn (default). "immediate": Inject into current turn (steering). Omit for normal use.
     * @param  AgentMode|string|null  $agentMode  Per-message UI mode: "interactive", "plan", "autopilot", or "shell".
     * @param  ?array<string, string>  $requestHeaders  Custom HTTP headers to include in outbound model requests for this turn.
     * @param  ?string  $source  Optional message provenance: "user", "system", or "agent-{id}" for an identified agent. See Support\MessageSource. Omitted by default to preserve the runtime's default for user messages.
     * @param  ResponseFormat|array|null  $responseFormat  Provider-native structured output format for this turn.
     */
    public function run(
        string $prompt,
        ?array $attachments = null,
        ?string $mode = null,
        AgentMode|string|null $agentMode = null,
        ?array $requestHeaders = null,
        ?string $source = null,
        ResponseFormat|array|null $responseFormat = null,
        SessionConfig|array $config = [],
    ): ?SessionEvent {
        if ($this->isFake()) {
            return $this->fake->run($prompt, $attachments, $mode, $agentMode, $requestHeaders, $source, $responseFormat, $config);
        }

        return $this->start(
            fn (CopilotSession $session) => $session->sendAndWait(
                prompt: $prompt,
                attachments: $attachments,
                mode: $mode,
                agentMode: $agentMode,
                requestHeaders: $requestHeaders,
                timeout: $this->config['timeout'] ?? null,
                source: $source,
                responseFormat: $responseFormat,
            ),
            config: $config,
        );
    }

    /**
     * Start a session and execute a callback.
     *
     * @param  callable(CopilotSession): mixed  $callback
     * @param  ?string  $resume  Session ID to resume
     */
    public function start(callable $callback, SessionConfig|ResumeSessionConfig|array $config = [], ?string $resume = null): mixed
    {
        if ($this->isFake()) {
            return $this->fake->start($callback, $config);
        }

        $session = $this->prepareSession($config, $resume);

        try {
            return $callback($session);
        } finally {
            $session->disconnect();
        }
    }

    /**
     * Start a session and stream events via a callback. Returns a generator.
     *
     * @param  callable(CopilotSession): iterable  $callback
     * @param  ?string  $resume  Session ID to resume
     * @return iterable<SessionEvent>
     */
    public function stream(callable $callback, SessionConfig|ResumeSessionConfig|array $config = [], ?string $resume = null): iterable
    {
        if ($this->isFake()) {
            yield from $this->fake->stream($callback, $config);

            return;
        }

        $session = $this->prepareSession($config, $resume);

        try {
            yield from $callback($session);
        } finally {
            $session->disconnect();
        }
    }

    /**
     * Prepare a session for start/stream (create or resume).
     */
    protected function prepareSession(SessionConfig|ResumeSessionConfig|array $config = [], ?string $resume = null): CopilotSession
    {
        $client = $this->client();

        $config = is_array($config) ? $config : $config->toArray();

        $config = $this->ensurePermissionHandler($config);

        if (empty($resume)) {
            $config = SessionConfig::fromArray(array_merge(
                ['model' => $this->config['model'] ?? null],
                $config,
            ));

            return $client->createSession($config);
        }

        $config = ResumeSessionConfig::fromArray(array_merge(
            ['model' => $this->config['model'] ?? null],
            $config,
        ));

        return $client->resumeSession($resume, $config);
    }

    /**
     * Create a new session (caller is responsible for destroying it).
     */
    public function createSession(SessionConfig|array $config = []): CopilotSession
    {
        if ($this->isFake()) {
            return $this->fake->createSession($config);
        }

        $config = is_array($config) ? $config : $config->toArray();

        $config = $this->ensurePermissionHandler($config);

        $config = SessionConfig::fromArray(array_merge(
            ['model' => $this->config['model'] ?? null],
            $config,
        ));

        return $this->client()->createSession($config);
    }

    /**
     * Ensure the config has an onPermissionRequest handler.
     *
     * Injects a handler based on the `permission_approve` config value:
     * - "deny-all"       → PermissionHandler::denyAll()
     * - "approve-safety" → PermissionHandler::approveSafety()
     * - "approve-all"    → PermissionHandler::approveAll()
     * - false            → no handler injected (onPermissionRequest required)
     */
    protected function ensurePermissionHandler(array $config): array
    {
        if (isset($config['onPermissionRequest'])) {
            return $config;
        }

        $setting = $this->config['permission_approve'] ?? config('copilot.permission_approve', 'deny-all');

        $handler = match ($setting) {
            'deny-all' => PermissionHandler::denyAll(),
            'approve-safety' => PermissionHandler::approveSafety(),
            'approve-all', true => PermissionHandler::approveAll(),
            default => null,
        };

        if ($handler !== null) {
            $config['onPermissionRequest'] = $handler;
        }

        return $config;
    }

    /**
     * Get or create the CopilotClient instance.
     *
     * @param  ?array{connection?: RuntimeConnection|array, resolveSessionFsProvider?: callable, resolve_session_fs_provider?: callable, entra?: EntraAuthConfig|array{clientId: string, matsAppName?: ?string, oneAuthApplicationId?: ?string, tokenProvider?: callable}, network?: array{scope?: string, resolveProxy?: callable, authenticateNegotiate?: callable, authenticateBasic?: callable}, sessionHandoff?: array{progress?: callable, confirm?: callable}, session_handoff?: array{progress?: callable, confirm?: callable}, ...}  $config  Override configuration options.
     */
    public function client(?array $config = null): CopilotClient
    {
        if ($this->client === null && $config === null) {
            if (filled(data_get($this->config, 'url'))) {
                // TCP mode: connect to existing server
                $options = [
                    'cli_url' => $this->config['url'],
                    'mode' => $this->config['mode'] ?? config('copilot.mode', CopilotClientMode::CopilotCli->value),
                    'session_fs' => $this->config['session_fs'] ?? $this->config['sessionFs'] ?? null,
                    ...Arr::only($this->config, ['connection']),
                    ...Arr::only($this->config, ['resolveSessionFsProvider', 'resolve_session_fs_provider']),
                    ...Arr::only($this->config, ['entra', 'github_client_id', 'githubClientId', 'github_client_secret', 'githubClientSecret']),
                    ...Arr::only($this->config, ['builtin_plugin_directories', 'builtinPluginDirectories']),
                    ...Arr::only($this->config, ['on_github_telemetry', 'onGitHubTelemetry']),
                    ...Arr::only($this->config, ['extension_launch_provider', 'extensionLaunchProvider']),
                    ...Arr::only($this->config, ['network']),
                    ...Arr::only($this->config, ['sessionHandoff', 'session_handoff']),
                    ...Arr::only($this->config, ['request_handler', 'requestHandler']),
                ];
            } else {
                // Stdio mode: start new process
                $options = [
                    'cli_path' => $this->config['cli_path'] ?? null,
                    'mode' => $this->config['mode'] ?? config('copilot.mode', CopilotClientMode::CopilotCli->value),
                    'cli_args' => $this->config['cli_args'] ?? [],
                    'cwd' => $this->config['cwd'] ?? base_path(),
                    'log_level' => $this->config['log_level'] ?? 'info',
                    'env' => $this->config['env'] ?? null,
                    'github_token' => $this->config['github_token'] ?? null,
                    'use_logged_in_user' => $this->config['use_logged_in_user'] ?? null,
                    'telemetry' => $this->config['telemetry'] ?? null,
                    'session_idle_timeout_seconds' => $this->config['session_idle_timeout_seconds'] ?? 0,
                    'baseDirectory' => $this->config['baseDirectory'] ?? $this->config['base_directory'] ?? $this->config['copilot_home'] ?? null,
                    'installation_confirmation_handler' => $this->config['installation_confirmation_handler']
                        ?? $this->config['installationConfirmationHandler'] ?? null,
                    'session_fs' => $this->config['session_fs'] ?? $this->config['sessionFs'] ?? null,
                    ...Arr::only($this->config, ['connection']),
                    ...Arr::only($this->config, ['resolveSessionFsProvider', 'resolve_session_fs_provider']),
                    ...Arr::only($this->config, ['entra', 'github_client_id', 'githubClientId', 'github_client_secret', 'githubClientSecret']),
                    ...Arr::only($this->config, ['builtin_plugin_directories', 'builtinPluginDirectories']),
                    ...Arr::only($this->config, ['on_github_telemetry', 'onGitHubTelemetry']),
                    ...Arr::only($this->config, ['extension_launch_provider', 'extensionLaunchProvider']),
                    ...Arr::only($this->config, ['network']),
                    ...Arr::only($this->config, ['sessionHandoff', 'session_handoff']),
                    ...Arr::only($this->config, ['request_handler', 'requestHandler']),
                ];
            }

            $this->client = app(Client::class, [
                'options' => $options,
            ]);

            $this->client->start();
        }

        /**
         * Reconfigure the client if a new config is provided.
         * This allows switching stdio <-> tcp modes or changing options at runtime.
         */
        if ($config !== null) {
            rescue(fn () => $this->client?->stop());

            $this->client = app(Client::class, [
                'options' => $config,
            ]);

            $this->client->start();
        }

        return $this->client;
    }

    /**
     * Configure the client to use stdio transport with given options.
     *
     * @param  ?array{connection?: RuntimeConnection|array, cli_path?: string, cli_args?: array, cwd?: string, log_level?: string, env?: array, mode?: CopilotClientMode|string, github_token?: string, github_client_id?: string, githubClientId?: string, github_client_secret?: string, githubClientSecret?: string, use_logged_in_user?: bool, telemetry?: TelemetryConfig|array|null, session_idle_timeout_seconds?: int, copilot_home?: string, base_directory?: string, baseDirectory?: string, installation_confirmation_handler?: callable, installationConfirmationHandler?: callable, session_fs?: SessionFsConfig|array, sessionFs?: SessionFsConfig|array, resolveSessionFsProvider?: callable, resolve_session_fs_provider?: callable, entra?: EntraAuthConfig|array{clientId: string, matsAppName?: ?string, oneAuthApplicationId?: ?string, tokenProvider?: callable}, builtin_plugin_directories?: list<string>, builtinPluginDirectories?: list<string>, on_github_telemetry?: callable(GitHubTelemetryNotification): void, onGitHubTelemetry?: callable(GitHubTelemetryNotification): void, extension_launch_provider?: callable(ExtensionLaunchProviderResolveRequest): ExtensionLaunchProviderResolveResult|array|null, extensionLaunchProvider?: callable(ExtensionLaunchProviderResolveRequest): ExtensionLaunchProviderResolveResult|array|null, network?: array{scope?: string, resolveProxy?: callable, authenticateNegotiate?: callable, authenticateBasic?: callable}, sessionHandoff?: array{progress?: callable, confirm?: callable}, session_handoff?: array{progress?: callable, confirm?: callable}, request_handler?: CopilotRequestHandler|Closure|null, requestHandler?: CopilotRequestHandler|Closure|null}  $config  Configuration options for stdio transport.
     */
    public function useStdio(?array $config = null): static
    {
        if ($config === null) {
            $config = config('copilot');
        }

        $this->client(Arr::only($config, [
            'mode',
            'connection',
            'cli_path',
            'cli_args',
            'cwd',
            'log_level',
            'env',
            'github_token',
            'github_client_id',
            'githubClientId',
            'github_client_secret',
            'githubClientSecret',
            'use_logged_in_user',
            'telemetry',
            'session_idle_timeout_seconds',
            'copilot_home',
            'base_directory',
            'baseDirectory',
            'installation_confirmation_handler',
            'installationConfirmationHandler',
            'session_fs',
            'sessionFs',
            'resolveSessionFsProvider',
            'resolve_session_fs_provider',
            'entra',
            'builtin_plugin_directories',
            'builtinPluginDirectories',
            'on_github_telemetry',
            'onGitHubTelemetry',
            'extension_launch_provider',
            'extensionLaunchProvider',
            'network',
            'sessionHandoff',
            'session_handoff',
            'request_handler',
            'requestHandler',
        ]));

        return $this;
    }

    /**
     * Configure the client to use TCP transport with given URL.
     *
     * @param  ?string  $url  e.g., "tcp://127.0.0.1:12345"; Entra options are inherited from manager configuration.
     */
    public function useTcp(?string $url = null): static
    {
        if (empty($url)) {
            $url = config('copilot.url');
        }

        if (empty($url)) {
            throw new RuntimeException('No TCP URL provided for Copilot client.');
        }

        $options = array_filter([
            'connection' => RuntimeConnection::forUri($url),
            'mode' => $this->config['mode'] ?? config('copilot.mode', CopilotClientMode::CopilotCli->value),
            'session_fs' => $this->config['session_fs'] ?? $this->config['sessionFs'] ?? config('copilot.session_fs'),
            ...Arr::only($this->config, ['resolveSessionFsProvider', 'resolve_session_fs_provider']),
            ...Arr::only($this->config, ['entra', 'github_client_id', 'githubClientId', 'github_client_secret', 'githubClientSecret']),
            'builtin_plugin_directories' => $this->config['builtin_plugin_directories']
                ?? $this->config['builtinPluginDirectories']
                ?? config('copilot.builtin_plugin_directories'),
        ], fn ($value) => $value !== null);

        $this->client([
            ...$options,
            ...Arr::only($this->config, ['on_github_telemetry', 'onGitHubTelemetry']),
            ...Arr::only($this->config, ['request_handler', 'requestHandler']),
            ...Arr::only($this->config, ['extension_launch_provider', 'extensionLaunchProvider']),
            ...Arr::only($this->config, ['network']),
            ...Arr::only($this->config, ['sessionHandoff', 'session_handoff']),
        ]);

        return $this;
    }

    /**
     * Stop the client and release resources.
     */
    public function stop(): void
    {
        if ($this->client !== null) {
            $this->client->stop();
            $this->client = null;
        }
    }

    /**
     * Destructor - ensure client is stopped.
     *
     * Only cleanup if we're in the same process that created this instance.
     * This prevents forked child processes (e.g., from pcntl_fork() in Laravel Prompts spin())
     * from destroying sessions that belong to the parent process.
     */
    public function __destruct()
    {
        if (getmypid() === $this->ownerPid) {
            $this->stop();
        }
    }
}
