<?php

declare(strict_types=1);

namespace Revolution\Copilot;

use Closure;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Conditionable;
use Illuminate\Support\Traits\Macroable;
use InvalidArgumentException;
use Revolution\Copilot\Concerns\Client\HandlesCanvasProvider;
use Revolution\Copilot\Concerns\Client\HandlesRequestHandler;
use Revolution\Copilot\Concerns\Client\HandlesServerRequests;
use Revolution\Copilot\Concerns\Client\HandlesSessionFs;
use Revolution\Copilot\Concerns\Client\HandlesSkillProvider;
use Revolution\Copilot\Concerns\Client\ManagesAhpHosts;
use Revolution\Copilot\Concerns\Client\ManagesModels;
use Revolution\Copilot\Concerns\Client\ManagesSessions;
use Revolution\Copilot\Contracts\CopilotClient;
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Contracts\SessionFsProvider;
use Revolution\Copilot\Contracts\Transport;
use Revolution\Copilot\Enums\ConnectionState;
use Revolution\Copilot\Enums\CopilotClientMode;
use Revolution\Copilot\Enums\NetworkScope;
use Revolution\Copilot\Enums\RuntimeConnectionKind;
use Revolution\Copilot\Enums\TaskKind;
use Revolution\Copilot\Enums\WorkingDirectoryTrust;
use Revolution\Copilot\Events\Client\ClientStarted;
use Revolution\Copilot\Events\Client\PingPong;
use Revolution\Copilot\Events\Session\CreateSession;
use Revolution\Copilot\Events\Session\ResumeSession;
use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Process\ProcessManager;
use Revolution\Copilot\Rpc\ServerRpc;
use Revolution\Copilot\Support\CancellationToken;
use Revolution\Copilot\Support\CanvasHandler;
use Revolution\Copilot\Support\CopilotRequestHandler;
use Revolution\Copilot\Support\ToolSet;
use Revolution\Copilot\Support\TraceContext;
use Revolution\Copilot\Transport\TcpTransport;
use Revolution\Copilot\Types\CanvasDeclaration;
use Revolution\Copilot\Types\CapiSessionOptions;
use Revolution\Copilot\Types\CommandDefinition;
use Revolution\Copilot\Types\EntraAuthConfig;
use Revolution\Copilot\Types\GetAuthStatusResponse;
use Revolution\Copilot\Types\GetStatusResponse;
use Revolution\Copilot\Types\GitHubMcpToolConfig;
use Revolution\Copilot\Types\HostPolicyPreCheckOptions;
use Revolution\Copilot\Types\MemoryConfiguration;
use Revolution\Copilot\Types\NamedProviderConfig;
use Revolution\Copilot\Types\ProviderConfig;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\Rpc\AutopilotOptions;
use Revolution\Copilot\Types\Rpc\EntraTokenAcquireRequest;
use Revolution\Copilot\Types\Rpc\EntraTokenAcquireResult;
use Revolution\Copilot\Types\Rpc\ExtensionLaunchProviderResolveRequest;
use Revolution\Copilot\Types\Rpc\ExtensionLaunchProviderResolveResult;
use Revolution\Copilot\Types\Rpc\GitHubTelemetryNotification;
use Revolution\Copilot\Types\Rpc\InstallationConfirmationRequest;
use Revolution\Copilot\Types\Rpc\NetworkAuthenticateBasicRequest;
use Revolution\Copilot\Types\Rpc\NetworkAuthenticateBasicResult;
use Revolution\Copilot\Types\Rpc\NetworkAuthenticateNegotiateRequest;
use Revolution\Copilot\Types\Rpc\NetworkAuthenticateNegotiateResult;
use Revolution\Copilot\Types\Rpc\NetworkResolveProxyRequest;
use Revolution\Copilot\Types\Rpc\NetworkResolveProxyResult;
use Revolution\Copilot\Types\Rpc\NetworkSetProviderRequest;
use Revolution\Copilot\Types\Rpc\PermissionsSetModeResult;
use Revolution\Copilot\Types\Rpc\ProviderTokenAcquireRequest;
use Revolution\Copilot\Types\Rpc\ProviderTokenAcquireResult;
use Revolution\Copilot\Types\Rpc\SandboxConfig;
use Revolution\Copilot\Types\Rpc\SessionHandoffConfirmRequest;
use Revolution\Copilot\Types\Rpc\SessionHandoffConfirmResult;
use Revolution\Copilot\Types\Rpc\SessionHandoffProgressRequest;
use Revolution\Copilot\Types\RuntimeConnection;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\SessionEvent;
use Revolution\Copilot\Types\SessionFsConfig;
use Revolution\Copilot\Types\ToolTargetBinding;
use Revolution\Copilot\Types\TranscriptRecovery;
use Revolution\Copilot\Types\TrustedRoot;
use RuntimeException;
use SensitiveParameter;
use stdClass;
use Throwable;
use UnexpectedValueException;

/**
 * Main client for interacting with the Copilot CLI.
 */
class Client implements CopilotClient
{
    use Conditionable;
    use HandlesCanvasProvider;
    use HandlesRequestHandler;
    use HandlesServerRequests;
    use HandlesSessionFs;
    use HandlesSkillProvider;
    use Macroable;
    use ManagesAhpHosts;
    use ManagesModels;
    use ManagesSessions;

    private const float SESSION_DETACH_TIMEOUT = 10.0;

    protected ?ProcessManager $processManager = null;

    protected ?Transport $transport = null;

    protected ?JsonRpcClient $rpcClient = null;

    protected ConnectionState $state = ConnectionState::DISCONNECTED;

    protected ?string $connectionToken = null;

    /**
     * Whether using TCP mode (connecting to existing server).
     */
    protected bool $tcpMode = false;

    /**
     * Active sessions.
     *
     * @var array<string, Session>
     */
    protected array $sessions = [];

    /** @var array<int, array{session: Session, previous: ?Session, revision: ?int}> */
    protected array $pendingHostPolicyResumes = [];

    /**
     * Session-scoped GitHub token callbacks keyed by opaque registration ID.
     *
     * @var array<string, array{provider: callable, sessionId: ?string}>
     */
    protected array $gitHubTokenProviders = [];

    /**
     * Session-scoped BYOK bearer token callbacks keyed by provider name.
     *
     * @var array<string, array<string, callable(array{providerName: string, sessionId: string}): string>>
     */
    protected array $bearerTokenProviders = [];

    /**
     * Validated `sessionFs` client option, registered with the runtime on start().
     */
    protected ?SessionFsConfig $sessionFsConfig = null;

    /** @var Closure(string): (SessionFsProvider|array)|null */
    protected ?Closure $resolveSessionFsProvider = null;

    protected CopilotClientMode $mode = CopilotClientMode::CopilotCli;

    /**
     * @var list<string>
     */
    protected array $builtinPluginDirectories = [];

    /**
     * @var Closure(GitHubTelemetryNotification): mixed|null
     */
    protected ?Closure $onGitHubTelemetry = null;

    protected ?EntraAuthConfig $entra = null;

    private ?string $githubClientId = null;

    private ?string $githubClientSecret = null;

    /**
     * @var Closure(ExtensionLaunchProviderResolveRequest): ExtensionLaunchProviderResolveResult|array|null
     */
    protected ?Closure $extensionLaunchProvider = null;

    /**
     * @var array{
     *     scope: ?NetworkScope,
     *     resolveProxy: ?Closure(NetworkResolveProxyRequest, CancellationToken): mixed,
     *     authenticateNegotiate: ?Closure(NetworkAuthenticateNegotiateRequest, CancellationToken): mixed,
     *     authenticateBasic: ?Closure(NetworkAuthenticateBasicRequest, CancellationToken): mixed
     * }|null
     */
    protected ?array $network = null;

    /** @var array{progress: ?Closure, confirm: ?Closure}|null */
    protected ?array $sessionHandoff = null;

    /** @var list<array> */
    protected array $sessionHandoffProgressQueue = [];

    protected bool $handlingSessionHandoffProgress = false;

    protected CopilotRequestHandler|Closure|null $requestHandler = null;

