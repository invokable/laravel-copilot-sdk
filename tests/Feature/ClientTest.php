<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Revolution\Copilot\Client;
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Enums\ConnectionState;
use Revolution\Copilot\Enums\InstallationDecision;
use Revolution\Copilot\Enums\ServiceTier;
use Revolution\Copilot\Enums\SessionLifecycleMode;
use Revolution\Copilot\Enums\TrustedRootScope;
use Revolution\Copilot\Enums\WorkingDirectoryTrust;
use Revolution\Copilot\Events\Session\ResumeSession;
use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Process\ProcessManager;
use Revolution\Copilot\Protocol;
use Revolution\Copilot\Session;
use Revolution\Copilot\Support\PermissionHandler;
use Revolution\Copilot\Transport\StdioTransport;
use Revolution\Copilot\Types\CanvasProviderIdentity;
use Revolution\Copilot\Types\CommandDefinition;
use Revolution\Copilot\Types\ExtensionSources;
use Revolution\Copilot\Types\ImageGenerationConfig;
use Revolution\Copilot\Types\McpAuthRequest;
use Revolution\Copilot\Types\McpAuthToken;
use Revolution\Copilot\Types\MemoryConfiguration;
use Revolution\Copilot\Types\ModelInfo;
use Revolution\Copilot\Types\NamedProviderConfig;
use Revolution\Copilot\Types\ProgrammaticToolCallingConfig;
use Revolution\Copilot\Types\ProviderModelConfig;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\Rpc\AutopilotOptions;
use Revolution\Copilot\Types\Rpc\GitHubTelemetryNotification;
use Revolution\Copilot\Types\Rpc\InstallationConfirmationRequest;
use Revolution\Copilot\Types\Rpc\SandboxConfig;
use Revolution\Copilot\Types\Rpc\ServiceTierOptions;
use Revolution\Copilot\Types\Rpc\SessionLimitsConfig;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\SessionEvent;
use Revolution\Copilot\Types\SessionHooks;
use Revolution\Copilot\Types\Tool;
use Revolution\Copilot\Types\ToolSearchConfig;
use Revolution\Copilot\Types\ToolTargetArguments;
use Revolution\Copilot\Types\ToolTargetBinding;
use Revolution\Copilot\Types\TrustedRoot;

beforeEach(function () {
    Copilot::clearResolvedInstances();
    // Don't use preventStrayRequests here as Client tests use mocked RPC client
});