    /**
     * Create a new CopilotClient.
     *
     * @param  array{sessionFs?: SessionFsConfig|array, session_fs?: SessionFsConfig|array, resolveSessionFsProvider?: callable(string): (SessionFsProvider|array), resolve_session_fs_provider?: callable(string): (SessionFsProvider|array), sessionHandoff?: array{progress?: callable(SessionHandoffProgressRequest): mixed, confirm?: callable(SessionHandoffConfirmRequest): (SessionHandoffConfirmResult|bool|array)}, session_handoff?: array{progress?: callable(SessionHandoffProgressRequest): mixed, confirm?: callable(SessionHandoffConfirmRequest): (SessionHandoffConfirmResult|bool|array)}, ...}  $options
     */
    public function __construct(protected array $options = [])
    {
        $githubClientId = $options['github_client_id'] ?? $options['githubClientId'] ?? null;
        $githubClientSecret = $options['github_client_secret'] ?? $options['githubClientSecret'] ?? null;
        unset($this->options['github_client_secret'], $this->options['githubClientSecret']);
        if (($githubClientId !== null || $githubClientSecret !== null)
            && (! is_string($githubClientId) || trim($githubClientId) === ''
                || ($githubClientSecret !== null && (! is_string($githubClientSecret) || trim($githubClientSecret) === '')))) {
            throw new InvalidArgumentException('GitHub OAuth requires a non-blank client ID and, if supplied, a non-blank client secret');
        }
        $this->githubClientId = $githubClientId;
        $this->githubClientSecret = $githubClientSecret;

        $telemetryOption = array_key_exists('onGitHubTelemetry', $options)
            ? 'onGitHubTelemetry'
            : (array_key_exists('on_github_telemetry', $options) ? 'on_github_telemetry' : null);
        $onGitHubTelemetry = $telemetryOption === null ? null : $options[$telemetryOption];
        if ($telemetryOption !== null && ! is_callable($onGitHubTelemetry)) {
            throw new InvalidArgumentException('onGitHubTelemetry must be callable.');
        }

        $this->onGitHubTelemetry = $onGitHubTelemetry === null
            ? null
            : Closure::fromCallable($onGitHubTelemetry);
        $entra = $options['entra'] ?? null;
        if ($entra instanceof EntraAuthConfig) {
            $this->entra = $entra;
        } elseif (is_array($entra)) {
            $this->entra = EntraAuthConfig::fromArray($entra);
        } elseif ($entra !== null) {
            throw new InvalidArgumentException('entra must be an EntraAuthConfig or array.');
        }

        $extensionLaunchProvider = array_key_exists('extensionLaunchProvider', $options)
            ? $options['extensionLaunchProvider']
            : ($options['extension_launch_provider'] ?? null);
        if ($extensionLaunchProvider !== null && ! is_callable($extensionLaunchProvider)) {
            throw new InvalidArgumentException('extensionLaunchProvider must be callable.');
        }
        $this->extensionLaunchProvider = $extensionLaunchProvider === null
            ? null
            : Closure::fromCallable($extensionLaunchProvider);
        $sessionHandoff = array_key_exists('sessionHandoff', $options)
            ? $options['sessionHandoff']
            : ($options['session_handoff'] ?? null);
        if ($sessionHandoff !== null) {
            if (! is_array($sessionHandoff)) {
                throw new InvalidArgumentException('sessionHandoff must be an array.');
            }
            foreach (['progress', 'confirm'] as $name) {
                if (array_key_exists($name, $sessionHandoff) && ! is_callable($sessionHandoff[$name])) {
                    throw new InvalidArgumentException("sessionHandoff.{$name} must be callable.");
                }
            }
            $this->sessionHandoff = [
                'progress' => isset($sessionHandoff['progress']) ? Closure::fromCallable($sessionHandoff['progress']) : null,
                'confirm' => isset($sessionHandoff['confirm']) ? Closure::fromCallable($sessionHandoff['confirm']) : null,
            ];
        }
        $network = $options['network'] ?? null;
        if ($network !== null) {
            if (! is_array($network)) {
                throw new InvalidArgumentException('network must be an array.');
            }

            $networkScopeOption = $network['scope'] ?? null;
            $networkScope = $networkScopeOption instanceof NetworkScope
                ? $networkScopeOption->value
                : $networkScopeOption;
            if (array_key_exists('scope', $network)
                && ! ($networkScopeOption instanceof NetworkScope)
                && (! is_string($networkScope) || NetworkScope::tryFrom($networkScope) === null)) {
                throw new InvalidArgumentException('network.scope must be either "connection" or "runtime".');
            }

            $resolveProxy = $network['resolveProxy'] ?? null;
            if ($resolveProxy !== null && ! is_callable($resolveProxy)) {
                throw new InvalidArgumentException('network.resolveProxy must be callable.');
            }

            $authenticateNegotiate = $network['authenticateNegotiate'] ?? null;
            if ($authenticateNegotiate !== null && ! is_callable($authenticateNegotiate)) {
                throw new InvalidArgumentException('network.authenticateNegotiate must be callable.');
            }

            $authenticateBasic = $network['authenticateBasic'] ?? null;
            if ($authenticateBasic !== null && ! is_callable($authenticateBasic)) {
                throw new InvalidArgumentException('network.authenticateBasic must be callable.');
            }

            $resolveProxy = $resolveProxy === null ? null : Closure::fromCallable($resolveProxy);
            $authenticateNegotiate = $authenticateNegotiate === null
                ? null
                : Closure::fromCallable($authenticateNegotiate);
            $authenticateBasic = $authenticateBasic === null
                ? null
                : Closure::fromCallable($authenticateBasic);

            if ($resolveProxy !== null || $authenticateNegotiate !== null || $authenticateBasic !== null) {
                $this->network = [
                    'scope' => $networkScope === null ? null : NetworkScope::from($networkScope),
                    'resolveProxy' => $resolveProxy,
                    'authenticateNegotiate' => $authenticateNegotiate,
                    'authenticateBasic' => $authenticateBasic,
                ];
            }
        }

        $requestHandler = array_key_exists('requestHandler', $options)
            ? $options['requestHandler']
            : ($options['request_handler'] ?? null);
        if ($requestHandler !== null
            && ! $requestHandler instanceof CopilotRequestHandler
            && ! $requestHandler instanceof Closure) {
            throw new InvalidArgumentException('requestHandler must be a CopilotRequestHandler or Closure.');
        }
        $this->requestHandler = $requestHandler;
        $configuredMode = $options['mode'] ?? CopilotClientMode::CopilotCli;
        $this->mode = $configuredMode instanceof CopilotClientMode
            ? $configuredMode
            : (is_string($configuredMode) ? CopilotClientMode::tryFrom($configuredMode) : null)
                ?? throw new InvalidArgumentException('mode must be either "copilot-cli" or "empty".');
        $this->builtinPluginDirectories = $this->normalizeBuiltinPluginDirectories($options);
        $this->sessionFsConfig = $this->normalizeSessionFsConfig($options);
        $resolverKey = array_key_exists('resolveSessionFsProvider', $options)
            ? 'resolveSessionFsProvider'
            : (array_key_exists('resolve_session_fs_provider', $options) ? 'resolve_session_fs_provider' : null);
        if ($resolverKey !== null) {
            $resolver = $options[$resolverKey];
            if (! is_callable($resolver)) {
                throw new InvalidArgumentException('resolveSessionFsProvider must be callable.');
            }
            if ($this->sessionFsConfig === null) {
                throw new InvalidArgumentException('resolveSessionFsProvider requires sessionFs in client options.');
            }
            $this->resolveSessionFsProvider = Closure::fromCallable($resolver);
        }

        $connection = $this->normalizeConnection($options);
        $baseDirectory = $options['baseDirectory'] ?? $options['base_directory'] ?? $options['copilot_home'] ?? null;

        if ($this->mode === CopilotClientMode::Empty
            && ! filled($baseDirectory)
            && $this->sessionFsConfig === null
            && $connection->kindValue() !== RuntimeConnectionKind::URI->value) {
            throw new InvalidArgumentException(
                'mode "empty" requires a baseDirectory, sessionFs, or an external TCP URL.',
            );
        }

        // URI mode: connect to existing server
        if ($connection->kindValue() === RuntimeConnectionKind::URI->value) {
            // Validate auth options with external server
            if (filled(data_get($options, 'github_token')) || data_get($options, 'use_logged_in_user') !== null) {
                throw new InvalidArgumentException(
                    'github_token and use_logged_in_user cannot be used with RuntimeConnection::forUri() (external server manages its own auth)',
                );
            }

            $this->tcpMode = true;
            $this->connectionToken = $connection->connectionToken;
            $this->transport = TcpTransport::fromUrl($connection->url ?? '');

            return;
        }

        if ($connection->kindValue() === RuntimeConnectionKind::TCP->value) {
            throw new InvalidArgumentException(
                'SDK-spawned TCP runtime connections are not supported yet. Use RuntimeConnection::forUri() or cli_url to connect to an existing runtime.',
            );
        }

        // Stdio mode: start CLI process
        $this->processManager = app(ProcessManager::class, [
            'cliPath' => $connection->path ?? data_get($options, 'cli_path'),
            'cliArgs' => $connection->args ?? data_get($options, 'cli_args', []),
            'cwd' => data_get($options, 'cwd'),
            'logLevel' => data_get($options, 'log_level', 'info'),
            'env' => $connection->env ?? data_get($options, 'env'),
            'gitHubToken' => data_get($options, 'github_token'),
            'useLoggedInUser' => data_get($options, 'use_logged_in_user'),
            'telemetry' => data_get($options, 'telemetry'),
            'sessionIdleTimeoutSeconds' => data_get($options, 'session_idle_timeout_seconds', 0),
            'baseDirectory' => $baseDirectory,
            'mode' => $this->mode,
        ]);
    }

    /**
     * @return list<string>
     */
    protected function normalizeBuiltinPluginDirectories(array $options): array
    {
        $directories = array_key_exists('builtinPluginDirectories', $options)
            ? $options['builtinPluginDirectories']
            : ($options['builtin_plugin_directories'] ?? []);

        if (! is_array($directories) || ! array_is_list($directories)) {
            throw new InvalidArgumentException('builtinPluginDirectories must be a list of absolute paths.');
        }

        foreach ($directories as $directory) {
            if (! is_string($directory) || ! $this->isAbsolutePath($directory)) {
                throw new InvalidArgumentException(
                    'builtinPluginDirectories must contain only absolute paths: '.
                    (is_string($directory) ? $directory : get_debug_type($directory)),
                );
            }
        }

        return $directories;
    }

    protected function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/') || (
            strlen($path) >= 3
            && ctype_alpha($path[0])
            && $path[1] === ':'
            && in_array($path[2], ['\\', '/'], true)
        );
    }

    protected function normalizeConnection(array $options): RuntimeConnection
    {
        $connection = data_get($options, 'connection');

        if ($connection instanceof RuntimeConnection) {
            return $connection;
        }

        if ($connection instanceof Arrayable) {
            return RuntimeConnection::fromArray($connection->toArray());
        }

        if (is_array($connection)) {
            return RuntimeConnection::fromArray($connection);
        }

        if (filled(data_get($options, 'cli_url'))) {
            return RuntimeConnection::forUri(data_get($options, 'cli_url'));
        }

        return RuntimeConnection::forStdio(
            path: data_get($options, 'cli_path'),
            args: data_get($options, 'cli_args', []),
        );
    }

    /**
     * Start the CLI server and establish connection.
     *
     * @throws Throwable
     */
    public function start(): static
    {
        if ($this->state === ConnectionState::CONNECTED) {
            return $this;
        }

        $this->state = ConnectionState::CONNECTING;

        try {
            if ($this->tcpMode) {
                // TCP mode: connect to existing server
                $this->transport->start();
            } else {
                // Stdio mode: start the CLI process
                $this->processManager->start();
                $this->transport = $this->processManager->getStdioTransport();
            }

            // Create JSON-RPC client
            $this->rpcClient = app(JsonRpcClient::class, [
                'transport' => $this->transport,
            ]);

            $this->rpcClient->start();

            // Set up notification handler for session events
            $this->rpcClient->setNotificationHandler(
                fn (string $method, array $params) => $this->handleNotification($method, $params),
            );

            $this->registerAhpHostRequestHandlers();

            // Set up request handlers for tool calls and permission requests
            $this->rpcClient->setRequestHandler(
                'tool.call',
                fn (array $params) => $this->handleToolCall($params),
            );

            $this->rpcClient->setRequestHandler(
                'permission.request',
                fn (array $params) => $this->handlePermissionRequest($params),
            );

            $this->rpcClient->setRequestHandler(
                'hostPolicy.preCheck',
                fn (array $params, CancellationToken $token) => $this->handleHostPolicyPreCheck($params, $token),
            );

            $this->rpcClient->setRequestHandler(
                'userInput.request',
                fn (array $params) => $this->handleUserInputRequest($params),
            );

            $this->rpcClient->setRequestHandler(
                'shellAuthentication.request',
                fn (array $params, CancellationToken $token) => $this->handleShellAuthenticationRequest($params, $token),
            );

            $this->rpcClient->setRequestHandler(
                'shellAuthentication.cancel',
                fn (array $params) => $this->cancelShellAuthenticationRequest($params),
            );

            $this->rpcClient->setRequestHandler(
                'exitPlanMode.request',
                fn (array $params) => $this->handleExitPlanModeRequest($params),
            );

            $this->rpcClient->setRequestHandler(
                'sessionManagement.create',
                fn (array $params) => $this->handleSessionManagementCreate($params),
            );

            $this->rpcClient->setRequestHandler(
                'autoModeSwitch.request',
                fn (array $params) => $this->handleAutoModeSwitchRequest($params),
            );

            $this->rpcClient->setRequestHandler(
                'hooks.invoke',
                fn (array $params) => $this->handleHooksInvoke($params),
            );

            $this->rpcClient->setRequestHandler(
                'gitHubToken.getToken',
                fn (array $params) => $this->acquireGitHubToken($params),
            );

            $this->rpcClient->setRequestHandler(
                'providerToken.getToken',
                fn (array $params) => $this->acquireProviderToken($params),
            );

            $this->rpcClient->setRequestHandler(
                'extensionLaunchProvider.resolve',
                fn (array $params) => $this->handleExtensionLaunchProviderResolve($params),
            );

            if ($this->sessionHandoff['confirm'] ?? null) {
                $this->rpcClient->setRequestHandler(
                    'sessionHandoff.confirm',
                    function (array $params): array {
                        $result = ($this->sessionHandoff['confirm'])(SessionHandoffConfirmRequest::fromArray($params));
                        if ($result instanceof SessionHandoffConfirmResult) {
                            return $result->toArray();
                        }
                        if (is_bool($result)) {
                            return ['confirmed' => $result];
                        }
                        if (is_array($result) && is_bool($result['confirmed'] ?? null)) {
                            return ['confirmed' => $result['confirmed']];
                        }

                        throw new UnexpectedValueException('sessionHandoff.confirm callback must return a confirmation result.');
                    },
                );
            }

            if ($this->entra?->tokenProvider !== null) {
                $this->rpcClient->setRequestHandler(
                    'entraToken.getToken',
                    fn (array $params, CancellationToken $token) => $this->acquireEntraToken($params, $token),
                );
            }

            if ($this->network !== null && $this->network['resolveProxy'] !== null) {
                $this->rpcClient->setRequestHandler(
                    'network.resolveProxy',
                    fn (array $params, CancellationToken $token) => $this->resolveNetworkProxy($params, $token),
                );
            }

            if ($this->network !== null && $this->network['authenticateNegotiate'] !== null) {
                $this->rpcClient->setRequestHandler(
                    'network.authenticateNegotiate',
                    fn (array $params, CancellationToken $token) => $this->authenticateNetworkNegotiate($params, $token),
                );
            }

            if ($this->network !== null && $this->network['authenticateBasic'] !== null) {
                $this->rpcClient->setRequestHandler(
                    'network.authenticateBasic',
                    fn (array $params, CancellationToken $token) => $this->authenticateNetworkBasic($params, $token),
                );
            }

            foreach ([
                'canvas.open' => 'handleCanvasOpen',
                'canvas.close' => 'handleCanvasClose',
                'canvas.action.invoke' => 'handleCanvasActionInvoke',
            ] as $method => $handler) {
                $this->rpcClient->setRequestHandler(
                    $method,
                    fn (array $params) => $this->{$handler}($params),
                );
            }

            $this->rpcClient->setRequestHandler(
                'skillProvider.list',
                fn (array $params, CancellationToken $token) => $this->handleSkillProviderList($params, $token),
            );

            $this->rpcClient->setRequestHandler(
                'skillProvider.read',
                fn (array $params, CancellationToken $token) => $this->handleSkillProviderRead($params, $token),
            );

            foreach ([
                'sessionFs.readFile' => 'handleSessionFsReadFile',
                'sessionFs.readFileBytes' => 'handleSessionFsReadFileBytes',
                'sessionFs.writeFile' => 'handleSessionFsWriteFile',
                'sessionFs.writeFileBytes' => 'handleSessionFsWriteFileBytes',
                'sessionFs.appendFile' => 'handleSessionFsAppendFile',
                'sessionFs.exists' => 'handleSessionFsExists',
                'sessionFs.stat' => 'handleSessionFsStat',
                'sessionFs.mkdir' => 'handleSessionFsMkdir',
                'sessionFs.readdir' => 'handleSessionFsReaddir',
                'sessionFs.readdirWithTypes' => 'handleSessionFsReaddirWithTypes',
                'sessionFs.rm' => 'handleSessionFsRm',
                'sessionFs.rename' => 'handleSessionFsRename',
                'sessionFs.sqliteQuery' => 'handleSessionFsSqliteQuery',
                'sessionFs.sqliteTransaction' => 'handleSessionFsSqliteTransaction',
                'sessionFs.sqliteExists' => 'handleSessionFsSqliteExists',
            ] as $method => $handler) {
                $this->rpcClient->setRequestHandler(
                    $method,
                    fn (array $params) => $this->{$handler}($params),
                );
            }

            if (is_callable($this->options['installation_confirmation_handler']
                ?? $this->options['installationConfirmationHandler'] ?? null)) {
                $this->rpcClient->setRequestHandler(
                    'installations.confirm',
                    fn (array $params) => $this->handleInstallationConfirmation($params),
                );
            }

            $this->registerRequestHandler();

            $this->state = ConnectionState::CONNECTED;

            // Verify protocol version
            $this->verifyProtocolVersion();

            if ($this->requestHandler !== null) {
                $this->rpc()->llmInference()->setProvider();
            }

            if ($this->extensionLaunchProvider !== null) {
                $this->rpc()->registerExtensionLaunchProvider();
            }

            if ($this->network !== null) {
                try {
                    $this->rpc()->network()->setProvider(new NetworkSetProviderRequest(
                        scope: $this->network['scope'],
                        resolveProxy: $this->network['resolveProxy'] !== null,
                        authenticateNegotiate: $this->network['authenticateNegotiate'] !== null,
                        authenticateBasic: $this->network['authenticateBasic'] !== null,
                    ));
                } catch (JsonRpcException $exception) {
                    if ($exception->code !== -32601) {
                        throw $exception;
                    }

                    throw new RuntimeException(
                        'The Copilot runtime does not support network.setProvider. Upgrade the runtime to enable network callbacks.',
                        previous: $exception,
                    );
                }
            }

            if ($this->builtinPluginDirectories !== []) {
                $this->rpc()->plugins()->builtin()->set([
                    'paths' => $this->builtinPluginDirectories,
                ]);
            }

            $this->registerSessionFsWithRuntime();

            ClientStarted::dispatch($this);

            return $this;
        } catch (Throwable $e) {
            $this->cancelPendingRequestHandlerExchanges();

            try {
                $this->stop();
            } catch (Throwable) {
            }

            $this->state = ConnectionState::ERROR;

            if (! $this->tcpMode && $e instanceof JsonRpcException && str_contains($e->getMessage(), 'Timeout')) {
                $stderr = $this->processManager?->getStderrOutput() ?? '';

                throw $e->withDiagnostic('stderr: '.($stderr !== '' ? $stderr : '(empty)'));
            }

            throw $e;
        }
    }

    /**
     * Resolve an installation review through the host's explicit confirmation
     * callback. The challenge and fingerprint are always echoed unchanged.
     */
    protected function handleInstallationConfirmation(array $params): array
    {
        $request = InstallationConfirmationRequest::fromArray($params);
        $handler = $this->options['installation_confirmation_handler']
            ?? $this->options['installationConfirmationHandler'];
        $decision = $handler($request);
        $decision = $decision instanceof \BackedEnum ? $decision->value : $decision;

        return $request->decision($decision)->toArray();
    }

    /**
     * Stop the CLI server and close all sessions.
     *
     * @return array<Throwable> Errors encountered during cleanup
     */
    public function stop(): array
    {
        $errors = [];

        $this->releaseAllAhpHosts();
        $this->cancelPendingRequestHandlerExchanges();

        // Destroy all sessions; their detach requests share one shutdown budget
        $detachDeadline = microtime(true) + self::SESSION_DETACH_TIMEOUT;
        foreach ($this->sessions as $session) {
            try {
                $session->disconnect(max(0.0, $detachDeadline - microtime(true)));
            } catch (Throwable $e) {
                $errors[] = $e;
            }
        }

        $this->sessions = [];
        $this->gitHubTokenProviders = [];
        $this->bearerTokenProviders = [];

        if (! $this->tcpMode && $this->state === ConnectionState::CONNECTED && $this->rpcClient !== null) {
            try {
                $this->rpc()->runtime()->shutdown();
            } catch (Throwable $e) {
                $errors[] = new RuntimeException(
                    'Failed to gracefully shut down runtime: '.$e->getMessage(),
                    previous: $e,
                );
            }
        }

        // Stop JSON-RPC client
        if ($this->rpcClient !== null) {
            try {
                $this->rpcClient->stop();
                $this->rpcClient = null;
            } catch (Throwable $e) {
                $errors[] = $e;
            }
        }

        try {
            if ($this->tcpMode) {
                $this->transport?->stop();
            } else {
                $this->processManager?->stop();
            }
        } catch (Throwable $e) {
            $errors[] = $e;
        }

        $this->state = ConnectionState::DISCONNECTED;

        return $errors;
    }

    /**
     * Typed server-scoped RPC methods.
     */
    public function rpc(): ServerRpc
    {
        $this->ensureConnected();

        return new ServerRpc($this->rpcClient);
    }

    /**
     * Check if the client is using TCP mode.
     */
    public function isTcpMode(): bool
    {
        return $this->tcpMode;
    }

    /**
     * Create a new conversation session.
     *
     * Custom-agent declarative hooks are forwarded with their agent definition; top-level hooks are session callbacks.
     *
     * @param  SessionConfig|array{session_id?: string, name?: string, model?: string, tools?: array, system_message?: array, available_tools?: array, provider?: array, on_permission_request: callable, on_user_input_request?: callable, on_mcp_auth_request?: callable, hooks?: array, working_directory?: string, streaming?: bool, mcp_servers?: array, custom_agents?: array, config_dir?: string, skill_directories?: array, disabled_skills?: array, interactiveUser?: bool, autoModeRecovery?: bool, fusionFeedback?: bool, parkOnAutopilotBlock?: bool, autopilot?: AutopilotOptions|array, sandboxConfig?: SandboxConfig|array, sandbox?: SandboxConfig|array}  $config
     *
     * @throws JsonRpcException
     */
    public function createSession(#[SensitiveParameter] SessionConfig|array $config): CopilotSession
    {
        $this->ensureConnected();

        $config = $this->normalizeSessionConfigAliases(is_array($config)
            ? $config
            : [
                ...$config->toArray(),
                'onMcpAuthRequest' => $config->onMcpAuthRequest,
                'memory' => $config->memory,
                'provider' => $config->provider,
                'providers' => $config->providers,
                'gitHubTokenProvider' => $config->gitHubTokenProvider,
                'skillProvider' => $config->skillProvider,
                'sessionFsProvider' => $config->sessionFsProvider,
            ]);
        $config = $this->normalizeToolFilters($config);
        $config = $this->applyModeDefaults($config);
        $config['hostPolicyPreCheck'] = $this->normalizeHostPolicyPreCheck($config['hostPolicyPreCheck'] ?? null);
        [$config, $bearerTokenProviders] = $this->extractBearerTokenProviders($config);
        $storeMemory = $this->memoryStoreCallback($config['memory'] ?? null);

        if (isset($config['gitHubToken'], $config['gitHubTokenProvider'])) {
            throw new InvalidArgumentException('gitHubToken and gitHubTokenProvider are mutually exclusive');
        }

        if (! isset($config['onPermissionRequest']) || ! is_callable($config['onPermissionRequest'])) {
            throw new InvalidArgumentException(
                'An onPermissionRequest handler is required when creating a session. '
                .'For example, to allow all permissions, use new SessionConfig(onPermissionRequest: PermissionHandler::approveAll()).',
            );
        }

        if (($config['autoModeRecovery'] ?? false) === true && ! is_callable($config['onAutoModeSwitchRequest'] ?? null)) {
            throw new InvalidArgumentException('An onAutoModeSwitchRequest handler is required when autoModeRecovery is enabled.');
        }

        $canvasHandler = $config['canvasHandler'] ?? null;
        $this->validateCanvasHandler($canvasHandler);
        $config['canvases'] = $this->normalizeCanvasDeclarations($config['canvases'] ?? null);

        $skillProvider = $config['skillProvider'] ?? null;
        $this->validateSkillProvider($skillProvider);
        $sessionFsProvider = $config['sessionFsProvider'] ?? null;
        $this->validateSessionFsProvider($sessionFsProvider);

        $isCloudSession = ($config['cloud'] ?? null) !== null;
        if ($isCloudSession && $storeMemory !== null) {
            throw new InvalidArgumentException('Memory stores are not supported for cloud sessions.');
        }

        if ($isCloudSession && $skillProvider !== null) {
            throw new InvalidArgumentException('Skill providers are not supported for cloud sessions.');
        }

        // Cloud sessions run remotely and have no local session filesystem to delegate.
        $sessionFsFactory = $isCloudSession ? null : $this->resolveSessionFsFactory($config);

        $tokenProviderRegistrationId = $this->registerGitHubTokenProvider(
            $config['gitHubTokenProvider'] ?? null,
        );

        $tools = $config['tools'] ?? [];
        $toolsForRequest = array_map(fn ($tool) => array_filter([
            'name' => $tool['name'],
            'description' => $tool['description'] ?? null,
            'parameters' => $tool['parameters'] ?? null,
            'title' => $tool['title'] ?? null,
            'hasHandler' => ($tool['handler'] ?? null) !== null,
            'idempotent' => $tool['idempotent'] ?? null,
            'overridesBuiltInTool' => $tool['overridesBuiltInTool'] ?? null,
            'onlyOverridesBuiltInTool' => $tool['onlyOverridesBuiltInTool'] ?? null,
            'exposure' => $tool['exposure'] ?? null,
            'targetBinding' => ToolTargetBinding::forRequest($tool['targetBinding'] ?? null),
            'skipPermission' => $tool['skipPermission'] ?? null,
            'defer' => $tool['defer'] ?? null,
            'metadata' => $tool['metadata'] ?? null,
            'isTerminal' => $tool['isTerminal'] ?? null,
            'namespace' => $tool['namespace'] ?? null,
        ], fn ($v) => $v !== null), $tools);

        $commands = $config['commands'] ?? [];
        $commandsForRequest = $this->normalizeCommandsForRequest($commands);
        $hooks = $config['hooks'] ?? null;
        $hasHooks = $hooks !== null && ! empty(array_filter(
            is_array($hooks) ? $hooks : $hooks->toArray(),
        ));

        // Local sessions use a client-generated ID so incoming session callbacks
        // can be routed while the runtime is still processing session.create.
        $preRegisteredSessionId = ! $isCloudSession && (
            $skillProvider !== null
            || $sessionFsProvider !== null
            || $sessionFsFactory !== null
            || $storeMemory !== null
            || $bearerTokenProviders !== []
            || $canvasHandler !== null
            || $config['canvases'] !== null
            || $config['hostPolicyPreCheck'] !== null
        )
            ? ($config['sessionId'] ?? (string) Str::uuid())
            : null;
        $session = null;
        if ($preRegisteredSessionId !== null) {
            $session = app(Session::class, [
                'sessionId' => $preRegisteredSessionId,
                'client' => $this->rpcClient,
                'managedSettingsEnabled' => ($config['enableManagedSettings'] ?? false) === true
                    || array_key_exists('managedSettings', $config),
            ]);
            if ($sessionFsFactory !== null) {
                try {
                    $sessionFsProvider = $this->createSessionFsProviderFor($session, $sessionFsFactory);
                } catch (Throwable $e) {
                    if ($tokenProviderRegistrationId !== null) {
                        unset($this->gitHubTokenProviders[$tokenProviderRegistrationId]);
                    }
                    throw $e;
                }
            }
            $session->registerSkillProvider($skillProvider);
            $session->registerSessionFsProvider($sessionFsProvider);
            $this->registerSessionHandlers($session, $tools, $commands, $config, $hooks);
            $this->sessions[$preRegisteredSessionId] = $session;
            if ($bearerTokenProviders !== []) {
                $this->bearerTokenProviders[$preRegisteredSessionId] = $bearerTokenProviders;
            }
        }

        try {
            $response = $this->rpcClient->request('session.create', array_filter([
                ...TraceContext::get(),
                'sessionId' => $preRegisteredSessionId ?? ($config['sessionId'] ?? null),
                'name' => $config['name'] ?? null,
                'allowedModels' => $config['allowedModels'] ?? null,
                'clientName' => $config['clientName'] ?? null,
                'interactiveUser' => $config['interactiveUser'] ?? null,
                'model' => $config['model'] ?? null,
                'reasoningEffort' => $config['reasoningEffort'] ?? null,
                'allowMultipleToolCalls' => $config['allowMultipleToolCalls'] ?? null,
                'permissionMode' => ($config['permissionMode'] ?? null) instanceof \BackedEnum
                    ? $config['permissionMode']->value
                    : ($config['permissionMode'] ?? null),
                'permissions' => ($config['parkOnAutopilotBlock'] ?? false) === true
                    ? ['parkOnAutopilotBlock' => true]
                    : null,
                'reasoningSummary' => $config['reasoningSummary'] ?? null,
                'isExperimentalMode' => $config['enableExperimentalMode'] ?? null,
                'contextTier' => $config['contextTier'] ?? null,
                'modelCapabilities' => $config['modelCapabilities'] ?? null,
                'tools' => $toolsForRequest ?: null,
                'commands' => $commandsForRequest,
                'systemMessage' => $config['systemMessage'] ?? null,
                'availableTools' => $config['availableTools'] ?? null,
                'excludedTools' => $config['excludedTools'] ?? null,
                'toolFilterPrecedence' => 'excluded',
                'provider' => $this->normalizeArrayableValue($config['provider'] ?? null),
                'toolSearch' => $this->normalizeArrayableValue($config['toolSearch'] ?? null),
                'providers' => $this->normalizeArrayableValue($config['providers'] ?? null),
                'models' => $this->normalizeArrayableValue($config['models'] ?? null),
                'serviceTier' => $this->normalizeArrayableValue($config['serviceTier'] ?? null),
                'memory' => $this->normalizeArrayableValue($this->memoryConfigurationForRequest($config['memory'] ?? null)),
                'hasMemoryStore' => $storeMemory !== null ? true : null,
                'imageGeneration' => $this->normalizeArrayableValue($config['imageGeneration'] ?? null),
                'programmaticToolCalling' => $this->normalizeArrayableValue($config['programmaticToolCalling'] ?? null),
                'canvasProvider' => $this->normalizeArrayableValue($config['canvasProvider'] ?? null),
                'featureFlags' => $config['featureFlags'] ?? null,
                'expAssignments' => $this->normalizeArrayableValue($config['expAssignments'] ?? null),
                'refreshCustomInstructions' => $config['refreshCustomInstructions'] ?? null,
                'diagnostics' => $config['diagnostics'] ?? null,
                'sandboxConfig' => $this->normalizeArrayableValue($config['sandboxConfig'] ?? $config['sandbox'] ?? null),
                'autopilot' => $this->normalizeAutopilotOptions($config['autopilot'] ?? null),
                'capi' => $this->normalizeCapiSessionOptions($config['capi'] ?? null),
                'requestPermission' => isset($config['onPermissionRequest']),
                'requestUserInput' => isset($config['onUserInputRequest']),
                'requestShellAuthentication' => isset($config['onShellAuthenticationRequest']),
                'requestElicitation' => isset($config['onElicitationRequest']),
                'askUserVariant' => ($config['askUserVariant'] ?? null) instanceof \BackedEnum
                    ? $config['askUserVariant']->value
                    : ($config['askUserVariant'] ?? null),
                'requestExitPlanMode' => isset($config['onExitPlanModeRequest']),
                'requestAutoModeSwitch' => isset($config['onAutoModeSwitchRequest']),
                'requestAutoModeRecovery' => ($config['autoModeRecovery'] ?? false) === true ? true : null,
                'requestFusionFeedback' => ($config['fusionFeedback'] ?? false) === true ? true : null,
                'hooks' => $hasHooks,
                'workingDirectory' => $config['workingDirectory'] ?? null,
                'trustWorkingDirectory' => ($config['trustWorkingDirectory'] ?? null) instanceof WorkingDirectoryTrust
                    ? $config['trustWorkingDirectory']->value
                    : ($config['trustWorkingDirectory'] ?? null),
                'trustedRoots' => isset($config['trustedRoots'])
                    ? array_map(
                        fn (TrustedRoot|array $root): array => $root instanceof TrustedRoot ? $root->toArray() : $root,
                        $config['trustedRoots'],
                    )
                    : null,
                'additionalDirectories' => $config['additionalDirectories'] ?? null,
                'streaming' => $config['streaming'] ?? null,
                'includeSubAgentStreamingEvents' => $config['includeSubAgentStreamingEvents'] ?? null,
                'mcpServers' => $config['mcpServers'] ?? null,
                'envValueMode' => 'direct',
                'customAgents' => $config['customAgents'] ?? null,
                'customAgentsLocalOnly' => $config['customAgentsLocalOnly'] ?? null,
                'defaultAgent' => $config['defaultAgent'] ?? null,
                'agent' => $config['agent'] ?? null,
                'configDir' => $config['configDir'] ?? null,
                'configDirectory' => $config['configDirectory'] ?? null,
                'enableConfigDiscovery' => $config['enableConfigDiscovery'] ?? null,
                'skillDirectories' => $config['skillDirectories'] ?? null,
                'agentDirectories' => $config['agentDirectories'] ?? null,
                'hookDirectories' => $config['hookDirectories'] ?? null,
                'pluginDirectories' => $config['pluginDirectories'] ?? null,
                'instructionDirectories' => $config['instructionDirectories'] ?? null,
                'disabledSkills' => $config['disabledSkills'] ?? null,
                'infiniteSessions' => $config['infiniteSessions'] ?? null,
                'enableSessionTelemetry' => $config['enableSessionTelemetry'] ?? null,
                'enableGitHubTelemetryForwarding' => $this->onGitHubTelemetry !== null
                    ? true
                    : ($config['enableGitHubTelemetryForwarding'] ?? null),
                'gitHubToken' => $config['gitHubToken'] ?? null,
                'gitHubTokenProviderRegistrationId' => $tokenProviderRegistrationId,
                'cloud' => $config['cloud'] ?? null,
                'canvases' => $config['canvases'] ?? null,
                'requestCanvasRenderer' => $config['requestCanvasRenderer'] ?? null,
                'requestExtensions' => $config['requestExtensions'] ?? null,
                'requireRepositoryTrust' => $config['requireRepositoryTrust'] ?? null,
                'disabledExtensions' => $config['disabledExtensions'] ?? null,
                'extensionSources' => ($config['extensionSources'] ?? null) === []
                    ? new stdClass
                    : ($config['extensionSources'] ?? null),
                'extensionPaths' => $config['extensionPaths'] ?? null,
                'extensionInfo' => $config['extensionInfo'] ?? null,
                'largeOutput' => $config['largeOutput'] ?? null,
                'extensionSdkPath' => $config['extensionSdkPath'] ?? null,
                'requestMcpApps' => ($config['enableMcpApps'] ?? null) === true ? true : null,
                'githubMcpToolConfig' => $this->normalizeGitHubMcpToolConfig($config['githubMcpToolConfig'] ?? null),
                'mcpOAuthTokenStorage' => $config['mcpOAuthTokenStorage'] ?? null,
                'authClientIdMetadataUrl' => $config['authClientIdMetadataUrl'] ?? null,
                'skipEmbeddingRetrieval' => $config['skipEmbeddingRetrieval'] ?? null,
                'embeddingCacheStorage' => $config['embeddingCacheStorage'] ?? null,
                'state' => isset($config['maxImagesRetained']) ? ['maxImagesRetained' => $config['maxImagesRetained']] : null,
                'organizationCustomInstructions' => $config['organizationCustomInstructions'] ?? null,
                'enableOnDemandInstructionDiscovery' => $config['enableOnDemandInstructionDiscovery'] ?? null,
                'includeAdditionalDirectoryInstructions' => $config['includeAdditionalDirectoryInstructions'] ?? null,
                'enableFileHooks' => $config['enableFileHooks'] ?? null,
                'enableHostHooks' => $config['enableHostHooks'] ?? null,
                'sessionLifecycleMode' => ($config['sessionLifecycleMode'] ?? null) instanceof \BackedEnum
                    ? $config['sessionLifecycleMode']->value
                    : ($config['sessionLifecycleMode'] ?? null),
                'enableHostGitOperations' => $config['enableHostGitOperations'] ?? null,
                'enableSessionStore' => $config['enableSessionStore'] ?? null,
                'enableSkills' => $config['enableSkills'] ?? null,
                'enableCitations' => $config['enableCitations'] ?? null,
                'excludedBuiltinAgents' => $config['excludedBuiltinAgents'] ?? null,
                'includedBuiltinAgents' => $config['includedBuiltinAgents'] ?? null,
                'sessionLimits' => $this->normalizeArrayableValue($config['sessionLimits'] ?? null),
                'maxToolTurns' => $this->validateMaxToolTurns($config['maxToolTurns'] ?? null),
                'enableManagedSettings' => $config['enableManagedSettings'] ?? null,
                'excludedManagedSettings' => $config['excludedManagedSettings'] ?? null,
                'enforceManagedModelDefaults' => $config['enforceManagedModelDefaults'] ?? null,
                'managedSettings' => $config['managedSettings'] ?? null,
                'enableFileChangeTracking' => $config['enableFileChangeTracking'] ?? null,
                'disabledMcpServers' => $config['disabledMcpServers'] ?? null,
                'includedBuiltinSkills' => $config['includedBuiltinSkills'] ?? null,
                'hasSkillProvider' => $skillProvider !== null ? true : null,
                'hasSessionFsProvider' => $sessionFsProvider !== null ? true : null,
            ], fn ($v) => $v !== null) + (array_key_exists('defaultProvider', $config) ? ['defaultProvider' => $config['defaultProvider']] : []));
        } catch (Throwable $e) {
            if ($tokenProviderRegistrationId !== null) {
                unset($this->gitHubTokenProviders[$tokenProviderRegistrationId]);
            }
            if ($preRegisteredSessionId !== null) {
                unset($this->sessions[$preRegisteredSessionId]);
                unset($this->bearerTokenProviders[$preRegisteredSessionId]);
            }
            throw $e;
        }

        $sessionId = $response['sessionId'] ?? null;
        if (! is_string($sessionId) || $sessionId === '') {
            if ($preRegisteredSessionId !== null) {
                unset($this->sessions[$preRegisteredSessionId]);
                unset($this->bearerTokenProviders[$preRegisteredSessionId]);
            }
            if ($tokenProviderRegistrationId !== null) {
                unset($this->gitHubTokenProviders[$tokenProviderRegistrationId]);
            }

            throw new RuntimeException('Failed to create session');
        }
        if ($preRegisteredSessionId !== null && $sessionId !== $preRegisteredSessionId) {
            unset($this->sessions[$preRegisteredSessionId]);
            unset($this->bearerTokenProviders[$preRegisteredSessionId]);
            if ($tokenProviderRegistrationId !== null) {
                unset($this->gitHubTokenProviders[$tokenProviderRegistrationId]);
            }

            throw new RuntimeException('Runtime returned a different session ID than requested');
        }
        if ($tokenProviderRegistrationId !== null) {
            $this->gitHubTokenProviders[$tokenProviderRegistrationId]['sessionId'] = $sessionId;
        }
        $workspacePath = $response['workspacePath'] ?? null;
        $capabilities = $response['capabilities'] ?? null;

        $session ??= app(Session::class, [
            'sessionId' => $sessionId,
            'client' => $this->rpcClient,
            'workspacePath' => $workspacePath,
            'managedSettingsEnabled' => ($config['enableManagedSettings'] ?? false) === true
                || array_key_exists('managedSettings', $config),
        ]);
        if ($preRegisteredSessionId === null) {
            $this->registerSessionHandlers($session, $tools, $commands, $config, $hooks);
        }
        $session->setWorkspacePath($workspacePath);
        if ($tokenProviderRegistrationId !== null || $bearerTokenProviders !== []) {
            $session->setOnDisconnected(function () use ($tokenProviderRegistrationId, $sessionId): void {
                if ($tokenProviderRegistrationId !== null) {
                    unset($this->gitHubTokenProviders[$tokenProviderRegistrationId]);
                }
                unset($this->bearerTokenProviders[$sessionId]);
            });
        }
        $session->setCapabilities($capabilities);
        if (($config['autoModeRecovery'] ?? false) === true && ! $session->capabilities()->supportsAutoModeRecovery()) {
            $this->rejectUnsupportedAutoModeRecovery($session, $sessionId, $tokenProviderRegistrationId);
        }
        if (isset($response['permissionModeResult']) && is_array($response['permissionModeResult'])) {
            $session->setPermissionModeResult(PermissionsSetModeResult::fromArray($response['permissionModeResult']));
        }
        $session->registerSkillProvider($skillProvider);
        $session->registerSessionFsProvider($sessionFsProvider);
        if ($preRegisteredSessionId === null && $bearerTokenProviders !== []) {
            $this->bearerTokenProviders[$sessionId] = $bearerTokenProviders;
        }
        $this->sessions[$sessionId] = $session;

        try {
            $this->registerMcpAuthRequestInterest($sessionId, $config);
            $this->applyPostCreateOptionsPatch($sessionId, $session, $config);
            $this->configureHostPolicyPreCheck($session, $config['hostPolicyPreCheck']);
        } catch (Throwable $e) {
            unset($this->sessions[$sessionId]);
            unset($this->bearerTokenProviders[$sessionId]);
            if ($tokenProviderRegistrationId !== null) {
                unset($this->gitHubTokenProviders[$tokenProviderRegistrationId]);
            }
            throw $e;
        }

        CreateSession::dispatch($session);

        return $session;
    }

    /**
     * Resume an existing session.
     *
     * @param  ResumeSessionConfig|array{tools?: array, provider?: array, on_permission_request: callable, on_user_input_request?: callable, on_mcp_auth_request?: callable, hooks?: array, working_directory?: string, streaming?: bool, mcp_servers?: array, custom_agents?: array, skill_directories?: array, disabled_skills?: array, interactiveUser?: bool, autoModeRecovery?: bool, fusionFeedback?: bool, parkOnAutopilotBlock?: bool, autopilot?: AutopilotOptions|array, sandboxConfig?: SandboxConfig|array, sandbox?: SandboxConfig|array}  $config
     *
     * @throws JsonRpcException
     */
    public function resumeSession(string $sessionId, #[SensitiveParameter] ResumeSessionConfig|array $config): CopilotSession
    {
        $trustWorkingDirectory = $config instanceof ResumeSessionConfig
            ? $config->trustWorkingDirectory
            : ($config['trustWorkingDirectory'] ?? null);
        $trustWorkingDirectory = $trustWorkingDirectory instanceof WorkingDirectoryTrust
            ? $trustWorkingDirectory->value
            : $trustWorkingDirectory;

        if ($trustWorkingDirectory !== null && $trustWorkingDirectory !== 'session') {
            throw new InvalidArgumentException("trustWorkingDirectory only supports 'session' on resume.");
        }

        $this->ensureConnected();

        $config = $this->normalizeSessionConfigAliases(is_array($config)
            ? $config
            : [
                ...$config->toArray(),
                'onMcpAuthRequest' => $config->onMcpAuthRequest,
                'memory' => $config->memory,
                'provider' => $config->provider,
                'gitHubTokenProvider' => $config->gitHubTokenProvider,
                'skillProvider' => $config->skillProvider,
                'sessionFsProvider' => $config->sessionFsProvider,
            ]);
        $config = $this->normalizeToolFilters($config);
        $config = $this->applyModeDefaults($config);
        $config['hostPolicyPreCheck'] = $this->normalizeHostPolicyPreCheck($config['hostPolicyPreCheck'] ?? null);
        [$config, $bearerTokenProviders] = $this->extractBearerTokenProviders($config);
        $storeMemory = $this->memoryStoreCallback($config['memory'] ?? null);

        if (isset($config['gitHubToken'], $config['gitHubTokenProvider'])) {
            throw new InvalidArgumentException('gitHubToken and gitHubTokenProvider are mutually exclusive');
        }

        if (! isset($config['onPermissionRequest']) || ! is_callable($config['onPermissionRequest'])) {
            throw new InvalidArgumentException(
                'An onPermissionRequest handler is required when resuming a session. '
                .'For example, to allow all permissions, use new ResumeSessionConfig(onPermissionRequest: PermissionHandler::approveAll()).',
            );
        }

        if (($config['autoModeRecovery'] ?? false) === true && ! is_callable($config['onAutoModeSwitchRequest'] ?? null)) {
            throw new InvalidArgumentException('An onAutoModeSwitchRequest handler is required when autoModeRecovery is enabled.');
        }

        $canvasHandler = $config['canvasHandler'] ?? null;
        $this->validateCanvasHandler($canvasHandler);
        $config['canvases'] = $this->normalizeCanvasDeclarations($config['canvases'] ?? null);

        $skillProvider = $config['skillProvider'] ?? null;
        $this->validateSkillProvider($skillProvider);
        $sessionFsProvider = $config['sessionFsProvider'] ?? null;
        $this->validateSessionFsProvider($sessionFsProvider);
        $sessionFsFactory = $this->resolveSessionFsFactory($config);

        $tokenProviderRegistrationId = $this->registerGitHubTokenProvider(
            $config['gitHubTokenProvider'] ?? null,
            $sessionId,
        );

        $tools = $config['tools'] ?? [];
        $toolsForRequest = array_map(fn ($tool) => array_filter([
            'name' => $tool['name'],
            'description' => $tool['description'] ?? null,
            'parameters' => $tool['parameters'] ?? null,
            'title' => $tool['title'] ?? null,
            'hasHandler' => ($tool['handler'] ?? null) !== null,
            'idempotent' => $tool['idempotent'] ?? null,
            'overridesBuiltInTool' => $tool['overridesBuiltInTool'] ?? null,
            'onlyOverridesBuiltInTool' => $tool['onlyOverridesBuiltInTool'] ?? null,
            'exposure' => $tool['exposure'] ?? null,
            'targetBinding' => ToolTargetBinding::forRequest($tool['targetBinding'] ?? null),
            'skipPermission' => $tool['skipPermission'] ?? null,
            'defer' => $tool['defer'] ?? null,
            'metadata' => $tool['metadata'] ?? null,
            'isTerminal' => $tool['isTerminal'] ?? null,
            'namespace' => $tool['namespace'] ?? null,
        ], fn ($v) => $v !== null), $tools);

        $commands = $config['commands'] ?? [];
        $commandsForRequest = $this->normalizeCommandsForRequest($commands);

        $hooks = $config['hooks'] ?? null;
        $hasHooks = $hooks !== null && ! empty(array_filter(
            is_array($hooks) ? $hooks : $hooks->toArray(),
        ));

        // Register callback handlers before resume: the runtime can issue
        // session-scoped requests while replaying persisted workspace state.
        $session = app(Session::class, [
            'sessionId' => $sessionId,
            'client' => $this->rpcClient,
            'managedSettingsEnabled' => ($config['enableManagedSettings'] ?? false) === true
                || array_key_exists('managedSettings', $config),
        ]);
        if ($sessionFsFactory !== null) {
            try {
                $sessionFsProvider = $this->createSessionFsProviderFor($session, $sessionFsFactory);
            } catch (Throwable $e) {
                if ($tokenProviderRegistrationId !== null) {
                    unset($this->gitHubTokenProviders[$tokenProviderRegistrationId]);
                }
                throw $e;
            }
        }
        $session->registerSkillProvider($skillProvider);
        $session->registerSessionFsProvider($sessionFsProvider);
        $this->registerSessionHandlers($session, $tools, $commands, $config, $hooks);
        $pendingHostPolicyResumeKey = spl_object_id($session);
        $pendingHostPolicyResume = [
            'session' => $session,
            'previous' => $this->sessions[$sessionId] ?? null,
            'revision' => $config['hostPolicyPreCheck']?->policyRevision,
        ];
        $this->pendingHostPolicyResumes[$pendingHostPolicyResumeKey] = $pendingHostPolicyResume;
        $this->sessions[$sessionId] = $session;
        unset($this->bearerTokenProviders[$sessionId]);
        if ($bearerTokenProviders !== []) {
            $this->bearerTokenProviders[$sessionId] = $bearerTokenProviders;
        }

        try {
            $response = $this->rpcClient->request('session.resume', array_filter([
                ...TraceContext::get(),
                'sessionId' => $sessionId,
                'allowedModels' => $config['allowedModels'] ?? null,
                'clientName' => $config['clientName'] ?? null,
                'interactiveUser' => $config['interactiveUser'] ?? null,
                'model' => $config['model'] ?? null,
                'reasoningEffort' => $config['reasoningEffort'] ?? null,
                'allowMultipleToolCalls' => $config['allowMultipleToolCalls'] ?? null,
                'permissionMode' => ($config['permissionMode'] ?? null) instanceof \BackedEnum
                    ? $config['permissionMode']->value
                    : ($config['permissionMode'] ?? null),
                'permissions' => ($config['parkOnAutopilotBlock'] ?? false) === true
                    ? ['parkOnAutopilotBlock' => true]
                    : null,
                'reasoningSummary' => $config['reasoningSummary'] ?? null,
                'isExperimentalMode' => $config['enableExperimentalMode'] ?? null,
                'contextTier' => $config['contextTier'] ?? null,
                'modelCapabilities' => $config['modelCapabilities'] ?? null,
                'tools' => $toolsForRequest ?: null,
                'commands' => $commandsForRequest,
                'systemMessage' => $config['systemMessage'] ?? null,
                'availableTools' => $config['availableTools'] ?? null,
                'excludedTools' => $config['excludedTools'] ?? null,
                'toolFilterPrecedence' => 'excluded',
                'provider' => $this->normalizeArrayableValue($config['provider'] ?? null),
                'toolSearch' => $this->normalizeArrayableValue($config['toolSearch'] ?? null),
                'providers' => $this->normalizeArrayableValue($config['providers'] ?? null),
                'models' => $this->normalizeArrayableValue($config['models'] ?? null),
                'serviceTier' => $this->normalizeArrayableValue($config['serviceTier'] ?? null),
                'memory' => $this->normalizeArrayableValue($this->memoryConfigurationForRequest($config['memory'] ?? null)),
                'hasMemoryStore' => $storeMemory !== null ? true : null,
                'imageGeneration' => $this->normalizeArrayableValue($config['imageGeneration'] ?? null),
                'programmaticToolCalling' => $this->normalizeArrayableValue($config['programmaticToolCalling'] ?? null),
                'canvasProvider' => $this->normalizeArrayableValue($config['canvasProvider'] ?? null),
                'featureFlags' => $config['featureFlags'] ?? null,
                'expAssignments' => $this->normalizeArrayableValue($config['expAssignments'] ?? null),
                'diagnostics' => $config['diagnostics'] ?? null,
                'sandboxConfig' => $this->normalizeArrayableValue($config['sandboxConfig'] ?? $config['sandbox'] ?? null),
                'autopilot' => $this->normalizeAutopilotOptions($config['autopilot'] ?? null),
                'capi' => $this->normalizeCapiSessionOptions($config['capi'] ?? null),
                'requestPermission' => isset($config['onPermissionRequest']),
                'requestUserInput' => isset($config['onUserInputRequest']),
                'requestShellAuthentication' => isset($config['onShellAuthenticationRequest']),
                'requestElicitation' => isset($config['onElicitationRequest']),
                'askUserVariant' => ($config['askUserVariant'] ?? null) instanceof \BackedEnum
                    ? $config['askUserVariant']->value
                    : ($config['askUserVariant'] ?? null),
                'requestExitPlanMode' => isset($config['onExitPlanModeRequest']),
                'requestAutoModeSwitch' => isset($config['onAutoModeSwitchRequest']),
                'requestAutoModeRecovery' => ($config['autoModeRecovery'] ?? false) === true ? true : null,
                'requestFusionFeedback' => ($config['fusionFeedback'] ?? false) === true ? true : null,
                'hooks' => $hasHooks,
                'workingDirectory' => $config['workingDirectory'] ?? null,
                'trustWorkingDirectory' => ($config['trustWorkingDirectory'] ?? null) instanceof WorkingDirectoryTrust
                    ? $config['trustWorkingDirectory']->value
                    : ($config['trustWorkingDirectory'] ?? null),
                'trustedRoots' => isset($config['trustedRoots'])
                    ? array_map(
                        fn (TrustedRoot|array $root): array => $root instanceof TrustedRoot ? $root->toArray() : $root,
                        $config['trustedRoots'],
                    )
                    : null,
                'additionalDirectories' => $config['additionalDirectories'] ?? null,
                'streaming' => $config['streaming'] ?? null,
                'includeSubAgentStreamingEvents' => $config['includeSubAgentStreamingEvents'] ?? null,
                'mcpServers' => $config['mcpServers'] ?? null,
                'envValueMode' => 'direct',
                'customAgents' => $config['customAgents'] ?? null,
                'customAgentsLocalOnly' => $config['customAgentsLocalOnly'] ?? null,
                'defaultAgent' => $config['defaultAgent'] ?? null,
                'agent' => $config['agent'] ?? null,
                'configDir' => $config['configDir'] ?? null,
                'configDirectory' => $config['configDirectory'] ?? null,
                'enableConfigDiscovery' => $config['enableConfigDiscovery'] ?? null,
                'skillDirectories' => $config['skillDirectories'] ?? null,
                'agentDirectories' => $config['agentDirectories'] ?? null,
                'hookDirectories' => $config['hookDirectories'] ?? null,
                'pluginDirectories' => $config['pluginDirectories'] ?? null,
                'instructionDirectories' => $config['instructionDirectories'] ?? null,
                'disabledSkills' => $config['disabledSkills'] ?? null,
                'disableResume' => $config['suppressResumeEvent'] ?? $config['disableResume'] ?? null,
                'continuePendingWork' => $config['continuePendingWork'] ?? null,
                'openCanvases' => $config['openCanvases'] ?? null,
                'allowTranscriptRecovery' => $config['allowTranscriptRecovery'] ?? null,
                'enableSessionTelemetry' => $config['enableSessionTelemetry'] ?? null,
                'enableGitHubTelemetryForwarding' => $this->onGitHubTelemetry !== null
                    ? true
                    : ($config['enableGitHubTelemetryForwarding'] ?? null),
                'gitHubToken' => $config['gitHubToken'] ?? null,
                'gitHubTokenProviderRegistrationId' => $tokenProviderRegistrationId,
                'canvases' => $config['canvases'] ?? null,
                'requestCanvasRenderer' => $config['requestCanvasRenderer'] ?? null,
                'requestExtensions' => $config['requestExtensions'] ?? null,
                'requireRepositoryTrust' => $config['requireRepositoryTrust'] ?? null,
                'disabledExtensions' => $config['disabledExtensions'] ?? null,
                'extensionSources' => ($config['extensionSources'] ?? null) === []
                    ? new stdClass
                    : ($config['extensionSources'] ?? null),
                'extensionPaths' => $config['extensionPaths'] ?? null,
                'extensionInfo' => $config['extensionInfo'] ?? null,
                'largeOutput' => $config['largeOutput'] ?? null,
                'extensionSdkPath' => $config['extensionSdkPath'] ?? null,
                'requestMcpApps' => ($config['enableMcpApps'] ?? null) === true ? true : null,
                'githubMcpToolConfig' => $this->normalizeGitHubMcpToolConfig($config['githubMcpToolConfig'] ?? null),
                'mcpOAuthTokenStorage' => $config['mcpOAuthTokenStorage'] ?? null,
                'authClientIdMetadataUrl' => $config['authClientIdMetadataUrl'] ?? null,
                'skipEmbeddingRetrieval' => $config['skipEmbeddingRetrieval'] ?? null,
                'embeddingCacheStorage' => $config['embeddingCacheStorage'] ?? null,
                'state' => isset($config['maxImagesRetained']) ? ['maxImagesRetained' => $config['maxImagesRetained']] : null,
                'organizationCustomInstructions' => $config['organizationCustomInstructions'] ?? null,
                'enableOnDemandInstructionDiscovery' => $config['enableOnDemandInstructionDiscovery'] ?? null,
                'includeAdditionalDirectoryInstructions' => $config['includeAdditionalDirectoryInstructions'] ?? null,
                'enableFileHooks' => $config['enableFileHooks'] ?? null,
                'enableHostHooks' => $config['enableHostHooks'] ?? null,
                'sessionLifecycleMode' => ($config['sessionLifecycleMode'] ?? null) instanceof \BackedEnum
                    ? $config['sessionLifecycleMode']->value
                    : ($config['sessionLifecycleMode'] ?? null),
                'enableHostGitOperations' => $config['enableHostGitOperations'] ?? null,
                'enableSessionStore' => $config['enableSessionStore'] ?? null,
                'enableSkills' => $config['enableSkills'] ?? null,
                'enableCitations' => $config['enableCitations'] ?? null,
                'excludedBuiltinAgents' => $config['excludedBuiltinAgents'] ?? null,
                'includedBuiltinAgents' => $config['includedBuiltinAgents'] ?? null,
                'sessionLimits' => $this->normalizeArrayableValue($config['sessionLimits'] ?? null),
                'maxToolTurns' => $this->validateMaxToolTurns($config['maxToolTurns'] ?? null),
                'enableManagedSettings' => $config['enableManagedSettings'] ?? null,
                'excludedManagedSettings' => $config['excludedManagedSettings'] ?? null,
                'enforceManagedModelDefaults' => $config['enforceManagedModelDefaults'] ?? null,
                'managedSettings' => $config['managedSettings'] ?? null,
                'enableFileChangeTracking' => $config['enableFileChangeTracking'] ?? null,
                'disabledMcpServers' => $config['disabledMcpServers'] ?? null,
                'includedBuiltinSkills' => $config['includedBuiltinSkills'] ?? null,
                'hasSkillProvider' => $skillProvider !== null ? true : null,
                'hasSessionFsProvider' => $sessionFsProvider !== null ? true : null,
            ], fn ($v) => $v !== null) + (array_key_exists('defaultProvider', $config) ? ['defaultProvider' => $config['defaultProvider']] : []));
        } catch (Throwable $e) {
            if ($tokenProviderRegistrationId !== null) {
                unset($this->gitHubTokenProviders[$tokenProviderRegistrationId]);
            }
            unset($this->sessions[$sessionId]);
            unset($this->bearerTokenProviders[$sessionId]);
            throw $e;
        } finally {
            unset($this->pendingHostPolicyResumes[$pendingHostPolicyResumeKey]);
        }

        $resumedSessionId = $response['sessionId'] ?? null;
        if (! is_string($resumedSessionId) || $resumedSessionId === '') {
            if ($tokenProviderRegistrationId !== null) {
                unset($this->gitHubTokenProviders[$tokenProviderRegistrationId]);
            }
            unset($this->sessions[$sessionId]);
            unset($this->bearerTokenProviders[$sessionId]);

            throw new RuntimeException('Failed to resume session');
        }
        if ($resumedSessionId !== $sessionId) {
            if ($tokenProviderRegistrationId !== null) {
                unset($this->gitHubTokenProviders[$tokenProviderRegistrationId]);
            }
            unset($this->sessions[$sessionId]);
            unset($this->bearerTokenProviders[$sessionId]);

            throw new RuntimeException('Runtime returned a different session ID than requested');
        }
        $workspacePath = $response['workspacePath'] ?? null;
        $capabilities = $response['capabilities'] ?? null;

        $session->setWorkspacePath($workspacePath);
        if (is_array($response['openCanvases'] ?? null)) {
            $session->setOpenCanvases($response['openCanvases']);
        }
        if (isset($response['transcriptRecovery']) && is_array($response['transcriptRecovery'])) {
            $session->setTranscriptRecovery(TranscriptRecovery::fromArray($response['transcriptRecovery']));
        }
        if ($tokenProviderRegistrationId !== null || $bearerTokenProviders !== []) {
            $session->setOnDisconnected(function () use ($tokenProviderRegistrationId, $sessionId): void {
                if ($tokenProviderRegistrationId !== null) {
                    unset($this->gitHubTokenProviders[$tokenProviderRegistrationId]);
                }
                unset($this->bearerTokenProviders[$sessionId]);
            });
        }
        $session->setCapabilities($capabilities);
        if (($config['autoModeRecovery'] ?? false) === true && ! $session->capabilities()->supportsAutoModeRecovery()) {
            $this->rejectUnsupportedAutoModeRecovery($session, $resumedSessionId, $tokenProviderRegistrationId);
        }
        if (isset($response['permissionModeResult']) && is_array($response['permissionModeResult'])) {
            $session->setPermissionModeResult(PermissionsSetModeResult::fromArray($response['permissionModeResult']));
        }
        $this->sessions[$resumedSessionId] = $session;

        $this->pendingHostPolicyResumes[$pendingHostPolicyResumeKey] = $pendingHostPolicyResume;
        try {
            $this->registerMcpAuthRequestInterest($resumedSessionId, $config);

            if (! empty($config['mcpServers'])) {
                $this->rpcClient->request('session.mcp.reloadWithConfig', [
                    'sessionId' => $resumedSessionId,
                    'config' => ['mcpServers' => $config['mcpServers']],
                ]);
            }

            $this->applyPostCreateOptionsPatch($resumedSessionId, $session, $config);
            $this->configureHostPolicyPreCheck($session, $config['hostPolicyPreCheck']);
        } catch (Throwable $e) {
            unset($this->sessions[$resumedSessionId]);
            unset($this->bearerTokenProviders[$resumedSessionId]);
            if ($tokenProviderRegistrationId !== null) {
                unset($this->gitHubTokenProviders[$tokenProviderRegistrationId]);
            }
            throw $e;
        } finally {
            unset($this->pendingHostPolicyResumes[$pendingHostPolicyResumeKey]);
        }

        ResumeSession::dispatch($session);

        return $session;
    }

    /**
     * Normalize the githubMcpToolConfig option into a plain array for the RPC payload.
     */
    private function normalizeGitHubMcpToolConfig(GitHubMcpToolConfig|array|null $config): ?array
    {
        if ($config === null) {
            return null;
        }

        return $config instanceof GitHubMcpToolConfig ? $config->toArray() : $config;
    }

    /**
     * Normalize provider-scoped CAPI options into a plain array for the RPC payload.
     */
    private function normalizeCapiSessionOptions(CapiSessionOptions|array|null $config): ?array
    {
        if ($config === null) {
            return null;
        }

        return $config instanceof CapiSessionOptions ? $config->toArray() : $config;
    }

    /**
     * Normalize autopilot options while omitting unset values.
     */
    private function normalizeAutopilotOptions(AutopilotOptions|array|null $options): ?array
    {
        if ($options === null) {
            return null;
        }

        $options = $options instanceof AutopilotOptions ? $options->toArray() : $options;
        $options = array_filter($options, fn ($value) => $value !== null);

        return $options === [] ? null : $options;
    }

    private function validateMaxToolTurns(mixed $value): ?int
    {
        if ($value !== null && (! is_int($value) || $value < 0 || $value > 4294967295)) {
            throw new InvalidArgumentException('maxToolTurns must be an unsigned 32-bit integer.');
        }

        return $value;
    }

    private function normalizeArrayableValue(mixed $value): mixed
    {
        if ($value instanceof Arrayable) {
            return $this->normalizeArrayableValue($value->toArray());
        }

        if (! is_array($value)) {
            return $value;
        }

        return array_map(fn ($item) => $this->normalizeArrayableValue($item), $value);
    }

    private function memoryStoreCallback(mixed $memory): ?Closure
    {
        if ($memory instanceof MemoryConfiguration) {
            if ($memory->storeMemory !== null && $memory->enabled !== true) {
                throw new InvalidArgumentException('memory.storeMemory requires memory.enabled to be true.');
            }

            return $memory->storeMemory;
        }

        if (! is_array($memory) || ! array_key_exists('storeMemory', $memory)) {
            return null;
        }

        $storeMemory = $memory['storeMemory'];
        if ($storeMemory !== null && ! $storeMemory instanceof Closure) {
            throw new InvalidArgumentException('memory.storeMemory must be a Closure.');
        }

        if ($storeMemory !== null && ($memory['enabled'] ?? null) !== true) {
            throw new InvalidArgumentException('memory.storeMemory requires memory.enabled to be true.');
        }

        return $storeMemory;
    }

    private function memoryConfigurationForRequest(mixed $memory): mixed
    {
        if (is_array($memory)) {
            unset($memory['storeMemory']);
        }

        return $memory;
    }

    /**
     * @return array{array, array<string, callable(array{providerName: string, sessionId: string}): string>}
     */
    private function extractBearerTokenProviders(#[SensitiveParameter] array $config): array
    {
        $providers = [];
        $provider = $config['provider'] ?? null;

        if (is_array($provider)) {
            ProviderConfig::assertValidApiKeyCommand($provider['apiKeyCommand'] ?? null);
        }

        $providerConfig = $provider instanceof ProviderConfig ? $provider->toArray() : $provider;
        $bearerTokenProvider = $provider instanceof ProviderConfig
            ? $provider->bearerTokenProvider
            : (is_array($provider) ? ($provider['bearerTokenProvider'] ?? null) : null);

        if ($bearerTokenProvider !== null) {
            if (! is_callable($bearerTokenProvider)) {
                throw new InvalidArgumentException('provider.bearerTokenProvider must be callable');
            }

            $providers['default'] = $bearerTokenProvider;
            unset($providerConfig['bearerTokenProvider']);
            $providerConfig['hasBearerTokenProvider'] = true;
            $config['provider'] = $providerConfig;
        }

        if (is_array($config['providers'] ?? null)) {
            foreach ($config['providers'] as $index => $namedProvider) {
                $namedProviderConfig = $namedProvider instanceof NamedProviderConfig
                    ? $namedProvider->toArray()
                    : $namedProvider;
                $bearerTokenProvider = $namedProvider instanceof NamedProviderConfig
                    ? $namedProvider->bearerTokenProvider
                    : (is_array($namedProvider) ? ($namedProvider['bearerTokenProvider'] ?? null) : null);

                if ($bearerTokenProvider === null) {
                    continue;
                }

                if (! is_callable($bearerTokenProvider)) {
                    throw new InvalidArgumentException("providers.{$index}.bearerTokenProvider must be callable");
                }

                $providerName = $namedProvider instanceof NamedProviderConfig
                    ? $namedProvider->name
                    : ($namedProvider['name'] ?? null);

                if (! is_string($providerName)) {
                    throw new InvalidArgumentException("providers.{$index}.name must be a string");
                }

                $providers[$providerName] = $bearerTokenProvider;
                unset($namedProviderConfig['bearerTokenProvider']);
                $namedProviderConfig['hasBearerTokenProvider'] = true;
                $config['providers'][$index] = $namedProviderConfig;
            }
        }

        return [$config, $providers];
    }

    private function registerGitHubTokenProvider(?callable $provider, ?string $sessionId = null): ?string
    {
        if ($provider === null) {
            return null;
        }

        $registrationId = (string) Str::uuid();
        $this->gitHubTokenProviders[$registrationId] = [
            'provider' => $provider,
            'sessionId' => $sessionId,
        ];

        return $registrationId;
    }

    /**
     * Register session handlers before the RPC whenever the session ID is known.
     */
    private function registerSessionHandlers(Session $session, array $tools, array $commands, array $config, mixed $hooks): void
    {
        $session->registerTools($tools);
        $session->registerCommands($commands);
        $session->registerPermissionHandler($config['onPermissionRequest']);

        if ($config['hostPolicyPreCheck'] !== null) {
            $session->registerHostPolicyPreCheckHandler($config['hostPolicyPreCheck']->onRequest);
        }

        $storeMemory = $this->memoryStoreCallback($config['memory'] ?? null);
        if ($storeMemory !== null) {
            $session->registerMemoryStoreHandler($storeMemory);
            $this->rpcClient->setRequestHandler(
                'memoryStore.store',
                fn (array $params, CancellationToken $token) => $this->handleMemoryStore($params, $token),
            );
        }

        if (isset($config['canvasHandler']) || isset($config['canvases'])) {
            $session->registerCanvasHandler($config['canvasHandler'] ?? null, $config['canvases'] ?? null);
        }

        foreach ([
            'onUserInputRequest' => 'registerUserInputHandler',
            'onShellAuthenticationRequest' => 'registerShellAuthenticationHandler',
            'onElicitationRequest' => 'registerElicitationHandler',
            'onExitPlanModeRequest' => 'registerExitPlanModeHandler',
            'onAutoModeSwitchRequest' => 'registerAutoModeSwitchHandler',
            'onMcpAuthRequest' => 'registerMcpAuthHandler',
        ] as $option => $method) {
            if (isset($config[$option]) && is_callable($config[$option])) {
                $session->{$method}($config[$option]);
            }
        }

        if ($hooks !== null) {
            $session->registerHooks($hooks);
        }

        if (isset($config['onEvent']) && is_callable($config['onEvent'])) {
            $session->on($config['onEvent']);
        }
    }

    private function normalizeHostPolicyPreCheck(mixed $options): ?HostPolicyPreCheckOptions
    {
        if ($options === null || $options instanceof HostPolicyPreCheckOptions) {
            return $options;
        }

        if (! is_array($options)) {
            throw new InvalidArgumentException('hostPolicyPreCheck must be a HostPolicyPreCheckOptions instance or array.');
        }

        return HostPolicyPreCheckOptions::fromArray($options);
    }

    private function configureHostPolicyPreCheck(Session $session, ?HostPolicyPreCheckOptions $options): void
    {
        if ($options === null) {
            return;
        }

        try {
            $capabilities = $session->rpc()->permissions()->getCapabilities();
        } catch (JsonRpcException $e) {
            if ($e->code === -32601) {
                return;
            }

            throw $e;
        }

        if ($capabilities->hostPolicyPreCheck === true) {
            $session->rpc()->permissions()->configure([
                'hostPolicyPreCheck' => ['enabled' => true, 'policyRevision' => $options->policyRevision],
            ]);
        }
    }

    private function validateCanvasHandler(mixed $handler): void
    {
        if ($handler !== null && ! $handler instanceof CanvasHandler) {
            throw new InvalidArgumentException('canvasHandler must be an instance of '.CanvasHandler::class.'.');
        }
    }

    private function normalizeCanvasDeclarations(mixed $canvases): ?array
    {
        if ($canvases === null) {
            return null;
        }

        if (! is_array($canvases)) {
            throw new InvalidArgumentException('canvases must be an array of CanvasDeclaration instances or arrays.');
        }

        $declarations = [];

        foreach ($canvases as $canvas) {
            if ($canvas instanceof CanvasDeclaration) {
                $declaration = $canvas;
            } elseif (is_array($canvas)) {
                $declaration = CanvasDeclaration::fromArray($canvas);
            } else {
                throw new InvalidArgumentException('Each canvas must be a CanvasDeclaration instance or an array.');
            }

            if ($declaration->id === '') {
                throw new InvalidArgumentException('Canvas declaration ids must not be empty.');
            }

            if (array_key_exists($declaration->id, $declarations)) {
                throw new InvalidArgumentException("Canvas id \"{$declaration->id}\" is declared more than once.");
            }

            $declarations[$declaration->id] = $declaration->toArray();
        }

        return array_values($declarations);
    }

    private function registerMcpAuthRequestInterest(string $sessionId, array $config): void
    {
        if (! isset($config['onMcpAuthRequest']) || ! is_callable($config['onMcpAuthRequest'])) {
            return;
        }

        $this->rpcClient->request('session.eventLog.registerInterest', [
            'sessionId' => $sessionId,
            'eventType' => 'mcp.oauth_required',
        ]);
    }

    private function rejectUnsupportedAutoModeRecovery(
        Session $session,
        string $sessionId,
        ?string $tokenProviderRegistrationId,
    ): never {
        $disconnectException = null;

        try {
            $session->disconnect();
        } catch (Throwable $e) {
            $disconnectException = $e;
        }

        unset($this->sessions[$sessionId], $this->bearerTokenProviders[$sessionId]);
        if ($tokenProviderRegistrationId !== null) {
            unset($this->gitHubTokenProviders[$tokenProviderRegistrationId]);
        }

        if ($disconnectException !== null) {
            throw new RuntimeException('The runtime does not support autoModeRecovery.', previous: $disconnectException);
        }

        throw new RuntimeException('The runtime does not support autoModeRecovery.');
    }

    private function acquireGitHubToken(array $params): array
    {
        $registrationId = $params['registrationId'] ?? null;
        $registration = $registrationId !== null ? ($this->gitHubTokenProviders[$registrationId] ?? null) : null;

        if ($registration === null) {
            throw new RuntimeException("No GitHub token provider registered for registration ID \"{$registrationId}\"");
        }

        $result = ($registration['provider'])([
            'host' => $params['host'] ?? '',
            'sessionId' => $params['sessionId'] ?? $registration['sessionId'],
            'reason' => $params['reason'] ?? 'initial',
        ]);

        if ($result instanceof Arrayable) {
            $result = $result->toArray();
        }

        if (! is_array($result)) {
            throw new UnexpectedValueException('GitHub token provider must return an array result');
        }

        return $result;
    }

    private function acquireProviderToken(array $params): array
    {
        $request = ProviderTokenAcquireRequest::fromArray($params);
        $provider = $this->bearerTokenProviders[$request->sessionId][$request->providerName] ?? null;

        if ($provider === null) {
            throw new RuntimeException(
                "No bearer-token provider registered for provider \"{$request->providerName}\"",
            );
        }

        $token = $provider([
            'providerName' => $request->providerName,
            'sessionId' => $request->sessionId,
        ]);

        return (new ProviderTokenAcquireResult(token: $token))->toArray();
    }

    private function acquireEntraToken(array $params, CancellationToken $token): array
    {
        try {
            if ($token->isCancellationRequested()) {
                throw new JsonRpcException(-32800, 'Entra token acquisition cancelled');
            }

            $result = ($this->entra->tokenProvider)(EntraTokenAcquireRequest::fromArray($params['request']), $token);

            if ($token->isCancellationRequested()) {
                throw new JsonRpcException(-32800, 'Entra token acquisition cancelled');
            }

            if ($result instanceof EntraTokenAcquireResult) {
                return $result->toArray();
            }

            if (is_array($result)) {
                return $result;
            }
        } catch (Throwable) {
            if ($token->isCancellationRequested()) {
                throw new JsonRpcException(-32800, 'Entra token acquisition cancelled');
            }
        }

        throw new RuntimeException('Entra token provider failed');
    }

    private function resolveNetworkProxy(array $params, CancellationToken $token): array|stdClass
    {
        $request = NetworkResolveProxyRequest::fromArray($params);
        $result = $this->network['resolveProxy']($request, $token);

        if ($result !== null && ! is_string($result)) {
            throw new UnexpectedValueException('network.resolveProxy callback must return a string or null.');
        }

        return $result === null
            ? new stdClass
            : (new NetworkResolveProxyResult(proxy: $result))->toArray();
    }

    private function authenticateNetworkNegotiate(array $params, CancellationToken $token): array|stdClass
    {
        $request = NetworkAuthenticateNegotiateRequest::fromArray($params);
        $result = $this->network['authenticateNegotiate']($request, $token);

        if ($result !== null && ! is_string($result)) {
            throw new UnexpectedValueException(
                'network.authenticateNegotiate callback must return a string or null.',
            );
        }

        return $result === null
            ? new stdClass
            : (new NetworkAuthenticateNegotiateResult(token: $result))->toArray();
    }

    private function authenticateNetworkBasic(array $params, CancellationToken $token): array|stdClass
    {
        $request = NetworkAuthenticateBasicRequest::fromArray($params);
        $result = $this->network['authenticateBasic']($request, $token);

        if ($result === null) {
            return new stdClass;
        }

        if (is_array($result)) {
            foreach (['username', 'password'] as $field) {
                if (isset($result[$field]) && ! is_string($result[$field])) {
                    throw new UnexpectedValueException('network.authenticateBasic callback must return credentials or null.');
                }
            }

            $result = NetworkAuthenticateBasicResult::fromArray($result);
        }

        if (! $result instanceof NetworkAuthenticateBasicResult) {
            throw new UnexpectedValueException('network.authenticateBasic callback must return credentials or null.');
        }

        $credentials = $result->toArray();

        return $credentials === [] ? new stdClass : $credentials;
    }

    protected function forgetGitHubTokenProviderForSession(string $sessionId): void
    {
        unset($this->bearerTokenProviders[$sessionId]);

        foreach ($this->gitHubTokenProviders as $registrationId => $registration) {
            if ($registration['sessionId'] === $sessionId) {
                unset($this->gitHubTokenProviders[$registrationId]);
            }
        }
    }

    private function applyPostCreateOptionsPatch(string $sessionId, Session $session, array $config): void
    {
        $patch = array_filter([
            'skipCustomInstructions' => $config['skipCustomInstructions'] ?? (
                $this->mode === CopilotClientMode::Empty ? true : null
            ),
            'customAgentsLocalOnly' => $config['customAgentsLocalOnly'] ?? (
                $this->mode === CopilotClientMode::Empty ? true : null
            ),
            'coauthorEnabled' => $config['coauthorEnabled'] ?? (
                $this->mode === CopilotClientMode::Empty ? false : null
            ),
            'manageScheduleEnabled' => $config['manageScheduleEnabled'] ?? (
                $this->mode === CopilotClientMode::Empty ? false : null
            ),
            'suppressCustomAgentPrompt' => $config['suppressCustomAgentPrompt'] ?? null,
            'autopilot' => $this->normalizeAutopilotOptions($config['autopilot'] ?? null),
            'installedPlugins' => $this->mode === CopilotClientMode::Empty ? [] : null,
            'includedBuiltinSkills' => $this->mode === CopilotClientMode::Empty
                ? ($config['includedBuiltinSkills'] ?? [])
                : null,
        ], fn ($value) => $value !== null);

        if ($patch === []) {
            return;
        }

        try {
            $response = $this->rpcClient->request('session.options.update', [
                'sessionId' => $sessionId,
                ...$patch,
            ]);

            if (($response['success'] ?? true) === false) {
                throw new RuntimeException('Failed to update session options');
            }
        } catch (Throwable $e) {
            unset($this->sessions[$sessionId]);

            try {
                $session->disconnect();
            } catch (Throwable $cleanupException) {
                report($cleanupException);
            }

            throw $e;
        }
    }

    /**
     * Normalize a commands array into the format expected by the JSON-RPC request.
     *
     * Accepts plain arrays, objects with toArray(), or JsonSerializable objects.
     * Entries missing a 'name' key are filtered out.
     *
     * @param  array<array{name: string, handler: Closure}|CommandDefinition>  $commands
     * @return list<array{name: string, description?: string}>|null
     */
    private function normalizeCommandsForRequest(array $commands): ?array
    {
        $normalized = array_map(function ($cmd) {
            if ($cmd instanceof Arrayable) {
                $cmd = $cmd->toArray();
            }

            if (! is_array($cmd) || ! isset($cmd['name']) || ! is_string($cmd['name'])) {
                return null;
            }

            $name = trim($cmd['name']);
            if ($name === '') {
                return null;
            }

            $description = null;
            if (array_key_exists('description', $cmd) && is_string($cmd['description'])) {
                $description = $cmd['description'];
            }

            $result = ['name' => $name];
            if ($description !== null) {
                $result['description'] = $description;
            }

            return $result;
        }, $commands);

        return array_values(array_filter($normalized)) ?: null;
    }

    private function normalizeSessionConfigAliases(array $config): array
    {
        if (! isset($config['onMcpAuthRequest']) && isset($config['on_mcp_auth_request'])) {
            $config['onMcpAuthRequest'] = $config['on_mcp_auth_request'];
        }

        if (! isset($config['onExitPlanModeRequest']) && isset($config['onExitPlanMode'])) {
            $config['onExitPlanModeRequest'] = $config['onExitPlanMode'];
        }

        if (! isset($config['onAutoModeSwitchRequest']) && isset($config['onAutoModeSwitch'])) {
            $config['onAutoModeSwitchRequest'] = $config['onAutoModeSwitch'];
        }

        if (! isset($config['disableResume']) && isset($config['suppressResumeEvent'])) {
            $config['disableResume'] = $config['suppressResumeEvent'];
        }

        return $config;
    }

    private function normalizeToolFilters(array $config): array
    {
        foreach (['availableTools', 'excludedTools'] as $field) {
            $filters = $config[$field] ?? null;

            if ($filters === null) {
                continue;
            }

            if ($filters instanceof ToolSet) {
                $filters = $filters->toArray();
            } elseif (is_string($filters)) {
                throw new InvalidArgumentException(
                    "{$field} must be a ToolSet or array of source-qualified filters, not a string.",
                );
            } elseif (! is_array($filters)) {
                throw new InvalidArgumentException("{$field} must be a ToolSet or array of source-qualified filters.");
            }

            $filters = array_values($filters);

            foreach ($filters as $filter) {
                if (! is_string($filter)) {
                    throw new InvalidArgumentException("{$field} entries must be strings.");
                }
                if ($filter === '*') {
                    throw new InvalidArgumentException(
                        "Invalid {$field} entry '*': there is no bare wildcard. Use a source-qualified filter such as 'builtin:*'.",
                    );
                }
            }

            $config[$field] = $filters;
        }

        return $config;
    }

    private function applyModeDefaults(array $config): array
    {
        if ($this->mode !== CopilotClientMode::Empty) {
            return $config;
        }

        if (($config['availableTools'] ?? null) === null) {
            throw new InvalidArgumentException('availableTools is required when mode is "empty".');
        }

        foreach ([
            'enableSessionTelemetry' => false,
            'mcpOAuthTokenStorage' => 'in-memory',
            'skipEmbeddingRetrieval' => true,
            'embeddingCacheStorage' => 'in-memory',
            'enableOnDemandInstructionDiscovery' => false,
            'enableFileHooks' => false,
            'enableHostGitOperations' => false,
            'enableSessionStore' => false,
            'enableSkills' => false,
            'memory' => ['enabled' => false],
            'customAgentsLocalOnly' => true,
            'enableExperimentalMode' => false,
        ] as $key => $default) {
            if (($config[$key] ?? null) === null) {
                $config[$key] = $default;
            }
        }

        $config['systemMessage'] = $this->systemMessageForEmptyMode($config['systemMessage'] ?? null);

        return $config;
    }

    private function systemMessageForEmptyMode(mixed $systemMessage): array
    {
        if ($systemMessage instanceof Arrayable) {
            $systemMessage = $systemMessage->toArray();
        }

        if ($systemMessage === null) {
            return [
                'mode' => 'customize',
                'sections' => ['environment_context' => ['action' => 'remove']],
            ];
        }

        if (! is_array($systemMessage)) {
            throw new InvalidArgumentException('systemMessage must be an array or Arrayable value.');
        }

        if (($systemMessage['mode'] ?? null) === 'replace') {
            return $systemMessage;
        }

        $sections = $systemMessage['sections'] ?? [];
        $sections = is_array($sections) ? $sections : [];

        if (($systemMessage['mode'] ?? null) === 'customize') {
            if (array_key_exists('environment_context', $sections)) {
                return $systemMessage;
            }

            $systemMessage['sections'] = [
                ...$sections,
                'environment_context' => ['action' => 'remove'],
            ];

            return $systemMessage;
        }

        return array_filter([
            'mode' => 'customize',
            'content' => $systemMessage['content'] ?? null,
            'sections' => ['environment_context' => ['action' => 'remove']],
        ], fn ($value) => $value !== null);
    }

    /**
     * Get the current connection state.
     */
    public function getState(): ConnectionState
    {
        return $this->state;
    }

    /**
     * Send a ping to verify connectivity.
     *
     * @return array{message: string, timestamp: int, protocolVersion?: int}
     *
     * @throws JsonRpcException
     */
    public function ping(?string $message = null): array
    {
        $this->ensureConnected();

        return tap(
            $this->rpcClient->request('ping', array_filter([
                'message' => $message,
            ]), timeout: 10.0),
            fn (array $response) => PingPong::dispatch($response),
        );
    }

    /**
     * Get CLI status including version and protocol information.
     *
     * @throws JsonRpcException
     */
    public function getStatus(): GetStatusResponse
    {
        $this->ensureConnected();

        $response = $this->rpcClient->request('status.get');

        return GetStatusResponse::fromArray($response);
    }

    /**
     * Get current authentication status.
     *
     * @throws JsonRpcException
     */
    public function getAuthStatus(): GetAuthStatusResponse
    {
        $this->ensureConnected();

        $response = $this->rpcClient->request('auth.getStatus', []);

        return GetAuthStatusResponse::fromArray($response);
    }

    /**
     * Ensure the client is connected.
     *
     * @throws RuntimeException
     */
    protected function ensureConnected(): void
    {
        if ($this->state !== ConnectionState::CONNECTED || $this->rpcClient === null) {
            throw new RuntimeException('Client not connected. Call start() first.');
        }
    }

    /**
     * Verify the server's protocol version matches the SDK.
     *
     * @throws RuntimeException|JsonRpcException
     */
    protected function verifyProtocolVersion(): void
    {
        $expectedVersion = Protocol::version();

        try {
            $clientInfo = data_get($this->options, 'client_info', data_get($this->options, 'clientInfo'));
            $clientInfo = $clientInfo instanceof Arrayable ? $clientInfo->toArray() : $clientInfo;
            $connectResult = $this->rpc()->connect(array_filter([
                'clientInfo' => $clientInfo,
                'enableGitHubTelemetryForwarding' => $this->onGitHubTelemetry !== null ? true : null,
                'token' => $this->connectionToken,
                'supportedTaskKinds' => [TaskKind::AGENT->value, TaskKind::CLIENT->value, TaskKind::SHELL->value],
                'entra' => $this->entra?->toArray(),
                'entraTokenProvider' => $this->entra?->tokenProvider !== null ? true : null,
                'githubClientId' => $this->githubClientId,
                'githubClientSecret' => $this->githubClientSecret,
            ], fn ($value) => $value !== null));
            if ($this->entra?->tokenProvider !== null && $connectResult->entraTokenProvider !== true) {
                throw new RuntimeException('This runtime does not support host-owned Entra token providers.');
            }
            $serverVersion = $connectResult->protocolVersion;
        } catch (JsonRpcException $e) {
            if ($e->code === -32601 || str_contains($e->getMessage(), 'Unhandled method connect')) {
                if ($this->githubClientId !== null) {
                    throw new RuntimeException('This runtime does not support GitHub OAuth client configuration.', previous: $e);
                }

                if ($this->entra !== null) {
                    throw new RuntimeException('This runtime does not support Entra client configuration.', previous: $e);
                }

                $serverVersion = $this->ping()['protocolVersion'] ?? null;
            } else {
                throw $e;
            }
        }

        if ($serverVersion === null) {
            throw new RuntimeException(
                "SDK protocol version mismatch: SDK expects version {$expectedVersion}, ".
                'but server does not report a protocol version.',
            );
        }

        if ($serverVersion !== $expectedVersion) {
            throw new RuntimeException(
                "SDK protocol version mismatch: SDK expects version {$expectedVersion}, ".
                "but server reports version {$serverVersion}.",
            );
        }
    }

    /**
     * Handle incoming notifications from the server.
     */
    protected function handleNotification(string $method, array $params): void
    {
        if ($method === 'host.authenticationCancelled') {
            $this->handleAhpAuthenticationCancelled($params);
        }

        if ($method === 'host.sessionReleased') {
            $this->handleAhpSessionReleased($params);
        }

        if ($method === 'host.exited' && is_string($params['hostId'] ?? null)) {
            $this->releaseAhpHost($params['hostId']);
        }

        if ($method === 'shellAuthentication.cancel') {
            $this->cancelShellAuthenticationRequest($params);
        }

        if ($method === 'session.event') {
            $sessionId = $params['sessionId'] ?? null;
            $eventData = $params['event'] ?? null;

            if ($sessionId !== null && $eventData !== null && isset($this->sessions[$sessionId])) {
                $event = SessionEvent::fromArray($eventData);
                $this->sessions[$sessionId]->dispatchEvent($event);
            }
        }

        if ($method === 'session.lifecycle') {
            $this->handleLifecycleNotification($params);
        }

        if ($method === 'gitHubTelemetry.event' && $this->onGitHubTelemetry !== null) {
            $notification = GitHubTelemetryNotification::fromArray($params);

            try {
                ($this->onGitHubTelemetry)($notification);
            } catch (Throwable) {
                // Telemetry handlers must not interrupt RPC notification processing.
            }
        }

        if ($method === 'sessionHandoff.progress' && ($this->sessionHandoff['progress'] ?? null)) {
            $this->sessionHandoffProgressQueue[] = $params;
            if ($this->handlingSessionHandoffProgress) {
                return;
            }

            $this->handlingSessionHandoffProgress = true;
            try {
                while ($this->sessionHandoffProgressQueue !== []) {
                    $progress = array_shift($this->sessionHandoffProgressQueue);
                    try {
                        ($this->sessionHandoff['progress'])(SessionHandoffProgressRequest::fromArray($progress));
                    } catch (Throwable) {
                        // Progress handlers must not interrupt RPC notification processing.
                    }
                }
            } finally {
                $this->handlingSessionHandoffProgress = false;
            }
        }
    }
}