describe('Client', function () {
    it('forwards additional directory instruction discovery when creating and resuming sessions', function () {
        $payloads = [];
        $rpc = Mockery::mock(JsonRpcClient::class);
        foreach (['session.create', 'session.resume'] as $method) {
            $rpc->shouldReceive('request')
                ->with($method, Mockery::on(function (array $params) use (&$payloads, $method): bool {
                    $payloads[$method][] = $params;

                    return true;
                }))
                ->times(4)
                ->andReturnUsing(fn (string $method, array $params): array => ['sessionId' => $params['sessionId'] ?? 'created-session']);
        }

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $handler = PermissionHandler::approveAll();
        $client->createSession(new SessionConfig(onPermissionRequest: $handler, includeAdditionalDirectoryInstructions: true));
        $client->resumeSession('resumed-session', new ResumeSessionConfig(onPermissionRequest: $handler, includeAdditionalDirectoryInstructions: true));
        $client->createSession(new SessionConfig(onPermissionRequest: $handler, includeAdditionalDirectoryInstructions: false));
        $client->resumeSession('resumed-session', new ResumeSessionConfig(onPermissionRequest: $handler, includeAdditionalDirectoryInstructions: false));
        $config = ['onPermissionRequest' => $handler, 'includeAdditionalDirectoryInstructions' => true];
        $client->createSession($config);
        $client->resumeSession('resumed-session', $config);
        $client->createSession(['onPermissionRequest' => $handler]);
        $client->resumeSession('resumed-session', ['onPermissionRequest' => $handler]);

        foreach (['session.create', 'session.resume'] as $method) {
            expect($payloads[$method][0])->toHaveKey('includeAdditionalDirectoryInstructions', true)
                ->and($payloads[$method][1])->toHaveKey('includeAdditionalDirectoryInstructions', false)
                ->and($payloads[$method][2])->toHaveKey('includeAdditionalDirectoryInstructions', true)
                ->and($payloads[$method][3])->not->toHaveKey('includeAdditionalDirectoryInstructions');
        }
    });

    it('forwards image retention limits when creating and resuming sessions', function () {
        $payloads = [];
        $rpc = Mockery::mock(JsonRpcClient::class);
        foreach (['session.create', 'session.resume'] as $method) {
            $rpc->shouldReceive('request')
                ->with($method, Mockery::on(function (array $params) use (&$payloads, $method): bool {
                    $payloads[$method][] = $params;

                    return true;
                }))
                ->times(3)
                ->andReturnUsing(fn (string $method, array $params): array => ['sessionId' => $params['sessionId'] ?? 'created-session']);
        }

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $handler = PermissionHandler::approveAll();
        $client->createSession(new SessionConfig(onPermissionRequest: $handler, maxImagesRetained: 1));
        $client->resumeSession('resumed-session', new ResumeSessionConfig(onPermissionRequest: $handler, maxImagesRetained: 1));
        $config = ['onPermissionRequest' => $handler, 'maxImagesRetained' => 5];
        $client->createSession($config);
        $client->resumeSession('resumed-session', $config);
        $client->createSession(['onPermissionRequest' => $handler]);
        $client->resumeSession('resumed-session', ['onPermissionRequest' => $handler]);

        foreach (['session.create', 'session.resume'] as $method) {
            expect($payloads[$method][0])->toHaveKey('state', ['maxImagesRetained' => 1])
                ->and($payloads[$method][1])->toHaveKey('state', ['maxImagesRetained' => 5])
                ->and($payloads[$method][2])->not->toHaveKey('state');
        }
    });

    it('forwards optional tool definition fields when creating and resuming sessions', function () {
        $payloads = [];
        $rpc = Mockery::mock(JsonRpcClient::class);
        foreach (['session.create', 'session.resume'] as $method) {
            $rpc->shouldReceive('request')
                ->with($method, Mockery::on(function (array $params) use (&$payloads, $method): bool {
                    $payloads[$method] = $params['tools'];

                    return true;
                }))
                ->once()
                ->andReturnUsing(fn (string $method, array $params): array => ['sessionId' => $params['sessionId'] ?? 'created-session']);
        }

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $binding = ['target' => 'pullRequest', 'arguments' => ['repository' => 'repo', 'number' => 'pr']];
        $tools = [
            Tool::define('defined', null, null, onlyOverridesBuiltInTool: true, exposure: 'explicit', targetBinding: $binding),
            ['name' => 'array', 'onlyOverridesBuiltInTool' => false, 'exposure' => 'automatic', 'targetBinding' => $binding],
            ['name' => 'default'],
            ['name' => 'empty-arguments', 'targetBinding' => ['target' => 'pullRequest', 'arguments' => []]],
            ['name' => 'object-binding', 'targetBinding' => new ToolTargetBinding('pullRequest', new ToolTargetArguments(number: 'pr'))],
        ];
        $config = ['onPermissionRequest' => PermissionHandler::approveAll(), 'tools' => $tools];
        $client->createSession($config);
        $client->resumeSession('resumed-session', $config);

        foreach ($payloads as $definitions) {
            expect($definitions[0])->toHaveKey('onlyOverridesBuiltInTool', true)
                ->and($definitions[0])->toHaveKey('exposure', 'explicit')
                ->and($definitions[0])->toHaveKey('targetBinding', $binding)
                ->and($definitions[1])->toHaveKey('onlyOverridesBuiltInTool', false)
                ->and($definitions[1])->toHaveKey('exposure', 'automatic')
                ->and($definitions[1])->toHaveKey('targetBinding', $binding)
                ->and($definitions[2])->not->toHaveKeys(['onlyOverridesBuiltInTool', 'exposure', 'targetBinding'])
                ->and(json_decode(json_encode($definitions[3]))->targetBinding->arguments)->toBeInstanceOf(stdClass::class)
                ->and($definitions[4]['targetBinding'])->toBe(['target' => 'pullRequest', 'arguments' => ['number' => 'pr']]);
        }
        expect($payloads)->toHaveCount(2);
    });

    it('can be instantiated with options', function () {
        $client = new Client([
            'cli_path' => '/test/copilot',
            'log_level' => 'debug',
        ]);

        expect($client)->toBeInstanceOf(Client::class)
            ->and($client->getState())->toBe(ConnectionState::DISCONNECTED);
    });

    it('does not forward the removed remote option to the process manager', function () {
        $capturedParameters = null;
        $mockProcessManager = Mockery::mock(ProcessManager::class);

        $this->app->bind(ProcessManager::class, function ($app, $parameters) use (&$capturedParameters, $mockProcessManager) {
            $capturedParameters = $parameters;

            return $mockProcessManager;
        });

        new Client(['remote' => true]);

        expect($capturedParameters)->not->toHaveKey('remote');
    });

    it('rejects invalid Entra client configuration', function () {
        expect(fn () => new Client(['entra' => 'invalid']))
            ->toThrow(InvalidArgumentException::class, 'entra must be an EntraAuthConfig or array.')
            ->and(fn () => new Client(['entra' => ['clientId' => '  ']]))
            ->toThrow(InvalidArgumentException::class, 'entra.clientId must be a non-empty string.');
    });

    it('rejects invalid GitHub OAuth client configuration', function (array $options) {
        expect(fn () => new Client($options))
            ->toThrow(InvalidArgumentException::class, 'GitHub OAuth requires a non-blank client ID and, if supplied, a non-blank client secret');
    })->with([
        [['github_client_secret' => 'example-secret']],
        [['github_client_id' => '']],
        [['githubClientId' => " \t"]],
        [['github_client_id' => 'id', 'github_client_secret' => '']],
        [['githubClientId' => 'id', 'githubClientSecret' => '  ']],
        [['github_client_id' => 42]],
        [['github_client_id' => 'id', 'github_client_secret' => []]],
    ]);

    it('rejects a non-callable GitHub telemetry handler', function () {
        expect(fn () => new Client(['on_github_telemetry' => 'not-callable']))
            ->toThrow(InvalidArgumentException::class, 'onGitHubTelemetry must be callable');

        expect(fn () => new Client(['onGitHubTelemetry' => null]))
            ->toThrow(InvalidArgumentException::class, 'onGitHubTelemetry must be callable');
    });

    it('rejects relative built-in plugin directory paths for both option aliases', function () {
        foreach (['builtin_plugin_directories', 'builtinPluginDirectories'] as $option) {
            expect(fn () => new Client([$option => ['relative/plugins']]))
                ->toThrow(
                    InvalidArgumentException::class,
                    'builtinPluginDirectories must contain only absolute paths: relative/plugins',
                );
        }
    });

    it('creates ProcessManager via app container', function () {
        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->never(); // Not started yet

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);

        $client = new Client(['cli_path' => '/test/copilot']);

        expect($client->getState())->toBe(ConnectionState::DISCONNECTED);
    });

    it('start method connects to server', function () {
        $stdin = fopen('php://memory', 'r+');
        $stdout = fopen('php://memory', 'r+');

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        $client = new Client(['builtin_plugin_directories' => []]);
        $client->start();

        expect($client->getState())->toBe(ConnectionState::CONNECTED);

        fclose($stdin);
        fclose($stdout);
    });

    it('registers built-in plugin directories before creating the first session', function () {
        $requests = [];
        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn(Mockery::mock(StdioTransport::class));

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->andReturnUsing(function (string $method, array $params) use (&$requests): array {
                $requests[] = [$method, $params];

                return match ($method) {
                    'connect' => ['protocolVersion' => Protocol::version()],
                    'session.create' => ['sessionId' => 'session-1'],
                    default => [],
                };
            });

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        $client = new Client([
            'builtin_plugin_directories' => ['/opt/copilot/plugins', 'C:\\copilot\\plugins'],
        ]);
        $client->start();
        $client->createSession(new SessionConfig(onPermissionRequest: fn () => ['kind' => 'approve-once']));

        expect(array_column($requests, 0))->toBe(['connect', 'plugins.builtin.set', 'session.create']);
        expect($requests[1])->toBe([
            'plugins.builtin.set',
            ['paths' => ['/opt/copilot/plugins', 'C:\\copilot\\plugins']],
        ]);
    });

    it('stops the client and rethrows when built-in plugin registration fails', function () {
        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn(Mockery::mock(StdioTransport::class));
        $mockProcessManager->shouldReceive('stop')->once();

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('stop')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['protocolVersion' => Protocol::version()]);
        $mockRpcClient->shouldReceive('request')
            ->with('plugins.builtin.set', ['paths' => ['/opt/copilot/plugins']])
            ->once()
            ->andThrow(new RuntimeException('plugin registration failed'));
        $mockRpcClient->shouldReceive('request')
            ->with('runtime.shutdown', [], 10.0)
            ->once()
            ->andReturn([]);

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        $client = new Client(['builtinPluginDirectories' => ['/opt/copilot/plugins']]);

        expect(fn () => $client->start())
            ->toThrow(RuntimeException::class, 'plugin registration failed');
        expect($client->getState())->toBe(ConnectionState::ERROR);
    });

    it('opts into GitHub telemetry forwarding during connect when a handler is configured', function () {
        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', [
                'enableGitHubTelemetryForwarding' => true,
                'supportedTaskKinds' => ['agent', 'client', 'shell'],
            ])
            ->once()
            ->andReturn(['protocolVersion' => Protocol::version()]);

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        $client = new Client([
            'onGitHubTelemetry' => fn (GitHubTelemetryNotification $notification) => null,
        ]);
        $client->start();

        expect($client->getState())->toBe(ConnectionState::CONNECTED);
    });

    it('routes skill installation reviews through the installation confirmation callback', function () {
        $confirmationHandler = null;
        $reviewedRequest = null;
        $installationConfirmationHandler = function (InstallationConfirmationRequest $request) use (&$reviewedRequest): InstallationDecision {
            $reviewedRequest = $request;

            return InstallationDecision::CONFIRM;
        };

        $mockStdioTransport = Mockery::mock(StdioTransport::class);
        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')
            ->withArgs(function ($method, $handler) use (&$confirmationHandler): bool {
                if ($method === 'installations.confirm') {
                    $confirmationHandler = $handler;
                }

                return true;
            })
            ->times(36);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        (new Client(['installation_confirmation_handler' => $installationConfirmationHandler]))->start();

        $response = $confirmationHandler([
            'confirmationId' => 'confirmation-1',
            'operationId' => 'skill-operation-1',
            'expiresAt' => '2026-10-13T12:00:00Z',
            'reviewFingerprint' => 'fingerprint-1',
            'review' => ['kind' => 'skill'],
        ]);

        expect($reviewedRequest)->toBeInstanceOf(InstallationConfirmationRequest::class)
            ->and($reviewedRequest->review)->toBe(['kind' => 'skill'])
            ->and($response)->toBe([
                'confirmationId' => 'confirmation-1',
                'reviewFingerprint' => 'fingerprint-1',
                'decision' => 'confirm',
            ]);
    });

    it('falls back to ping when connect handshake is unavailable', function () {
        $stdin = fopen('php://memory', 'r+');
        $stdout = fopen('php://memory', 'r+');

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andThrow(new JsonRpcException(-32601, 'Method not found'));
        $mockRpcClient->shouldReceive('request')
            ->with('ping', [], 10.0)
            ->once()
            ->andReturn(['message' => 'pong', 'timestamp' => time(), 'protocolVersion' => Protocol::version()]);

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        $client = new Client;
        $client->start();

        expect($client->getState())->toBe(ConnectionState::CONNECTED);

        fclose($stdin);
        fclose($stdout);
    });

    it('includes recent process output when the startup handshake times out', function () {
        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->once()->andReturn(Mockery::mock(StdioTransport::class));
        $mockProcessManager->shouldReceive('getStderrOutput')->once()->andReturn('CLI startup diagnostic');
        $mockProcessManager->shouldReceive('stop')->once();

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andThrow(new JsonRpcException(-32000, 'Timeout 30s waiting for response'));
        $mockRpcClient->shouldReceive('request')
            ->with('runtime.shutdown', [], 10.0)
            ->once()
            ->andReturn([]);
        $mockRpcClient->shouldReceive('stop')->once();

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        $client = new Client;
        $startupException = null;

        try {
            $client->start();
        } catch (JsonRpcException $exception) {
            $startupException = $exception;
        }

        expect($startupException)->toBeInstanceOf(JsonRpcException::class)
            ->and($startupException->getMessage())->toContain('stderr: CLI startup diagnostic')
            ->and($startupException->getPrevious())->toBeInstanceOf(JsonRpcException::class)
            ->and($client->getState())->toBe(ConnectionState::ERROR);
    });

    it('start method is idempotent when already connected', function () {
        $stdin = fopen('php://memory', 'r+');
        $stdout = fopen('php://memory', 'r+');

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        $client = new Client;
        $client->start();
        $client->start(); // Second call should be a no-op

        expect($client->getState())->toBe(ConnectionState::CONNECTED);

        fclose($stdin);
        fclose($stdout);
    });

    it('throws when protocol version mismatch', function () {
        $stdin = fopen('php://memory', 'r+');
        $stdout = fopen('php://memory', 'r+');

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('stop')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('stop')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => 1]);
        $mockRpcClient->shouldReceive('request')
            ->with('runtime.shutdown', [], 10.0)
            ->once()
            ->andReturn([]);

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        $client = new Client;

        expect(fn () => $client->start())
            ->toThrow(RuntimeException::class, 'SDK protocol version mismatch');

        fclose($stdin);
        fclose($stdout);
    });

    it('stop method cleans up resources', function () {
        $stdin = fopen('php://memory', 'r+');
        $stdout = fopen('php://memory', 'r+');
        $callOrder = [];

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('stop')
            ->once()
            ->andReturnUsing(function () use (&$callOrder): void {
                $callOrder[] = 'process-stop';
            });
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('stop')
            ->once()
            ->andReturnUsing(function () use (&$callOrder): void {
                $callOrder[] = 'rpc-stop';
            });
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);
        $mockRpcClient->shouldReceive('request')
            ->with('runtime.shutdown', [], 10.0)
            ->once()
            ->andReturnUsing(function () use (&$callOrder): array {
                $callOrder[] = 'runtime-shutdown';

                return [];
            });

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        $client = new Client;
        $client->start();
        $errors = $client->stop();

        expect($errors)->toBe([])
            ->and($client->getState())->toBe(ConnectionState::DISCONNECTED)
            ->and($callOrder)->toBe(['runtime-shutdown', 'rpc-stop', 'process-stop']);

        fclose($stdin);
        fclose($stdout);
    });

    it('continues cleanup and returns an error when runtime shutdown fails', function () {
        $stdin = fopen('php://memory', 'r+');
        $stdout = fopen('php://memory', 'r+');
        $callOrder = [];

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('stop')
            ->once()
            ->andReturnUsing(function () use (&$callOrder): void {
                $callOrder[] = 'process-stop';
            });
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('stop')
            ->once()
            ->andReturnUsing(function () use (&$callOrder): void {
                $callOrder[] = 'rpc-stop';
            });
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);
        $mockRpcClient->shouldReceive('request')
            ->with('runtime.shutdown', [], 10.0)
            ->once()
            ->andReturnUsing(function () use (&$callOrder): never {
                $callOrder[] = 'runtime-shutdown';

                throw new RuntimeException('Shutdown timed out');
            });

        $mockSession = Mockery::mock(CopilotSession::class);
        $mockSession->shouldReceive('disconnect')
            ->once()
            ->andReturnUsing(function () use (&$callOrder): void {
                $callOrder[] = 'session-disconnect';
            });

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        $client = new Client;
        $client->start();
        (new ReflectionClass($client))
            ->getProperty('sessions')
            ->setValue($client, ['session-1' => $mockSession]);

        $errors = $client->stop();

        expect($errors)->toHaveCount(1)
            ->and($errors[0]->getMessage())->toBe('Failed to gracefully shut down runtime: Shutdown timed out')
            ->and($client->getState())->toBe(ConnectionState::DISCONNECTED)
            ->and($callOrder)->toBe(['session-disconnect', 'runtime-shutdown', 'rpc-stop', 'process-stop']);

        fclose($stdin);
        fclose($stdout);
    });

    it('shares one session detach budget across sessions when stopping', function () {
        $stdin = fopen('php://memory', 'r+');
        $stdout = fopen('php://memory', 'r+');
        $detachTimeouts = [];

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('stop')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn(Mockery::mock(StdioTransport::class));

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('stop')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);
        $mockRpcClient->shouldReceive('request')
            ->with('runtime.shutdown', [], 10.0)
            ->once()
            ->andReturn([]);

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        $firstSession = Mockery::mock(CopilotSession::class);
        $firstSession->shouldReceive('disconnect')->once()->andReturnUsing(function (?float $timeout) use (&$detachTimeouts): void {
            $detachTimeouts[] = $timeout;
            usleep(50_000);
        });
        $secondSession = Mockery::mock(CopilotSession::class);
        $secondSession->shouldReceive('disconnect')->once()->andReturnUsing(function (?float $timeout) use (&$detachTimeouts): void {
            $detachTimeouts[] = $timeout;
        });

        $client = new Client;
        $client->start();
        (new ReflectionClass($client))
            ->getProperty('sessions')
            ->setValue($client, ['session-1' => $firstSession, 'session-2' => $secondSession]);

        $errors = $client->stop();

        expect($errors)->toBe([])
            ->and($detachTimeouts)->toHaveCount(2)
            ->and($detachTimeouts[0])->toBeGreaterThan(9.0)->toBeLessThanOrEqual(10.0)
            ->and($detachTimeouts[1])->toBeLessThanOrEqual($detachTimeouts[0] - 0.04);

        fclose($stdin);
        fclose($stdout);
    });

    it('returns JSON-RPC cleanup errors and still stops the process', function () {
        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('stop')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn(Mockery::mock(StdioTransport::class));

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('stop')->once()->andThrow(new RuntimeException('JSON-RPC stop failed'));
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['protocolVersion' => Protocol::version()]);
        $mockRpcClient->shouldReceive('request')
            ->with('runtime.shutdown', [], 10.0)
            ->once()
            ->andReturn([]);

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        $client = new Client;
        $client->start();
        $errors = $client->stop();

        expect($errors)->toHaveCount(1)
            ->and($errors[0]->getMessage())->toBe('JSON-RPC stop failed')
            ->and($client->getState())->toBe(ConnectionState::DISCONNECTED);
    });

    it('createSession creates and returns session', function () {
        $stdin = fopen('php://memory', 'r+');
        $stdout = fopen('php://memory', 'r+');

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);
        $tool = Tool::define(
            name: 'lookup_fruit',
            description: 'Looks up fruit.',
            parameters: null,
            handler: fn () => ['result' => 'fruit'],
            title: 'Fruit lookup',
            idempotent: true,
            namespace: ['name' => 'fruit', 'description' => 'Fruit lookups'],
        );
        $declarationOnlyTool = Tool::define(
            name: 'lookup_weather',
            description: 'Looks up weather.',
            parameters: null,
        );
        $mockRpcClient->shouldReceive('request')
            ->with('session.create', Mockery::on(fn ($params) => ($params['askUserVariant'] ?? null) === 'elicitation'
                && ($params['capi'] ?? null) === ['autoTier' => 'balance']
                && ($params['toolSearch'] ?? null) === ['enabled' => true, 'deferThreshold' => 12]
                && ($params['imageGeneration'] ?? null) === ['enabled' => true, 'watermark' => true]
                && ($params['programmaticToolCalling'] ?? null) === ['enabled' => true]
                && ($params['canvasProvider'] ?? null) === ['id' => 'host-canvas']
                && ($params['providers'] ?? null) === [['name' => 'openai', 'baseUrl' => 'https://api.example.com']]
                && ($params['models'] ?? null) === [['id' => 'gpt-custom', 'provider' => 'openai']]
                && ($params['memory'] ?? null) === ['enabled' => true]
                && ($params['featureFlags'] ?? null) === ['feature-a' => true]
                && ($params['expAssignments'] ?? null) === ['assignment' => 'treatment']
                && ($params['refreshCustomInstructions'] ?? null) === true
                && ($params['diagnostics'] ?? null) === ['sources' => ['mcp' => ['level' => 'debug']]]
                && ($params['tools'] ?? null) === [[
                    'name' => 'lookup_fruit',
                    'description' => 'Looks up fruit.',
                    'title' => 'Fruit lookup',
                    'hasHandler' => true,
                    'idempotent' => true,
                    'defer' => 'auto',
                    'namespace' => ['name' => 'fruit', 'description' => 'Fruit lookups'],
                ], [
                    'name' => 'lookup_weather',
                    'description' => 'Looks up weather.',
                    'hasHandler' => false,
                    'defer' => 'auto',
                ]]
                && ($params['name'] ?? null) === 'startup-check'
                && ! array_key_exists('requestMcpApps', $params)
                && ! array_key_exists('enableMcpApps', $params)))
            ->once()
            ->andReturn(['sessionId' => 'test-session-123']);

        $mockSession = Mockery::mock(Session::class);
        $mockSession->shouldReceive('setWorkspacePath')->once()->with(null);
        $mockSession->shouldReceive('registerSkillProvider')->once()->with(null);
        $mockSession->shouldReceive('registerSessionFsProvider')->once()->with(null);
        $mockSession->shouldReceive('registerTools')->once()->with([$tool, $declarationOnlyTool]);
        $mockSession->shouldReceive('registerCommands')->once()->with([]);
        $mockSession->shouldReceive('setCapabilities')->once();
        $mockSession->shouldReceive('registerPermissionHandler')->once();

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);
        $this->app->bind(Session::class, fn () => $mockSession);

        $client = new Client;
        $client->start();
        $session = $client->createSession(new SessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            askUserVariant: 'elicitation',
            capi: ['autoTier' => 'balance'],
            toolSearch: new ToolSearchConfig(enabled: true, deferThreshold: 12),
            imageGeneration: new ImageGenerationConfig(enabled: true, watermark: true),
            programmaticToolCalling: new ProgrammaticToolCallingConfig(enabled: true),
            canvasProvider: new CanvasProviderIdentity(id: 'host-canvas'),
            providers: [new NamedProviderConfig(name: 'openai', baseUrl: 'https://api.example.com')],
            models: [new ProviderModelConfig(id: 'gpt-custom', provider: 'openai')],
            memory: new MemoryConfiguration(enabled: true),
            featureFlags: ['feature-a' => true],
            expAssignments: ['assignment' => 'treatment'],
            refreshCustomInstructions: true,
            diagnostics: ['sources' => ['mcp' => ['level' => 'debug']]],
            enableMcpApps: false,
            name: 'startup-check',
            tools: [$tool, $declarationOnlyTool],
        ));

        expect($session)->toBe($mockSession);

        fclose($stdin);
        fclose($stdout);
    });

    it('registers MCP OAuth interest and its handler after creating a session', function () {
        Event::fake();

        $handlerContext = null;
        $handler = function (McpAuthRequest $request, array $context) use (&$handlerContext): McpAuthToken {
            $handlerContext = [$request->serverName, $context];

            return new McpAuthToken('host-token');
        };

        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with('session.create', Mockery::on(fn (array $params) => ! array_key_exists('onMcpAuthRequest', $params)))
            ->once()
            ->ordered()
            ->andReturn(['sessionId' => 'created-session']);
        $rpc->shouldReceive('request')
            ->with('session.eventLog.registerInterest', [
                'sessionId' => 'created-session',
                'eventType' => 'mcp.oauth_required',
            ])
            ->once()
            ->ordered()
            ->andReturn(['handle' => 'oauth-interest']);
        $rpc->shouldReceive('request')
            ->with('session.mcp.oauth.handlePendingRequest', [
                'requestId' => 'oauth-request',
                'result' => ['kind' => 'token', 'accessToken' => 'host-token'],
                'sessionId' => 'created-session',
            ])
            ->once()
            ->ordered()
            ->andReturn(['success' => true]);

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $session = $client->createSession(new SessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            onMcpAuthRequest: $handler,
        ));
        $session->dispatchEvent(SessionEvent::fromArray([
            'type' => 'mcp.oauth_required',
            'data' => [
                'requestId' => 'oauth-request',
                'serverName' => 'private-mcp',
                'serverUrl' => 'https://mcp.example.test',
                'reason' => 'initial',
            ],
        ]));

        expect($handlerContext)->toBe(['private-mcp', ['sessionId' => 'created-session']]);
    });

    it('registers MCP OAuth interest when resuming a session with a callback alias', function () {
        Event::fake();

        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with('session.resume', Mockery::on(fn (array $params) => ! array_key_exists('onMcpAuthRequest', $params)))
            ->once()
            ->ordered()
            ->andReturn(['sessionId' => 'resumed-session']);
        $rpc->shouldReceive('request')
            ->with('session.eventLog.registerInterest', [
                'sessionId' => 'resumed-session',
                'eventType' => 'mcp.oauth_required',
            ])
            ->once()
            ->ordered()
            ->andReturn(['handle' => 'oauth-interest']);
        $rpc->shouldReceive('request')
            ->with('session.mcp.oauth.handlePendingRequest', [
                'requestId' => 'resume-oauth-request',
                'result' => ['kind' => 'cancelled'],
                'sessionId' => 'resumed-session',
            ])
            ->once()
            ->ordered()
            ->andReturn(['success' => true]);

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $session = $client->resumeSession('resumed-session', [
            'onPermissionRequest' => PermissionHandler::approveAll(),
            'on_mcp_auth_request' => fn () => null,
        ]);
        $session->dispatchEvent(SessionEvent::fromArray([
            'type' => 'mcp.oauth_required',
            'data' => ['requestId' => 'resume-oauth-request'],
        ]));

        expect($session->id())->toBe('resumed-session');
    });

    it('enables GitHub telemetry forwarding for created and resumed sessions when a client handler is configured', function () {
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with('session.create', Mockery::on(fn (array $params) => ($params['enableGitHubTelemetryForwarding'] ?? null) === true))
            ->once()
            ->andReturn(['sessionId' => 'created-session']);
        $rpc->shouldReceive('request')
            ->with('session.resume', Mockery::on(fn (array $params) => ($params['enableGitHubTelemetryForwarding'] ?? null) === true))
            ->once()
            ->andReturn(['sessionId' => 'resumed-session']);

        $client = new Client([
            'on_github_telemetry' => fn (GitHubTelemetryNotification $notification) => null,
        ]);
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $created = $client->createSession(new SessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            enableGitHubTelemetryForwarding: false,
        ));
        $resumed = $client->resumeSession('resumed-session', new ResumeSessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            enableGitHubTelemetryForwarding: false,
        ));

        expect($created->id())->toBe('created-session')
            ->and($resumed->id())->toBe('resumed-session');
    });

    it('forwards inference options and explicit provider clears on create and resume', function () {
        $payloads = [];
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with(Mockery::any(), Mockery::type('array'))
            ->times(14)
            ->andReturnUsing(function (string $method, array $params) use (&$payloads): array {
                $payloads[$method][] = $params;

                return ['sessionId' => $params['sessionId'] ?? 'created-'.count($payloads[$method])];
            });

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        foreach ([SessionConfig::class, ResumeSessionConfig::class] as $configClass) {
            $permission = PermissionHandler::approveAll();
            $configs = [
                new $configClass(onPermissionRequest: $permission, serviceTier: new ServiceTierOptions(ServiceTier::FLEX), defaultProvider: 'my-provider'),
                ['onPermissionRequest' => $permission, 'serviceTier' => ['tier' => 'default'], 'defaultProvider' => 'my-provider'],
                new $configClass(onPermissionRequest: $permission, clearDefaultProvider: true),
                $configClass::fromArray(['onPermissionRequest' => $permission, 'defaultProvider' => null]),
                ['onPermissionRequest' => $permission, 'defaultProvider' => null],
                new $configClass(onPermissionRequest: $permission),
                ['onPermissionRequest' => $permission],
            ];
            foreach ($configs as $index => $config) {
                if ($configClass === SessionConfig::class) {
                    $client->createSession($config);
                } else {
                    $client->resumeSession("resume-{$index}", $config);
                }
            }
        }

        foreach (['session.create', 'session.resume'] as $method) {
            expect($payloads[$method][0])->toHaveKey('serviceTier', ['tier' => 'flex'])->toHaveKey('defaultProvider', 'my-provider')
                ->and($payloads[$method][1])->toHaveKey('serviceTier', ['tier' => 'default'])->toHaveKey('defaultProvider', 'my-provider');
            foreach ([2, 3, 4] as $index) {
                expect($payloads[$method][$index])->toHaveKey('defaultProvider', null)->not->toHaveKey('serviceTier');
            }
            expect($payloads[$method][5])->not->toHaveKey('defaultProvider')->not->toHaveKey('serviceTier');
            expect($payloads[$method][6])->not->toHaveKey('defaultProvider')->not->toHaveKey('serviceTier');
        }
    });

    it('forwards host hooks and lifecycle mode when creating and resuming sessions', function () {
        $payloads = [];
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with(Mockery::any(), Mockery::type('array'))
            ->times(12)
            ->andReturnUsing(function (string $method, array $params) use (&$payloads): array {
                $payloads[$method][] = $params;

                return ['sessionId' => $params['sessionId'] ?? 'created-session'];
            });

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        foreach ([SessionConfig::class, ResumeSessionConfig::class] as $configClass) {
            $permission = PermissionHandler::approveAll();
            $configs = [
                new $configClass(onPermissionRequest: $permission, enableHostHooks: false, sessionLifecycleMode: SessionLifecycleMode::PerTurn),
                ['onPermissionRequest' => $permission, 'enableHostHooks' => false, 'sessionLifecycleMode' => 'per-turn'],
                ['onPermissionRequest' => $permission, 'enableHostHooks' => false, 'sessionLifecycleMode' => SessionLifecycleMode::PerTurn],
                $configClass::fromArray(['onPermissionRequest' => $permission, 'enableHostHooks' => true, 'sessionLifecycleMode' => 'interactive']),
                new $configClass(onPermissionRequest: $permission),
                ['onPermissionRequest' => $permission],
            ];
            foreach ($configs as $index => $config) {
                if ($configClass === SessionConfig::class) {
                    $client->createSession($config);
                } else {
                    $client->resumeSession("resume-{$index}", $config);
                }
            }
        }

        foreach (['session.create', 'session.resume'] as $method) {
            foreach ([0, 1, 2] as $index) {
                expect($payloads[$method][$index])->toHaveKey('enableHostHooks', false)->toHaveKey('sessionLifecycleMode', 'per-turn');
            }
            expect($payloads[$method][3])->toHaveKey('enableHostHooks', true)->toHaveKey('sessionLifecycleMode', 'interactive');
            foreach ([4, 5] as $index) {
                expect($payloads[$method][$index])->not->toHaveKey('enableHostHooks')->not->toHaveKey('sessionLifecycleMode');
            }
        }
    });

    it('forwards repository trust requirements when creating and resuming sessions', function () {
        $payloads = [];
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with(Mockery::any(), Mockery::type('array'))
            ->times(12)
            ->andReturnUsing(function (string $method, array $params) use (&$payloads): array {
                $payloads[$method][] = $params;

                return ['sessionId' => $params['sessionId'] ?? 'created-session'];
            });

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        foreach ([SessionConfig::class, ResumeSessionConfig::class] as $configClass) {
            $permission = PermissionHandler::approveAll();
            $configs = [
                new $configClass(onPermissionRequest: $permission, requireRepositoryTrust: true),
                new $configClass(onPermissionRequest: $permission, requireRepositoryTrust: false),
                ['onPermissionRequest' => $permission, 'requireRepositoryTrust' => true],
                ['onPermissionRequest' => $permission, 'requireRepositoryTrust' => false],
                new $configClass(onPermissionRequest: $permission),
                ['onPermissionRequest' => $permission],
            ];

            foreach ($configs as $index => $config) {
                if ($configClass === SessionConfig::class) {
                    $client->createSession($config);
                } else {
                    $client->resumeSession("resume-{$index}", $config);
                }
            }
        }

        foreach (['session.create', 'session.resume'] as $method) {
            foreach ([true, false, true, false] as $index => $value) {
                expect($payloads[$method][$index])->toHaveKey('requireRepositoryTrust', $value);
            }
            expect($payloads[$method][4])->not->toHaveKey('requireRepositoryTrust')
                ->and($payloads[$method][5])->not->toHaveKey('requireRepositoryTrust');
        }
    });

    it('forwards extension paths and source overrides when creating and resuming sessions', function () {
        $payloads = [];
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with(Mockery::any(), Mockery::type('array'))
            ->times(8)
            ->andReturnUsing(function (string $method, array $params) use (&$payloads): array {
                $payloads[$method][] = $params;

                return ['sessionId' => $params['sessionId'] ?? 'created-session'];
            });

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        foreach ([SessionConfig::class, ResumeSessionConfig::class] as $configClass) {
            $permission = PermissionHandler::approveAll();
            $configs = [
                new $configClass(
                    onPermissionRequest: $permission,
                    extensionPaths: ['/host/extensions/extension.mjs'],
                    extensionSources: new ExtensionSources(user: false, project: true),
                ),
                [
                    'onPermissionRequest' => $permission,
                    'extensionPaths' => [],
                    'extensionSources' => ['plugins' => false, 'session' => false],
                ],
                new $configClass(
                    onPermissionRequest: $permission,
                    extensionPaths: [],
                    extensionSources: new ExtensionSources,
                ),
                new $configClass(onPermissionRequest: $permission),
            ];

            foreach ($configs as $index => $config) {
                if ($configClass === SessionConfig::class) {
                    $client->createSession($config);
                } else {
                    $client->resumeSession("resume-{$index}", $config);
                }
            }
        }

        foreach (['session.create', 'session.resume'] as $method) {
            expect($payloads[$method][0])
                ->toHaveKey('extensionPaths', ['/host/extensions/extension.mjs'])
                ->toHaveKey('extensionSources', ['user' => false, 'project' => true])
                ->and($payloads[$method][1])
                ->toHaveKey('extensionPaths', [])
                ->toHaveKey('extensionSources', ['plugins' => false, 'session' => false])
                ->and($payloads[$method][2])
                ->toHaveKey('extensionPaths', [])
                ->toHaveKey('extensionSources', new stdClass)
                ->and($payloads[$method][3])
                ->not->toHaveKey('extensionPaths')
                ->not->toHaveKey('extensionSources');
        }
    });

    it('forwards session disabled extensions and preserves empty lists on create and resume', function () {
        $payloads = [];
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with(Mockery::any(), Mockery::type('array'))
            ->times(8)
            ->andReturnUsing(function (string $method, array $params) use (&$payloads): array {
                $payloads[$method][] = $params;

                return ['sessionId' => $params['sessionId'] ?? 'created-session'];
            });

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        foreach ([SessionConfig::class, ResumeSessionConfig::class] as $configClass) {
            $permission = PermissionHandler::approveAll();
            $configs = [
                new $configClass(onPermissionRequest: $permission, disabledExtensions: ['user:my-ext']),
                ['onPermissionRequest' => $permission, 'disabledExtensions' => []],
                new $configClass(onPermissionRequest: $permission),
                ['onPermissionRequest' => $permission, 'disabledExtensions' => ['project:another-ext']],
            ];

            foreach ($configs as $index => $config) {
                if ($configClass === SessionConfig::class) {
                    $client->createSession($config);
                } else {
                    $client->resumeSession("resume-{$index}", $config);
                }
            }
        }

        foreach (['session.create', 'session.resume'] as $method) {
            expect($payloads[$method][0])->toHaveKey('disabledExtensions', ['user:my-ext'])
                ->and($payloads[$method][1])->toHaveKey('disabledExtensions', [])
                ->and($payloads[$method][2])->not->toHaveKey('disabledExtensions')
                ->and($payloads[$method][3])->toHaveKey('disabledExtensions', ['project:another-ext']);
        }
    });

    it('forwards interactive user configuration when creating and resuming sessions', function () {
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with('session.create', Mockery::on(fn (array $params) => ($params['interactiveUser'] ?? null) === true))
            ->once()
            ->andReturn(['sessionId' => 'created-session']);
        $rpc->shouldReceive('request')
            ->with('session.resume', Mockery::on(fn (array $params) => array_key_exists('interactiveUser', $params)
                && $params['interactiveUser'] === false
                && ! array_key_exists('includedBuiltinAgents', $params)))
            ->once()
            ->andReturn(['sessionId' => 'resumed-session']);

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $created = $client->createSession(new SessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            interactiveUser: true,
        ));
        $resumed = $client->resumeSession('resumed-session', new ResumeSessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            interactiveUser: false,
        ));

        expect($created->id())->toBe('created-session')
            ->and($resumed->id())->toBe('resumed-session');
    });

    it('opts into Fusion feedback only when creating or resuming with fusionFeedback true', function () {
        $payloads = [];
        $rpc = Mockery::mock(JsonRpcClient::class);
        foreach (['session.create', 'session.resume'] as $method) {
            $rpc->shouldReceive('request')
                ->with($method, Mockery::on(function (array $params) use (&$payloads, $method): bool {
                    $payloads[$method][] = $params;

                    return true;
                }))
                ->times(3)
                ->andReturnUsing(fn (string $method, array $params): array => [
                    'sessionId' => $params['sessionId'] ?? 'created-session',
                ]);
        }

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);
        $permissionHandler = PermissionHandler::approveAll();

        $client->createSession(new SessionConfig(
            onPermissionRequest: $permissionHandler,
            fusionFeedback: true,
        ));
        $client->createSession([
            'onPermissionRequest' => $permissionHandler,
            'fusionFeedback' => false,
        ]);
        $client->createSession(['onPermissionRequest' => $permissionHandler]);
        $client->resumeSession('resumed-session', new ResumeSessionConfig(
            onPermissionRequest: $permissionHandler,
            fusionFeedback: true,
        ));
        $client->resumeSession('resumed-session', [
            'onPermissionRequest' => $permissionHandler,
            'fusionFeedback' => false,
        ]);
        $client->resumeSession('resumed-session', ['onPermissionRequest' => $permissionHandler]);

        foreach (['session.create', 'session.resume'] as $method) {
            expect($payloads[$method][0])->toHaveKey('requestFusionFeedback', true)
                ->and($payloads[$method][1])->not->toHaveKey('requestFusionFeedback')
                ->and($payloads[$method][2])->not->toHaveKey('requestFusionFeedback');
        }
    });

    it('forwards allowMultipleToolCalls false through create and resume requests', function () {
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with('session.create', Mockery::on(fn (array $params) => array_key_exists('allowMultipleToolCalls', $params)
                && $params['allowMultipleToolCalls'] === false))
            ->once()
            ->andReturn(['sessionId' => 'created-session']);
        $rpc->shouldReceive('request')
            ->with('session.resume', Mockery::on(fn (array $params) => array_key_exists('allowMultipleToolCalls', $params)
                && $params['allowMultipleToolCalls'] === false))
            ->once()
            ->andReturn(['sessionId' => 'resumed-session']);

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $created = $client->createSession(new SessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            allowMultipleToolCalls: false,
        ));
        $resumed = $client->resumeSession('resumed-session', new ResumeSessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            allowMultipleToolCalls: false,
        ));

        expect($created->id())->toBe('created-session')
            ->and($resumed->id())->toBe('resumed-session');
    });

    it('forwards autopilot configuration through create resume and options update requests', function () {
        $autopilot = ['continuationEnabled' => false, 'maxContinues' => 0];
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with('session.create', Mockery::on(fn (array $params) => ($params['autopilot'] ?? null) === $autopilot))
            ->once()
            ->andReturn(['sessionId' => 'created-autopilot-session']);
        $rpc->shouldReceive('request')
            ->with('session.options.update', [
                'sessionId' => 'created-autopilot-session',
                'autopilot' => $autopilot,
            ])
            ->once()
            ->andReturn(['success' => true]);
        $rpc->shouldReceive('request')
            ->with('session.resume', Mockery::on(fn (array $params) => ($params['autopilot'] ?? null) === $autopilot))
            ->once()
            ->andReturn(['sessionId' => 'resumed-autopilot-session']);
        $rpc->shouldReceive('request')
            ->with('session.options.update', [
                'sessionId' => 'resumed-autopilot-session',
                'autopilot' => $autopilot,
            ])
            ->once()
            ->andReturn(['success' => true]);

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $created = $client->createSession(new SessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            autopilot: new AutopilotOptions(continuationEnabled: false, maxContinues: 0),
        ));
        $resumed = $client->resumeSession('resumed-autopilot-session', [
            'onPermissionRequest' => PermissionHandler::approveAll(),
            'autopilot' => $autopilot,
        ]);

        expect($created->id())->toBe('created-autopilot-session')
            ->and($resumed->id())->toBe('resumed-autopilot-session');
    });

    it('forwards maxToolTurns for typed and array session configurations', function () {
        $rpc = Mockery::mock(JsonRpcClient::class);
        foreach ([0, 10, 4294967295, null] as $value) {
            foreach (['session.create', 'session.resume'] as $method) {
                $rpc->shouldReceive('request')
                    ->with($method, Mockery::on(fn (array $params) => $value === null
                        ? ! array_key_exists('maxToolTurns', $params)
                        : ($params['maxToolTurns'] ?? null) === $value))
                    ->twice()
                    ->andReturn(['sessionId' => 'test-session']);
            }
        }

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        foreach ([0, 10, 4294967295, null] as $value) {
            $client->createSession(new SessionConfig(onPermissionRequest: PermissionHandler::approveAll(), maxToolTurns: $value));
            $client->createSession(['onPermissionRequest' => PermissionHandler::approveAll(), 'maxToolTurns' => $value]);
            $client->resumeSession('test-session', new ResumeSessionConfig(onPermissionRequest: PermissionHandler::approveAll(), maxToolTurns: $value));
            $client->resumeSession('test-session', ['onPermissionRequest' => PermissionHandler::approveAll(), 'maxToolTurns' => $value]);
        }
    });

    it('rejects invalid maxToolTurns in array session configurations before sending requests', function () {
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')->never();

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        foreach ([-1, 4294967296, 1.5, '10', true] as $value) {
            $config = ['onPermissionRequest' => PermissionHandler::approveAll(), 'maxToolTurns' => $value];
            expect(fn () => $client->createSession($config))->toThrow(InvalidArgumentException::class, 'maxToolTurns')
                ->and(fn () => $client->resumeSession('test-session', $config))->toThrow(InvalidArgumentException::class, 'maxToolTurns');
        }
    });

    it('omits autopilot when creating and resuming sessions without it', function () {
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with('session.create', Mockery::on(fn (array $params) => ! array_key_exists('autopilot', $params)))
            ->once()
            ->andReturn(['sessionId' => 'created-session']);
        $rpc->shouldReceive('request')
            ->with('session.resume', Mockery::on(fn (array $params) => ! array_key_exists('autopilot', $params)))
            ->once()
            ->andReturn(['sessionId' => 'resumed-session']);
        $rpc->shouldReceive('request')
            ->with('session.options.update', Mockery::any())
            ->never();

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $client->createSession(new SessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
        ));
        $client->resumeSession('resumed-session', [
            'onPermissionRequest' => PermissionHandler::approveAll(),
            'autopilot' => ['continuationEnabled' => null, 'maxContinues' => null],
        ]);
    });

    it('preserves session GitHub telemetry forwarding when no client handler is configured', function () {
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with('session.create', Mockery::on(fn (array $params) => ($params['enableGitHubTelemetryForwarding'] ?? null) === false))
            ->once()
            ->andReturn(['sessionId' => 'created-session']);
        $rpc->shouldReceive('request')
            ->with('session.resume', Mockery::on(fn (array $params) => ($params['enableGitHubTelemetryForwarding'] ?? null) === false))
            ->once()
            ->andReturn(['sessionId' => 'resumed-session']);

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $client->createSession(new SessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            enableGitHubTelemetryForwarding: false,
        ));
        $client->resumeSession('resumed-session', new ResumeSessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            enableGitHubTelemetryForwarding: false,
        ));
    });

    it('forwards working directory trust scopes and omits the scope by default', function () {
        $payloads = [];
        $sessionNumber = 0;
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with('session.create', Mockery::on(function (array $params) use (&$payloads): bool {
                $payloads[] = $params;

                return true;
            }))
            ->times(4)
            ->andReturnUsing(function () use (&$sessionNumber): array {
                $sessionNumber++;

                return ['sessionId' => "trust-session-{$sessionNumber}"];
            });

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        foreach ([
            new SessionConfig(
                onPermissionRequest: PermissionHandler::approveAll(),
                trustWorkingDirectory: WorkingDirectoryTrust::Session,
            ),
            new SessionConfig(
                onPermissionRequest: PermissionHandler::approveAll(),
                trustWorkingDirectory: WorkingDirectoryTrust::User,
            ),
            [
                'onPermissionRequest' => PermissionHandler::approveAll(),
                'trustWorkingDirectory' => WorkingDirectoryTrust::User,
            ],
            new SessionConfig(onPermissionRequest: PermissionHandler::approveAll()),
        ] as $config) {
            $client->createSession($config);
        }

        expect($payloads[0])->toHaveKey('trustWorkingDirectory', 'session');
        expect($payloads[1])->toHaveKey('trustWorkingDirectory', 'user');
        expect($payloads[2])->toHaveKey('trustWorkingDirectory', 'user');
        expect($payloads[3])->not->toHaveKey('trustWorkingDirectory');
    });

    it('forwards only session working directory trust when resuming', function () {
        $payloads = [];
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with('session.resume', Mockery::on(function (array $params) use (&$payloads): bool {
                $payloads[] = $params;

                return true;
            }))
            ->times(3)
            ->andReturnUsing(fn (string $method, array $params): array => ['sessionId' => $params['sessionId']]);

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $client->resumeSession('resume-trust-session-1', new ResumeSessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            trustWorkingDirectory: WorkingDirectoryTrust::Session,
        ));
        $client->resumeSession('resume-trust-session-2', [
            'onPermissionRequest' => PermissionHandler::approveAll(),
            'trustWorkingDirectory' => 'session',
        ]);
        $client->resumeSession('resume-trust-session-3', [
            'onPermissionRequest' => PermissionHandler::approveAll(),
        ]);

        expect($payloads[0])->toHaveKey('trustWorkingDirectory', 'session')
            ->and($payloads[1])->toHaveKey('trustWorkingDirectory', 'session')
            ->and($payloads[2])->not->toHaveKey('trustWorkingDirectory');
    });

    it('forwards trusted roots when creating and resuming sessions', function () {
        $payloads = [];
        $rpc = Mockery::mock(JsonRpcClient::class);
        foreach (['session.create', 'session.resume'] as $method) {
            $rpc->shouldReceive('request')
                ->with($method, Mockery::on(function (array $params) use (&$payloads, $method): bool {
                    $payloads[$method][] = $params;

                    return true;
                }))
                ->times(4)
                ->andReturnUsing(fn (string $method, array $params): array => ['sessionId' => $params['sessionId'] ?? 'trusted-root-session']);
        }

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $handler = PermissionHandler::approveAll();
        $typedRoot = new TrustedRoot('/workspace/shared', TrustedRootScope::Session);
        $payloadRoot = ['path' => '/workspace/shared', 'scope' => 'session'];
        $client->createSession(new SessionConfig(onPermissionRequest: $handler, trustedRoots: [$typedRoot]));
        $client->createSession(['onPermissionRequest' => $handler, 'trustedRoots' => [$payloadRoot]]);
        $client->createSession(new SessionConfig(onPermissionRequest: $handler, trustedRoots: []));
        $client->createSession(new SessionConfig(onPermissionRequest: $handler));
        $client->resumeSession('resume-trusted-root-1', new ResumeSessionConfig(onPermissionRequest: $handler, trustedRoots: [$typedRoot]));
        $client->resumeSession('resume-trusted-root-2', ['onPermissionRequest' => $handler, 'trustedRoots' => [$payloadRoot]]);
        $client->resumeSession('resume-trusted-root-3', new ResumeSessionConfig(onPermissionRequest: $handler, trustedRoots: []));
        $client->resumeSession('resume-trusted-root-4', new ResumeSessionConfig(onPermissionRequest: $handler));

        foreach (['session.create', 'session.resume'] as $method) {
            expect($payloads[$method][0])->toHaveKey('trustedRoots', [$payloadRoot])
                ->and($payloads[$method][1])->toHaveKey('trustedRoots', [$payloadRoot])
                ->and($payloads[$method][2])->toHaveKey('trustedRoots', [])
                ->and($payloads[$method][3])->not->toHaveKey('trustedRoots');
        }
    });

    it('rejects unsupported working directory trust scopes before resuming', function () {
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldNotReceive('request');

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        foreach ([
            WorkingDirectoryTrust::User,
            'user',
            'invalid',
        ] as $trustWorkingDirectory) {
            expect(fn () => $client->resumeSession('invalid-trust-session', [
                'onPermissionRequest' => PermissionHandler::approveAll(),
                'trustWorkingDirectory' => $trustWorkingDirectory,
            ]))->toThrow(InvalidArgumentException::class, 'trustWorkingDirectory');
        }
    });

    it('forwards sandbox configuration when creating and resuming sessions', function () {
        $createPayloads = [];
        $createdSessionNumber = 0;
        $resumePayloads = [];
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')
            ->with('session.create', Mockery::on(function (array $params) use (&$createPayloads): bool {
                $createPayloads[] = $params;

                return true;
            }))
            ->times(4)
            ->andReturnUsing(function () use (&$createdSessionNumber): array {
                $createdSessionNumber++;

                return ['sessionId' => "created-session-{$createdSessionNumber}"];
            });
        $rpc->shouldReceive('request')
            ->with('session.resume', Mockery::on(function (array $params) use (&$resumePayloads): bool {
                $resumePayloads[] = $params;

                return true;
            }))
            ->times(4)
            ->andReturnUsing(fn (string $method, array $params): array => ['sessionId' => $params['sessionId']]);

        $client = new Client;
        $reflection = new ReflectionClass($client);
        $reflection->getProperty('rpcClient')->setValue($client, $rpc);
        $reflection->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $client->createSession(new SessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            sandboxConfig: new SandboxConfig(enabled: true, sandboxMcpServers: false),
        ));
        $client->createSession([
            'onPermissionRequest' => PermissionHandler::approveAll(),
            'sandboxConfig' => ['enabled' => true, 'allowBypass' => false],
            'sandbox' => ['enabled' => false],
        ]);
        $client->createSession(new SessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            sandbox: new SandboxConfig(enabled: true, allowBypass: true),
        ));
        $client->createSession(new SessionConfig(onPermissionRequest: PermissionHandler::approveAll()));

        $client->resumeSession('resumed-session-1', new ResumeSessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            sandboxConfig: new SandboxConfig(enabled: true, sandboxMcpServers: false),
        ));
        $client->resumeSession('resumed-session-2', [
            'onPermissionRequest' => PermissionHandler::approveAll(),
            'sandbox' => ['enabled' => false, 'sandboxMcpServers' => false],
        ]);
        $client->resumeSession('resumed-session-3', [
            'onPermissionRequest' => PermissionHandler::approveAll(),
            'sandboxConfig' => ['enabled' => true, 'allowBypass' => false],
            'sandbox' => ['enabled' => false],
        ]);
        $client->resumeSession('resumed-session-4', new ResumeSessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
        ));

        expect($createPayloads[0]['sandboxConfig'])->toBe(['enabled' => true, 'sandboxMcpServers' => false])
            ->and($createPayloads[1]['sandboxConfig'])->toBe(['enabled' => true, 'allowBypass' => false])
            ->and($createPayloads[2]['sandboxConfig'])->toBe(['enabled' => true, 'allowBypass' => true])
            ->and($createPayloads[3])->not->toHaveKey('sandboxConfig')
            ->and($createPayloads[2])->not->toHaveKey('sandbox')
            ->and($resumePayloads[0]['sandboxConfig'])->toBe(['enabled' => true, 'sandboxMcpServers' => false])
            ->and($resumePayloads[1]['sandboxConfig'])->toBe(['enabled' => false, 'sandboxMcpServers' => false])
            ->and($resumePayloads[2]['sandboxConfig'])->toBe(['enabled' => true, 'allowBypass' => false])
            ->and($resumePayloads[3])->not->toHaveKey('sandboxConfig')
            ->and($resumePayloads[1])->not->toHaveKey('sandbox');
    });

    it('dispatches GitHub telemetry notifications as typed values', function () {
        $received = null;
        $client = new Client([
            'on_github_telemetry' => function (GitHubTelemetryNotification $notification) use (&$received): void {
                $received = $notification;
            },
        ]);
        $handleNotification = new ReflectionMethod(Client::class, 'handleNotification');

        $handleNotification->invoke($client, 'gitHubTelemetry.event', [
            'sessionId' => 'telemetry-session',
            'restricted' => true,
            'event' => [
                'kind' => 'tool_call_executed',
                'properties' => ['tool' => 'search'],
                'metrics' => ['duration' => 1.5],
            ],
        ]);

        expect($received)->toBeInstanceOf(GitHubTelemetryNotification::class)
            ->and($received->sessionId)->toBe('telemetry-session')
            ->and($received->restricted)->toBeTrue()
            ->and($received->event->kind)->toBe('tool_call_executed')
            ->and($received->event->properties)->toBe(['tool' => 'search'])
            ->and($received->event->metrics)->toBe(['duration' => 1.5]);
    });

    it('continues receiving GitHub telemetry after a handler throws', function () {
        $calls = 0;
        $client = new Client([
            'onGitHubTelemetry' => function (GitHubTelemetryNotification $notification) use (&$calls): void {
                $calls++;

                throw new RuntimeException('Telemetry sink unavailable');
            },
        ]);
        $handleNotification = new ReflectionMethod(Client::class, 'handleNotification');

        $handleNotification->invoke($client, 'gitHubTelemetry.event', ['event' => []]);
        $handleNotification->invoke($client, 'gitHubTelemetry.event', ['event' => []]);

        expect($calls)->toBe(2);
    });

    it('createSession sends only name/description for array commands in RPC request', function () {
        $handler = fn ($ctx) => 'result';
        $commands = [
            [
                'name' => 'test',
                'description' => 'Test command',
                'handler' => $handler,
            ],
        ];

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);
        $mockRpcClient->shouldReceive('request')
            ->with('session.create', Mockery::on(function ($params) {
                $cmds = $params['commands'] ?? null;

                return is_array($cmds)
                    && count($cmds) === 1
                    && $cmds[0] === ['name' => 'test', 'description' => 'Test command']
                    && ! array_key_exists('handler', $cmds[0]);
            }))
            ->once()
            ->andReturn(['sessionId' => 'test-session-123']);

        $mockSession = Mockery::mock(Session::class);
        $mockSession->shouldReceive('setWorkspacePath')->once()->with(null);
        $mockSession->shouldReceive('registerSkillProvider')->once()->with(null);
        $mockSession->shouldReceive('registerSessionFsProvider')->once()->with(null);
        $mockSession->shouldReceive('registerTools')->once()->with([]);
        $mockSession->shouldReceive('registerCommands')->once()->with($commands);
        $mockSession->shouldReceive('setCapabilities')->once()->with(null);
        $mockSession->shouldReceive('registerPermissionHandler')->once();

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);
        $this->app->bind(Session::class, fn () => $mockSession);

        $client = new Client;
        $client->start();
        $session = $client->createSession([
            'commands' => $commands,
            'onPermissionRequest' => PermissionHandler::approveAll(),
        ]);

        expect($session)->toBe($mockSession);
    });

    it('createSession with CommandDefinition objects sends only name/description to RPC and passes originals to registerCommands', function () {
        $handler = fn ($ctx) => 'result';
        $commands = [
            new CommandDefinition(
                name: 'deploy',
                handler: $handler,
                description: 'Deploy the application',
            ),
        ];

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);
        $mockRpcClient->shouldReceive('request')
            ->with('session.create', Mockery::on(function ($params) {
                $cmds = $params['commands'] ?? null;

                return is_array($cmds)
                    && count($cmds) === 1
                    && $cmds[0] === ['name' => 'deploy', 'description' => 'Deploy the application']
                    && ! array_key_exists('handler', $cmds[0]);
            }))
            ->once()
            ->andReturn(['sessionId' => 'test-session-123']);

        $mockSession = Mockery::mock(Session::class);
        $mockSession->shouldReceive('setWorkspacePath')->once()->with(null);
        $mockSession->shouldReceive('registerSkillProvider')->once()->with(null);
        $mockSession->shouldReceive('registerSessionFsProvider')->once()->with(null);
        $mockSession->shouldReceive('registerTools')->once()->with([]);
        $mockSession->shouldReceive('registerCommands')->once()->with($commands);
        $mockSession->shouldReceive('setCapabilities')->once()->with(null);
        $mockSession->shouldReceive('registerPermissionHandler')->once();

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);
        $this->app->bind(Session::class, fn () => $mockSession);

        $client = new Client;
        $client->start();
        $session = $client->createSession([
            'commands' => $commands,
            'onPermissionRequest' => PermissionHandler::approveAll(),
        ]);

        expect($session)->toBe($mockSession);
    });

    it('createSession passes capabilities payload from response to setCapabilities', function () {
        $capabilitiesPayload = ['ui' => ['elicitation' => true]];

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);
        $mockRpcClient->shouldReceive('request')
            ->with('session.create', Mockery::any())
            ->once()
            ->andReturn([
                'sessionId' => 'test-session-123',
                'capabilities' => $capabilitiesPayload,
            ]);

        $mockSession = Mockery::mock(Session::class);
        $mockSession->shouldReceive('setWorkspacePath')->once()->with(null);
        $mockSession->shouldReceive('registerSkillProvider')->once()->with(null);
        $mockSession->shouldReceive('registerSessionFsProvider')->once()->with(null);
        $mockSession->shouldReceive('registerTools')->once()->with([]);
        $mockSession->shouldReceive('registerCommands')->once()->with([]);
        $mockSession->shouldReceive('setCapabilities')->once()->with($capabilitiesPayload);
        $mockSession->shouldReceive('registerPermissionHandler')->once();

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);
        $this->app->bind(Session::class, fn () => $mockSession);

        $client = new Client;
        $client->start();
        $session = $client->createSession([
            'onPermissionRequest' => PermissionHandler::approveAll(),
        ]);

        expect($session)->toBe($mockSession);
    });

    it('createSession sends beta9 tool precedence and applies option flags', function () {
        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);
        $mockRpcClient->shouldReceive('request')
            ->with('session.create', Mockery::on(fn ($params) => ($params['availableTools'] ?? null) === ['builtin:*']
                && ($params['excludedTools'] ?? null) === ['mcp:github-delete_repository']
                && ($params['toolFilterPrecedence'] ?? null) === 'excluded'
                && ($params['customAgentsLocalOnly'] ?? null) === true
                && ! array_key_exists('skipCustomInstructions', $params)
                && ! array_key_exists('coauthorEnabled', $params)
                && ! array_key_exists('manageScheduleEnabled', $params)
                && ! array_key_exists('toolSearch', $params)
                && ! array_key_exists('providers', $params)
                && ! array_key_exists('models', $params)
                && ! array_key_exists('memory', $params)
                && ! array_key_exists('imageGeneration', $params)
                && ! array_key_exists('programmaticToolCalling', $params)
                && ! array_key_exists('canvasProvider', $params)
                && ! array_key_exists('featureFlags', $params)
                && ! array_key_exists('expAssignments', $params)
                && ! array_key_exists('refreshCustomInstructions', $params)
                && ! array_key_exists('diagnostics', $params)
                && ! array_key_exists('requestMcpApps', $params)
                && ! array_key_exists('enableMcpApps', $params)))
            ->once()
            ->andReturn(['sessionId' => 'test-session-123']);
        $mockRpcClient->shouldReceive('request')
            ->with('session.options.update', [
                'sessionId' => 'test-session-123',
                'skipCustomInstructions' => true,
                'customAgentsLocalOnly' => true,
                'coauthorEnabled' => false,
                'manageScheduleEnabled' => true,
            ])
            ->once()
            ->andReturn(['success' => true]);

        $mockSession = Mockery::mock(Session::class);
        $mockSession->shouldReceive('setWorkspacePath')->once()->with(null);
        $mockSession->shouldReceive('registerSkillProvider')->once()->with(null);
        $mockSession->shouldReceive('registerSessionFsProvider')->once()->with(null);
        $mockSession->shouldReceive('registerTools')->once()->with([]);
        $mockSession->shouldReceive('registerCommands')->once()->with([]);
        $mockSession->shouldReceive('setCapabilities')->once()->with(null);
        $mockSession->shouldReceive('registerPermissionHandler')->once();

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);
        $this->app->bind(Session::class, fn () => $mockSession);

        $client = new Client;
        $client->start();
        $session = $client->createSession([
            'availableTools' => ['builtin:*'],
            'excludedTools' => ['mcp:github-delete_repository'],
            'skipCustomInstructions' => true,
            'customAgentsLocalOnly' => true,
            'coauthorEnabled' => false,
            'manageScheduleEnabled' => true,
            'onPermissionRequest' => PermissionHandler::approveAll(),
        ]);

        expect($session)->toBe($mockSession);
    });

    it('forwards custom-agent hooks separately from session callback hooks', function () {
        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);

        $customAgents = [
            [
                'name' => 'restricted-agent',
                'prompt' => 'Review tool usage.',
                'hooks' => [
                    'preToolUse' => [['permissionDecision' => 'deny']],
                ],
            ],
            [
                'name' => 'other-agent',
                'prompt' => 'Review documentation.',
            ],
        ];
        $sessionHooks = new SessionHooks(onPreToolUse: fn () => null);

        $mockRpcClient->shouldReceive('request')
            ->with('session.create', Mockery::on(fn ($params) => ($params['customAgents'] ?? null) === $customAgents
                && ($params['hooks'] ?? null) === true))
            ->once()
            ->andReturn(['sessionId' => 'test-session-123']);

        $mockSession = Mockery::mock(Session::class);
        $mockSession->shouldReceive('setWorkspacePath')->once()->with(null);
        $mockSession->shouldReceive('registerSkillProvider')->once()->with(null);
        $mockSession->shouldReceive('registerSessionFsProvider')->once()->with(null);
        $mockSession->shouldReceive('registerTools')->once()->with([]);
        $mockSession->shouldReceive('registerCommands')->once()->with([]);
        $mockSession->shouldReceive('setCapabilities')->once()->with(null);
        $mockSession->shouldReceive('registerPermissionHandler')->once();
        $mockSession->shouldReceive('registerHooks')->once()->with($sessionHooks->toArray());

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);
        $this->app->bind(Session::class, fn () => $mockSession);

        $client = new Client;
        $client->start();
        $session = $client->createSession(new SessionConfig(
            customAgents: $customAgents,
            hooks: $sessionHooks,
            onPermissionRequest: PermissionHandler::approveAll(),
        ));

        expect($session)->toBe($mockSession);
    });

    it('createSession forwards managed settings options to RPC and Session', function () {
        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);
        $mockRpcClient->shouldReceive('request')
            ->with('session.create', Mockery::on(fn ($params) => ($params['enableManagedSettings'] ?? null) === true
                && ($params['enforceManagedModelDefaults'] ?? null) === true
                && ($params['managedSettings'] ?? null) === ['permissions' => ['deny' => ['Shell(rm *)']]]
                && ($params['excludedManagedSettings'] ?? null) === ['permissions']
                && ($params['enableFileChangeTracking'] ?? null) === true
                && ($params['disabledMcpServers'] ?? null) === ['github']))
            ->once()
            ->andReturn(['sessionId' => 'test-session-123']);

        $mockSession = Mockery::mock(Session::class);
        $mockSession->shouldReceive('setWorkspacePath')->once()->with(null);
        $mockSession->shouldReceive('registerSkillProvider')->once()->with(null);
        $mockSession->shouldReceive('registerSessionFsProvider')->once()->with(null);
        $mockSession->shouldReceive('registerTools')->once()->with([]);
        $mockSession->shouldReceive('registerCommands')->once()->with([]);
        $mockSession->shouldReceive('setCapabilities')->once()->with(null);
        $mockSession->shouldReceive('registerPermissionHandler')->once();

        $capturedParameters = null;

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);
        $this->app->bind(Session::class, function ($app, $parameters) use (&$capturedParameters, $mockSession) {
            $capturedParameters = $parameters;

            return $mockSession;
        });

        $client = new Client;
        $client->start();
        $session = $client->createSession([
            'enableManagedSettings' => true,
            'enforceManagedModelDefaults' => true,
            'managedSettings' => ['permissions' => ['deny' => ['Shell(rm *)']]],
            'excludedManagedSettings' => ['permissions'],
            'enableFileChangeTracking' => true,
            'disabledMcpServers' => ['github'],
            'onPermissionRequest' => PermissionHandler::approveAll(),
        ]);

        expect($session)->toBe($mockSession)
            ->and($capturedParameters['managedSettingsEnabled'] ?? null)->toBeTrue();
    });

    it('createSession sends cloud plugin and directory options in RPC request', function () {
        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);
        $mockRpcClient->shouldReceive('request')
            ->with('session.create', Mockery::on(fn ($params) => ($params['defaultAgent'] ?? null) === ['excludedTools' => ['builtin:bash']]
                && ($params['workingDirectory'] ?? null) === '/workspace/project'
                && ($params['skillDirectories'] ?? null) === []
                && ($params['agentDirectories'] ?? null) === ['../agents']
                && ($params['hookDirectories'] ?? null) === ['../hooks']
                && ($params['pluginDirectories'] ?? null) === ['/app/plugins/reviewer']
                && ($params['instructionDirectories'] ?? null) === ['../instructions']
                && ($params['enableFileHooks'] ?? null) === false
                && ! array_key_exists('remoteSession', $params)
                && ($params['cloud']['repository'] ?? null) === ['owner' => 'myorg', 'name' => 'myrepo', 'branch' => 'main']
                && ($params['toolSearch'] ?? null) === ['enabled' => true, 'deferThreshold' => 12]
                && ($params['imageGeneration'] ?? null) === ['enabled' => true]
                && ($params['programmaticToolCalling'] ?? null) === ['enabled' => true]
                && ($params['canvasProvider'] ?? null) === ['id' => 'host-canvas']
                && ($params['providers'] ?? null) === [['name' => 'openai', 'baseUrl' => 'https://api.example.com']]
                && ($params['models'] ?? null) === [['id' => 'gpt-custom', 'provider' => 'openai']]
                && ($params['memory'] ?? null) === ['enabled' => true]
                && ($params['featureFlags'] ?? null) === ['feature-a' => true]
                && ($params['expAssignments'] ?? null) === ['assignment' => 'treatment']
                && ($params['refreshCustomInstructions'] ?? null) === false
                && ($params['diagnostics'] ?? null) === ['sources' => ['mcp' => ['level' => 'debug']]]
                && ($params['requestMcpApps'] ?? null) === true
                && ! array_key_exists('enableMcpApps', $params)))
            ->once()
            ->andReturn(['sessionId' => 'test-session-123']);

        $mockSession = Mockery::mock(Session::class);
        $mockSession->shouldReceive('setWorkspacePath')->once()->with(null);
        $mockSession->shouldReceive('registerSkillProvider')->once()->with(null);
        $mockSession->shouldReceive('registerSessionFsProvider')->once()->with(null);
        $mockSession->shouldReceive('registerTools')->once()->with([]);
        $mockSession->shouldReceive('registerCommands')->once()->with([]);
        $mockSession->shouldReceive('setCapabilities')->once()->with(null);
        $mockSession->shouldReceive('registerPermissionHandler')->once();

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);
        $this->app->bind(Session::class, fn () => $mockSession);

        $client = new Client;
        $client->start();
        $session = $client->createSession([
            'defaultAgent' => ['excludedTools' => ['builtin:bash']],
            'workingDirectory' => '/workspace/project',
            'skillDirectories' => [],
            'agentDirectories' => ['../agents'],
            'hookDirectories' => ['../hooks'],
            'pluginDirectories' => ['/app/plugins/reviewer'],
            'instructionDirectories' => ['../instructions'],
            'enableFileHooks' => false,
            'remoteSession' => 'export',
            'toolSearch' => new ToolSearchConfig(enabled: true, deferThreshold: 12),
            'imageGeneration' => new ImageGenerationConfig(enabled: true),
            'programmaticToolCalling' => ['enabled' => true],
            'canvasProvider' => new CanvasProviderIdentity(id: 'host-canvas'),
            'providers' => [new NamedProviderConfig(name: 'openai', baseUrl: 'https://api.example.com')],
            'models' => [new ProviderModelConfig(id: 'gpt-custom', provider: 'openai')],
            'memory' => new MemoryConfiguration(enabled: true),
            'featureFlags' => ['feature-a' => true],
            'expAssignments' => ['assignment' => 'treatment'],
            'refreshCustomInstructions' => false,
            'diagnostics' => ['sources' => ['mcp' => ['level' => 'debug']]],
            'enableMcpApps' => true,
            'cloud' => [
                'repository' => [
                    'owner' => 'myorg',
                    'name' => 'myrepo',
                    'branch' => 'main',
                ],
            ],
            'onPermissionRequest' => PermissionHandler::approveAll(),
        ]);

        expect($session)->toBe($mockSession);
    });

    it('resumeSession sends only name/description for commands in RPC request', function () {
        Event::fake();

        $handler = fn ($ctx) => 'result';
        $commands = [
            [
                'name' => 'rollback',
                'description' => 'Rollback last deployment',
                'handler' => $handler,
            ],
        ];

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);
        $mockRpcClient->shouldReceive('request')
            ->with('session.resume', Mockery::on(function ($params) {
                $cmds = $params['commands'] ?? null;

                return is_array($cmds)
                    && count($cmds) === 1
                    && $cmds[0] === ['name' => 'rollback', 'description' => 'Rollback last deployment']
                    && ! array_key_exists('handler', $cmds[0])
                    && ($params['askUserVariant'] ?? null) === 'legacy'
                    && ($params['capi'] ?? null) === ['autoTier' => 'efficiency']
                    && ($params['enforceManagedModelDefaults'] ?? null) === true
                    && ! array_key_exists('toolSearch', $params)
                    && ! array_key_exists('providers', $params)
                    && ! array_key_exists('models', $params)
                    && ! array_key_exists('memory', $params)
                    && ! array_key_exists('imageGeneration', $params)
                    && ! array_key_exists('canvasProvider', $params)
                    && ! array_key_exists('featureFlags', $params)
                    && ! array_key_exists('expAssignments', $params)
                    && ! array_key_exists('diagnostics', $params)
                    && ! array_key_exists('enableCitations', $params)
                    && ! array_key_exists('excludedBuiltinAgents', $params)
                    && ! array_key_exists('sessionLimits', $params)
                    && ! array_key_exists('requestMcpApps', $params)
                    && ! array_key_exists('enableMcpApps', $params);
            }))
            ->once()
            ->andReturn(['sessionId' => 'test-session-123']);

        $mockSession = Mockery::mock(Session::class);
        $mockSession->shouldReceive('setWorkspacePath')->once()->with(null);
        $mockSession->shouldReceive('registerSkillProvider')->once()->with(null);
        $mockSession->shouldReceive('registerSessionFsProvider')->once()->with(null);
        $mockSession->shouldReceive('registerTools')->once()->with([]);
        $mockSession->shouldReceive('registerCommands')->once()->with($commands);
        $mockSession->shouldReceive('setCapabilities')->once()->with(null);
        $mockSession->shouldReceive('registerPermissionHandler')->once();

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);
        $this->app->bind(Session::class, fn () => $mockSession);

        $client = new Client;
        $client->start();
        $session = $client->resumeSession('test-session-123', [
            'commands' => $commands,
            'onPermissionRequest' => PermissionHandler::approveAll(),
            'askUserVariant' => 'legacy',
            'capi' => ['autoTier' => 'efficiency'],
            'enforceManagedModelDefaults' => true,
        ]);

        expect($session)->toBe($mockSession);
    });

    it('resumeSession sends plugin and shared config options without cloud in RPC request', function () {
        Event::fake();

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);
        $mockRpcClient->shouldReceive('request')
            ->with('session.resume', Mockery::on(fn ($params) => ($params['defaultAgent'] ?? null) === ['excludedTools' => ['builtin:bash']]
                && ($params['workingDirectory'] ?? null) === '/workspace/project'
                && ($params['skillDirectories'] ?? null) === ['/app/skills']
                && ($params['agentDirectories'] ?? null) === ['../agents']
                && ($params['hookDirectories'] ?? null) === ['/app/hooks']
                && ($params['pluginDirectories'] ?? null) === ['/app/plugins/reviewer']
                && ($params['instructionDirectories'] ?? null) === ['/app/instructions']
                && ($params['enableFileHooks'] ?? null) === false
                && ! array_key_exists('remoteSession', $params)
                && ($params['largeOutput'] ?? null) === ['enabled' => true, 'maxSizeBytes' => 1024]
                && ($params['requestMcpApps'] ?? null) === true
                && ! array_key_exists('enableMcpApps', $params)
                && ($params['toolSearch'] ?? null) === ['enabled' => true, 'deferThreshold' => 8]
                && ($params['imageGeneration'] ?? null) === ['enabled' => true]
                && ($params['programmaticToolCalling'] ?? null) === ['enabled' => true]
                && ($params['canvasProvider'] ?? null) === ['id' => 'resume-host']
                && ($params['providers'] ?? null) === [['name' => 'anthropic', 'baseUrl' => 'https://api.anthropic.com']]
                && ($params['models'] ?? null) === [['id' => 'claude-custom', 'provider' => 'anthropic']]
                && ($params['memory'] ?? null) === ['enabled' => true]
                && ($params['featureFlags'] ?? null) === ['resume-feature' => false]
                && ($params['expAssignments'] ?? null) === ['resume-assignment' => 'control']
                && ($params['diagnostics'] ?? null) === ['sources' => ['mcp' => ['level' => 'trace']]]
                && ($params['enableCitations'] ?? null) === false
                && ($params['excludedBuiltinAgents'] ?? null) === ['explainer']
                && ($params['sessionLimits'] ?? null) === ['maxAiCredits' => 20.0]
                && ($params['enableSkills'] ?? null) === true
                && ! array_key_exists('cloud', $params)))
            ->once()
            ->andReturn(['sessionId' => 'test-session-123']);

        $mockSession = Mockery::mock(Session::class);
        $mockSession->shouldReceive('setWorkspacePath')->once()->with(null);
        $mockSession->shouldReceive('registerSkillProvider')->once()->with(null);
        $mockSession->shouldReceive('registerSessionFsProvider')->once()->with(null);
        $mockSession->shouldReceive('registerTools')->once()->with([]);
        $mockSession->shouldReceive('registerCommands')->once()->with([]);
        $mockSession->shouldReceive('setCapabilities')->once()->with(null);
        $mockSession->shouldReceive('registerPermissionHandler')->once();

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);
        $this->app->bind(Session::class, fn () => $mockSession);

        $client = new Client;
        $client->start();
        $session = $client->resumeSession('test-session-123', [
            'defaultAgent' => ['excludedTools' => ['builtin:bash']],
            'workingDirectory' => '/workspace/project',
            'skillDirectories' => ['/app/skills'],
            'agentDirectories' => ['../agents'],
            'hookDirectories' => ['/app/hooks'],
            'pluginDirectories' => ['/app/plugins/reviewer'],
            'instructionDirectories' => ['/app/instructions'],
            'enableFileHooks' => false,
            'remoteSession' => 'export',
            'largeOutput' => ['enabled' => true, 'maxSizeBytes' => 1024],
            'toolSearch' => new ToolSearchConfig(enabled: true, deferThreshold: 8),
            'imageGeneration' => new ImageGenerationConfig(enabled: true),
            'programmaticToolCalling' => ['enabled' => true],
            'canvasProvider' => new CanvasProviderIdentity(id: 'resume-host'),
            'providers' => [new NamedProviderConfig(name: 'anthropic', baseUrl: 'https://api.anthropic.com')],
            'models' => [new ProviderModelConfig(id: 'claude-custom', provider: 'anthropic')],
            'memory' => new MemoryConfiguration(enabled: true),
            'featureFlags' => ['resume-feature' => false],
            'expAssignments' => ['resume-assignment' => 'control'],
            'diagnostics' => ['sources' => ['mcp' => ['level' => 'trace']]],
            'enableCitations' => false,
            'excludedBuiltinAgents' => ['explainer'],
            'sessionLimits' => new SessionLimitsConfig(maxAiCredits: 20),
            'enableMcpApps' => true,
            'enableSkills' => true,
            'cloud' => [
                'repository' => [
                    'owner' => 'myorg',
                    'name' => 'myrepo',
                    'branch' => 'main',
                ],
            ],
            'onPermissionRequest' => PermissionHandler::approveAll(),
        ]);

        expect($session)->toBe($mockSession);
    });

    it('throws when createSession called without connection', function () {
        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->never();

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);

        $client = new Client;

        expect(fn () => $client->createSession([
            'onPermissionRequest' => PermissionHandler::approveAll(),
        ]))->toThrow(RuntimeException::class, 'Client not connected');
    });

    it('throws when createSession called without onPermissionRequest', function () {
        $stdin = fopen('php://memory', 'r+');
        $stdout = fopen('php://memory', 'r+');

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        $client = new Client;
        $client->start();

        expect(fn () => $client->createSession([]))
            ->toThrow(InvalidArgumentException::class, 'onPermissionRequest handler is required');

        fclose($stdin);
        fclose($stdout);
    });

    it('throws when resumeSession called without onPermissionRequest', function () {
        $stdin = fopen('php://memory', 'r+');
        $stdout = fopen('php://memory', 'r+');

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);

        $client = new Client;
        $client->start();

        expect(fn () => $client->resumeSession('test-session-123', []))
            ->toThrow(InvalidArgumentException::class, 'onPermissionRequest handler is required');

        fclose($stdin);
        fclose($stdout);
    });

    it('resumeSession resume and returns session', function () {
        Event::fake();

        $stdin = fopen('php://memory', 'r+');
        $stdout = fopen('php://memory', 'r+');

        $mockStdioTransport = Mockery::mock(StdioTransport::class);

        $mockProcessManager = Mockery::mock(ProcessManager::class);
        $mockProcessManager->shouldReceive('start')->once();
        $mockProcessManager->shouldReceive('getStdioTransport')->andReturn($mockStdioTransport);

        $mockRpcClient = Mockery::mock(JsonRpcClient::class);
        $mockRpcClient->shouldReceive('start')->once();
        $mockRpcClient->shouldReceive('setNotificationHandler')->once();
        $mockRpcClient->shouldReceive('setRequestHandler')->times(35);
        $mockRpcClient->shouldReceive('request')
            ->with('connect', ['supportedTaskKinds' => ['agent', 'client', 'shell']])
            ->once()
            ->andReturn(['version' => '', 'protocolVersion' => Protocol::version()]);
        $tool = Tool::define(
            name: 'lookup_fruit',
            description: 'Looks up fruit.',
            parameters: null,
            handler: fn () => ['result' => 'fruit'],
            title: 'Fruit lookup',
            idempotent: true,
            namespace: ['name' => 'fruit', 'description' => 'Fruit lookups'],
        );
        $declarationOnlyTool = Tool::define(
            name: 'lookup_weather',
            description: 'Looks up weather.',
            parameters: null,
        );
        $mockRpcClient->shouldReceive('request')
            ->with('session.resume', Mockery::on(fn ($params) => ($params['toolSearch'] ?? null) === ['enabled' => true, 'deferThreshold' => 6]
                && ($params['imageGeneration'] ?? null) === ['enabled' => true, 'watermark' => true]
                && ($params['programmaticToolCalling'] ?? null) === ['enabled' => true]
                && ($params['canvasProvider'] ?? null) === ['id' => 'resume-object-host']
                && ($params['providers'] ?? null) === [['name' => 'provider', 'baseUrl' => 'https://api.example.com']]
                && ($params['models'] ?? null) === [['id' => 'custom-model', 'provider' => 'provider']]
                && ($params['memory'] ?? null) === ['enabled' => true]
                && ($params['featureFlags'] ?? null) === ['object-feature' => true]
                && ($params['expAssignments'] ?? null) === ['assignment' => 'treatment']
                && ($params['diagnostics'] ?? null) === ['sources' => ['mcp' => ['level' => 'debug']]]
                && ($params['tools'] ?? null) === [[
                    'name' => 'lookup_fruit',
                    'description' => 'Looks up fruit.',
                    'title' => 'Fruit lookup',
                    'hasHandler' => true,
                    'idempotent' => true,
                    'defer' => 'auto',
                    'namespace' => ['name' => 'fruit', 'description' => 'Fruit lookups'],
                ], [
                    'name' => 'lookup_weather',
                    'description' => 'Looks up weather.',
                    'hasHandler' => false,
                    'defer' => 'auto',
                ]]
                && ($params['enableCitations'] ?? null) === true
                && ($params['excludedBuiltinAgents'] ?? null) === ['explainer']
                && ($params['includedBuiltinAgents'] ?? null) === ['researcher']
                && ($params['excludedManagedSettings'] ?? null) === ['permissions']
                && ($params['sessionLimits'] ?? null) === ['maxAiCredits' => 5.0]
                && ! array_key_exists('requestMcpApps', $params)
                && ! array_key_exists('enableMcpApps', $params)))
            ->once()
            ->andReturn(['sessionId' => 'test-session-123']);
        $mockRpcClient->shouldReceive('request')
            ->with('session.options.update', [
                'sessionId' => 'test-session-123',
                'skipCustomInstructions' => true,
                'customAgentsLocalOnly' => true,
                'coauthorEnabled' => false,
                'manageScheduleEnabled' => true,
            ])
            ->once()
            ->andReturn(['success' => true]);

        $mockSession = Mockery::mock(Session::class);
        $mockSession->shouldReceive('setWorkspacePath')->once()->with(null);
        $mockSession->shouldReceive('registerSkillProvider')->once()->with(null);
        $mockSession->shouldReceive('registerSessionFsProvider')->once()->with(null);
        $mockSession->shouldReceive('registerTools')->once()->with([$tool, $declarationOnlyTool]);
        $mockSession->shouldReceive('registerCommands')->once()->with([]);
        $mockSession->shouldReceive('setCapabilities')->once();
        $mockSession->shouldReceive('registerPermissionHandler')->once();

        $this->app->bind(ProcessManager::class, fn () => $mockProcessManager);
        $this->app->bind(JsonRpcClient::class, fn () => $mockRpcClient);
        $this->app->bind(Session::class, fn () => $mockSession);

        $client = new Client;
        $client->start();
        $session = $client->resumeSession('test-session-123', new ResumeSessionConfig(
            onPermissionRequest: PermissionHandler::approveAll(),
            skipCustomInstructions: true,
            customAgentsLocalOnly: true,
            coauthorEnabled: false,
            manageScheduleEnabled: true,
            toolSearch: new ToolSearchConfig(enabled: true, deferThreshold: 6),
            imageGeneration: new ImageGenerationConfig(enabled: true, watermark: true),
            programmaticToolCalling: new ProgrammaticToolCallingConfig(enabled: true),
            canvasProvider: new CanvasProviderIdentity(id: 'resume-object-host'),
            providers: [new NamedProviderConfig(name: 'provider', baseUrl: 'https://api.example.com')],
            models: [new ProviderModelConfig(id: 'custom-model', provider: 'provider')],
            memory: new MemoryConfiguration(enabled: true),
            featureFlags: ['object-feature' => true],
            expAssignments: ['assignment' => 'treatment'],
            diagnostics: ['sources' => ['mcp' => ['level' => 'debug']]],
            enableCitations: true,
            excludedBuiltinAgents: ['explainer'],
            includedBuiltinAgents: ['researcher'],
            excludedManagedSettings: ['permissions'],
            sessionLimits: new SessionLimitsConfig(maxAiCredits: 5),
            tools: [$tool, $declarationOnlyTool],
        ));

        expect($session)->toBe($mockSession);

        Event::assertDispatched(ResumeSession::class);

        fclose($stdin);
        fclose($stdout);
    });

    it('listModelsUsing returns the client instance', function () {
        $client = new Client;

        expect($client->listModelsUsing(fn () => []))->toBe($client);
    });

    it('listModelsUsing with null clears the handler', function () {
        $client = new Client;
        $client->listModelsUsing(fn () => []);
        $client->listModelsUsing(null);

        expect($client->listModelsUsing(null))->toBe($client);
    });

    it('listModels calls custom handler set via listModelsUsing', function () {
        $client = new Client;
        $client->listModelsUsing(fn () => [
            [
                'id' => 'my-model',
                'name' => 'My Model',
                'capabilities' => [
                    'supports' => ['vision' => false],
                    'limits' => ['max_context_window_tokens' => 8192],
                ],
            ],
        ]);

        $models = $client->listModels();

        expect($models)->toHaveCount(1)
            ->and($models[0])->toBeInstanceOf(ModelInfo::class)
            ->and($models[0]->id)->toBe('my-model')
            ->and($models[0]->name)->toBe('My Model');
    });

    it('listModels returns empty array when custom handler returns empty', function () {
        $client = new Client;
        $client->listModelsUsing(fn () => []);

        $models = $client->listModels();

        expect($models)->toBe([]);
    });

    it('getSessionMetadata returns metadata for existing session', function () {
        $mockRpc = Mockery::mock(JsonRpcClient::class);
        $mockRpc->shouldReceive('request')
            ->with('session.getMetadata', ['sessionId' => 'session-123'])
            ->once()
            ->andReturn([
                'session' => [
                    'sessionId' => 'session-123',
                    'startTime' => '2026-01-24T10:00:00Z',
                    'modifiedTime' => '2026-01-24T10:30:00Z',
                    'summary' => 'Test session',
                    'isRemote' => false,
                ],
            ]);

        $client = new Client;
        $ref = new ReflectionClass($client);
        $ref->getProperty('rpcClient')->setValue($client, $mockRpc);
        $ref->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $metadata = $client->getSessionMetadata('session-123');

        expect($metadata)->not->toBeNull()
            ->and($metadata->sessionId)->toBe('session-123')
            ->and($metadata->startTime)->toBe('2026-01-24T10:00:00Z')
            ->and($metadata->modifiedTime)->toBe('2026-01-24T10:30:00Z')
            ->and($metadata->summary)->toBe('Test session')
            ->and($metadata->isRemote)->toBeFalse();
    });

    it('getSessionMetadata returns null for non-existent session', function () {
        $mockRpc = Mockery::mock(JsonRpcClient::class);
        $mockRpc->shouldReceive('request')
            ->with('session.getMetadata', ['sessionId' => 'non-existent'])
            ->once()
            ->andReturn(['session' => null]);

        $client = new Client;
        $ref = new ReflectionClass($client);
        $ref->getProperty('rpcClient')->setValue($client, $mockRpc);
        $ref->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $metadata = $client->getSessionMetadata('non-existent');

        expect($metadata)->toBeNull();
    });

    it('getSessionMetadata returns null when session key is missing', function () {
        $mockRpc = Mockery::mock(JsonRpcClient::class);
        $mockRpc->shouldReceive('request')
            ->with('session.getMetadata', ['sessionId' => 'missing'])
            ->once()
            ->andReturn([]);

        $client = new Client;
        $ref = new ReflectionClass($client);
        $ref->getProperty('rpcClient')->setValue($client, $mockRpc);
        $ref->getProperty('state')->setValue($client, ConnectionState::CONNECTED);

        $metadata = $client->getSessionMetadata('missing');

        expect($metadata)->toBeNull();
    });

    it('getSessionMetadata throws when not connected', function () {
        $client = new Client;

        expect(fn () => $client->getSessionMetadata('session-123'))
            ->toThrow(RuntimeException::class);
    });
});
