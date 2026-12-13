<?php

declare(strict_types=1);

use Mockery\MockInterface;
use Revolution\Copilot\Client;
use Revolution\Copilot\Contracts\CopilotClient;
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\CopilotManager;
use Revolution\Copilot\Enums\AgentMode;
use Revolution\Copilot\Enums\WorkingDirectoryTrust;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Process\ProcessManager;
use Revolution\Copilot\Types\EntraAuthConfig;
use Revolution\Copilot\Types\MemoryConfiguration;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\Rpc\ExtensionLaunchProviderResolveRequest;
use Revolution\Copilot\Types\Rpc\GitHubTelemetryNotification;
use Revolution\Copilot\Types\RuntimeConnection;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\SessionEvent;
use Revolution\Copilot\Types\ToolSearchConfig;

use function Pest\Laravel\mock;

beforeEach(function () {
    Copilot::clearResolvedInstances();
});

describe('ensurePermissionHandler', function () {
    /**
     * @param  array|string|bool  $setting
     */
    $callEnsure = function ($setting, array $config = []) {
        $manager = new CopilotManager(['permission_approve' => $setting]);
        $reflection = new ReflectionClass($manager);
        $method = $reflection->getMethod('ensurePermissionHandler');
        $method->setAccessible(true);

        return $method->invoke($manager, $config);
    };

    it('injects denyAll handler for deny-all setting', function () use ($callEnsure) {
        $result = $callEnsure('deny-all');

        expect($result)->toHaveKey('onPermissionRequest')
            ->and($result['onPermissionRequest'])->toBeInstanceOf(Closure::class);

        // Verify it actually denies
        $response = ($result['onPermissionRequest'])(['kind' => 'read'], ['sessionId' => 'x']);
        expect($response['kind'])->toBe('reject');
    });

    it('injects approveSafety handler for approve-safety setting', function () use ($callEnsure) {
        $result = $callEnsure('approve-safety');

        expect($result)->toHaveKey('onPermissionRequest');

        $response = ($result['onPermissionRequest'])(['kind' => 'read'], ['sessionId' => 'x']);
        expect($response['kind'])->toBe('approve-once');

        $response = ($result['onPermissionRequest'])(['kind' => 'shell'], ['sessionId' => 'x']);
        expect($response['kind'])->toBe('reject');
    });

    it('injects approveAll handler for approve-all setting', function () use ($callEnsure) {
        $result = $callEnsure('approve-all');

        expect($result)->toHaveKey('onPermissionRequest');

        $response = ($result['onPermissionRequest'])(['kind' => 'shell'], ['sessionId' => 'x']);
        expect($response['kind'])->toBe('approve-once');
    });

    it('injects approveAll handler for legacy true setting', function () use ($callEnsure) {
        $result = $callEnsure(true);

        expect($result)->toHaveKey('onPermissionRequest');

        $response = ($result['onPermissionRequest'])(['kind' => 'shell'], ['sessionId' => 'x']);
        expect($response['kind'])->toBe('approve-once');
    });

    it('does not inject handler when setting is false', function () use ($callEnsure) {
        $result = $callEnsure(false);

        expect($result)->not->toHaveKey('onPermissionRequest');
    });

    it('does not overwrite existing onPermissionRequest', function () use ($callEnsure) {
        $custom = fn () => ['kind' => 'custom'];
        $result = $callEnsure('deny-all', ['onPermissionRequest' => $custom]);

        expect($result['onPermissionRequest'])->toBe($custom);
    });
});

describe('CopilotManager', function () {
    it('forwards explicit connections through manager and facade entry points', function (RuntimeConnection|array $connection, array $expected) {
        $clients = [];
        $processOptions = [];

        $this->app->bind(ProcessManager::class, function ($app, array $parameters) use (&$processOptions) {
            $processOptions[] = $parameters;

            return Mockery::mock(ProcessManager::class);
        });
        $this->app->bind(Client::class, function ($app, array $parameters) use (&$clients) {
            $client = Mockery::mock(Client::class, [$parameters['options']])->makePartial();
            $client->shouldReceive('start')->once();
            $client->shouldReceive('stop')->andReturn([]);
            $clients[] = [$client, $parameters['options']];

            return $client;
        });

        $manager = new CopilotManager(['connection' => $connection, 'cli_path' => '/fallback', 'cli_args' => ['--fallback'], 'env' => ['EXAMPLE' => 'fallback']]);
        $manager->client();
        $manager->useStdio(['connection' => $connection, 'cli_path' => '/fallback', 'env' => ['EXAMPLE' => 'fallback']]);
        $manager->stop();

        $tcpManager = new CopilotManager(['connection' => $connection, 'url' => 'tcp://127.0.0.1:12345']);
        $tcpManager->client();
        $tcpManager->stop();

        config()->set('copilot.connection', $connection);
        $this->app->forgetInstance('copilot');
        Copilot::clearResolvedInstances();
        Copilot::client();
        Copilot::stop();

        expect($clients)->toHaveCount(4);
        foreach ($clients as [$client, $options]) {
            expect($options['connection'])->toBe($connection)
                ->and($client->isTcpMode())->toBe($expected['tcp']);
            if ($expected['tcp']) {
                $reflection = new ReflectionClass($client);
                expect($reflection->getProperty('connectionToken')->getValue($client))->toBe($expected['token'])
                    ->and($reflection->getProperty('transport')->getValue($client)->port())->toBe(23456);
            }
        }

        if (! $expected['tcp']) {
            expect($processOptions)->toHaveCount(4);
            foreach ($processOptions as $options) {
                expect($options['cliPath'])->toBe('/explicit/copilot')
                    ->and($options['cliArgs'])->toBe(['--explicit'])
                    ->and($options['env'])->toBe(['EXAMPLE' => 'value']);
            }
        }
    })->with([
        'stdio object' => [RuntimeConnection::forStdio('/explicit/copilot', ['--explicit'], ['EXAMPLE' => 'value']), ['tcp' => false]],
        'stdio array' => [['kind' => 'stdio', 'path' => '/explicit/copilot', 'args' => ['--explicit'], 'env' => ['EXAMPLE' => 'value']], ['tcp' => false]],
        'uri object' => [RuntimeConnection::forUri('tcp://127.0.0.1:23456', 'test-token'), ['tcp' => true, 'token' => 'test-token']],
        'uri array' => [['kind' => 'uri', 'url' => 'tcp://127.0.0.1:23456', 'connectionToken' => 'test-token'], ['tcp' => true, 'token' => 'test-token']],
    ]);

    it('preserves legacy connection options when no explicit connection is configured', function () {
        $receivedOptions = [];
        $processOptions = [];
        $this->app->bind(ProcessManager::class, function ($app, array $parameters) use (&$processOptions) {
            $processOptions = $parameters;

            return Mockery::mock(ProcessManager::class);
        });
        $this->app->bind(Client::class, function ($app, array $parameters) use (&$receivedOptions) {
            $receivedOptions[] = $parameters['options'];
            $client = Mockery::mock(CopilotClient::class);
            $client->shouldReceive('start')->once();
            $client->shouldReceive('stop')->andReturn([]);

            return $client;
        });

        it('uses the legacy environment when the stdio connection does not specify one', function () {
            $processOptions = [];
            $this->app->bind(ProcessManager::class, function ($app, array $parameters) use (&$processOptions) {
                $processOptions = $parameters;

                return Mockery::mock(ProcessManager::class);
            });

            new Client(['connection' => RuntimeConnection::forStdio(), 'env' => ['EXAMPLE' => 'fallback']]);

            expect($processOptions['env'])->toBe(['EXAMPLE' => 'fallback']);
        });

        $manager = new CopilotManager(['cli_path' => '/legacy/copilot', 'cli_args' => ['--legacy']]);
        $manager->client();
        $manager->stop();
        $tcpManager = new CopilotManager(['url' => 'tcp://127.0.0.1:12345']);
        $tcpManager->client();
        $tcpManager->stop();

        expect($receivedOptions[0])->not->toHaveKey('connection')
            ->and($receivedOptions[0]['cli_path'])->toBe('/legacy/copilot')
            ->and($receivedOptions[0]['cli_args'])->toBe(['--legacy'])
            ->and($receivedOptions[1])->not->toHaveKey('connection')
            ->and($receivedOptions[1]['cli_url'])->toBe('tcp://127.0.0.1:12345');

        $stdioClient = new Client($receivedOptions[0]);
        $tcpClient = new Client($receivedOptions[1]);
        expect($stdioClient->isTcpMode())->toBeFalse()
            ->and($processOptions['cliPath'])->toBe('/legacy/copilot')
            ->and($processOptions['cliArgs'])->toBe(['--legacy'])
            ->and($tcpClient->isTcpMode())->toBeTrue()
            ->and((new ReflectionClass($tcpClient))->getProperty('transport')->getValue($tcpClient)->port())->toBe(12345);
    });

    it('rejects process authentication options with a configured URI connection', function (array $auth) {
        $manager = new CopilotManager([
            'connection' => RuntimeConnection::forUri('tcp://127.0.0.1:23456'),
            ...$auth,
        ]);

        expect(fn () => $manager->client())->toThrow(InvalidArgumentException::class, 'external server manages its own auth');
    })->with([
        [['github_token' => 'example']],
        [['use_logged_in_user' => false]],
    ]);

    it('can be instantiated with config', function () {
        $manager = new CopilotManager([
            'cli_path' => '/usr/bin/copilot',
            'timeout' => 120,
        ]);

        expect($manager)->toBeInstanceOf(CopilotManager::class);
    });

    it('returns null client before client is called', function () {
        $manager = new CopilotManager;

        // Use reflection to check internal state
        $reflection = new ReflectionClass($manager);
        $property = $reflection->getProperty('client');
        $property->setAccessible(true);

        expect($property->getValue($manager))->toBeNull();
    });

    it('creates client via app container', function () {
        // Mock the Client class
        $mockClient = Mockery::mock(CopilotClient::class);
        $mockClient->shouldReceive('start')->once();
        $mockClient->shouldReceive('stop')->andReturn([]); // For destructor

        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager(['cli_path' => '/test/path']);
        $client = $manager->client();

        expect($client)->toBe($mockClient);

        // Prevent destructor from calling stop twice
        $manager->stop();
    });

    it('reuses existing client on subsequent client calls', function () {
        $mockClient = Mockery::mock(CopilotClient::class);
        $mockClient->shouldReceive('start')->once(); // Should only be called once
        $mockClient->shouldReceive('stop')->andReturn([]); // For destructor

        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager;

        $client1 = $manager->client();
        $client2 = $manager->client();

        expect($client1)->toBe($client2);

        // Prevent destructor from calling stop twice
        $manager->stop();
    });

    it('stop method clears the client', function () {
        $mockClient = Mockery::mock(CopilotClient::class);
        $mockClient->shouldReceive('start')->once();
        $mockClient->shouldReceive('stop')->once();

        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager;
        $manager->client();
        $manager->stop();

        // Use reflection to verify client is null
        $reflection = new ReflectionClass($manager);
        $property = $reflection->getProperty('client');
        $property->setAccessible(true);

        expect($property->getValue($manager))->toBeNull();
    });

    it('start method calls callback with session', function () {
        $mockSession = Mockery::mock(CopilotSession::class);
        $mockSession->shouldReceive('disconnect')->once();

        $mockClient = Mockery::mock(CopilotClient::class);
        $mockClient->shouldReceive('start')->once();
        $mockClient->shouldReceive('createSession')
            ->with(Mockery::on(fn ($config) => $config->toolSearch instanceof ToolSearchConfig
                && $config->toolSearch->enabled === true))
            ->once()
            ->andReturn($mockSession);
        $mockClient->shouldReceive('stop')->andReturn([]);

        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager;
        $callbackCalled = false;
        $receivedSession = null;

        $result = $manager->start(function (CopilotSession $session) use (&$callbackCalled, &$receivedSession) {
            $callbackCalled = true;
            $receivedSession = $session;

            return 'callback-result';
        }, config: new SessionConfig(toolSearch: new ToolSearchConfig(enabled: true)));

        expect($callbackCalled)->toBeTrue()
            ->and($receivedSession)->toBe($mockSession)
            ->and($result)->toBe('callback-result');

        $manager->stop();
    });

    it('start method destroys session even on exception', function () {
        $mockSession = Mockery::mock(CopilotSession::class);
        $mockSession->shouldReceive('disconnect')->once(); // Must be called even on exception

        $mockClient = Mockery::mock(CopilotClient::class);
        $mockClient->shouldReceive('start')->once();
        $mockClient->shouldReceive('createSession')->once()->andReturn($mockSession);
        $mockClient->shouldReceive('stop')->andReturn([]);

        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager;

        try {
            $manager->start(function () {
                throw new RuntimeException('Test error');
            });
        } catch (RuntimeException $e) {
            expect($e->getMessage())->toBe('Test error');
        }

        $manager->stop();
    });

    it('createSession returns session from client', function () {
        $mockSession = Mockery::mock(CopilotSession::class);

        $mockClient = Mockery::mock(CopilotClient::class);
        $mockClient->shouldReceive('start')->once();
        $mockClient->shouldReceive('createSession')
            ->with(Mockery::on(fn ($config) => isset($config->toArray()['model'])
                && ($config->toArray()['interactiveUser'] ?? null) === true))
            ->once()
            ->andReturn($mockSession);
        $mockClient->shouldReceive('stop')->andReturn([]);

        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager(['model' => 'gpt-4']);
        $session = $manager->createSession(['interactiveUser' => true]);

        expect($session)->toBe($mockSession);

        $manager->stop();
    });

    it('run method executes sendAndWait', function () {
        $mockEvent = SessionEvent::fromArray([
            'type' => 'assistant.message',
            'data' => ['content' => 'Test response'],
        ]);

        $mockSession = Mockery::mock(CopilotSession::class);
        $mockSession->shouldReceive('sendAndWait')
            ->with('test prompt', null, null, null, null, 60.0, null, null)
            ->once()
            ->andReturn($mockEvent);
        $mockSession->shouldReceive('disconnect')->once();

        $mockClient = Mockery::mock(CopilotClient::class);
        $mockClient->shouldReceive('start')->once();
        $mockClient->shouldReceive('createSession')
            ->with(Mockery::on(fn ($config) => $config->memory instanceof MemoryConfiguration
                && $config->memory->enabled))
            ->once()
            ->andReturn($mockSession);
        $mockClient->shouldReceive('stop')->andReturn([]);

        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager(['timeout' => 60.0]);
        $result = $manager->run('test prompt', config: new SessionConfig(memory: new MemoryConfiguration(enabled: true)));

        expect($result)->toBe($mockEvent)
            ->and($result->content())->toBe('Test response');

        $manager->stop();
    });

    it('run uses configured timeout', function () {
        $mockSession = Mockery::mock(CopilotSession::class);
        $mockSession->shouldReceive('sendAndWait')
            ->with('prompt', null, null, null, null, 120.0, null, null) // Custom timeout
            ->once()
            ->andReturn(null);
        $mockSession->shouldReceive('disconnect')->once();

        $mockClient = Mockery::mock(CopilotClient::class);
        $mockClient->shouldReceive('start')->once();
        $mockClient->shouldReceive('createSession')->once()->andReturn($mockSession);
        $mockClient->shouldReceive('stop')->andReturn([]);

        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager(['timeout' => 120.0]);
        $manager->run('prompt');

        $manager->stop();
    });

    it('run passes request headers', function () {
        $requestHeaders = ['x-test-header' => 'test-value'];

        $mockSession = Mockery::mock(CopilotSession::class);
        $mockSession->shouldReceive('sendAndWait')
            ->with('prompt', null, null, null, $requestHeaders, 120.0, null, null)
            ->once()
            ->andReturn(null);
        $mockSession->shouldReceive('disconnect')->once();

        $mockClient = Mockery::mock(CopilotClient::class);
        $mockClient->shouldReceive('start')->once();
        $mockClient->shouldReceive('createSession')->once()->andReturn($mockSession);
        $mockClient->shouldReceive('stop')->andReturn([]);

        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager(['timeout' => 120.0]);
        $manager->run('prompt', requestHeaders: $requestHeaders);

        $manager->stop();
    });

    it('run passes agent mode to sendAndWait', function () {
        $mockSession = Mockery::mock(CopilotSession::class);
        $mockSession->shouldReceive('sendAndWait')
            ->with('prompt', null, null, AgentMode::PLAN, null, 120.0, null, null)
            ->once()
            ->andReturn(null);
        $mockSession->shouldReceive('disconnect')->once();

        $mockClient = Mockery::mock(CopilotClient::class);
        $mockClient->shouldReceive('start')->once();
        $mockClient->shouldReceive('createSession')->once()->andReturn($mockSession);
        $mockClient->shouldReceive('stop')->andReturn([]);

        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager(['timeout' => 120.0]);
        $manager->run('prompt', agentMode: AgentMode::PLAN);

        $manager->stop();
    });

    it('run accepts agent mode string', function () {
        $mockSession = Mockery::mock(CopilotSession::class);
        $mockSession->shouldReceive('sendAndWait')
            ->with('prompt', null, null, 'shell', null, 120.0, null, null)
            ->once()
            ->andReturn(null);
        $mockSession->shouldReceive('disconnect')->once();

        $mockClient = Mockery::mock(CopilotClient::class);
        $mockClient->shouldReceive('start')->once();
        $mockClient->shouldReceive('createSession')->once()->andReturn($mockSession);
        $mockClient->shouldReceive('stop')->andReturn([]);

        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager(['timeout' => 120.0]);
        $manager->run('prompt', agentMode: 'shell');

        $manager->stop();
    });

    it('resume session', function () {
        $mockClient = mock(CopilotClient::class, function (MockInterface $mock) {
            $mockSession = mock(CopilotSession::class);
            $mockSession->expects('disconnect')->once();

            $mock->expects('start')->once();
            $mock->expects('resumeSession')
                ->with('resume-id', Mockery::on(fn ($config) => $config->toolSearch instanceof ToolSearchConfig
                    && $config->toolSearch->deferThreshold === 9
                    && $config->trustWorkingDirectory === WorkingDirectoryTrust::Session))
                ->once()
                ->andReturn($mockSession);
            $mock->expects('stop')->andReturn([]);
        });
        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager;
        $manager->start(
            function () {},
            config: new ResumeSessionConfig(
                toolSearch: new ToolSearchConfig(enabled: true, deferThreshold: 9),
                trustWorkingDirectory: WorkingDirectoryTrust::Session,
            ),
            resume: 'resume-id',
        );

        $manager->stop();
    });

    it('forwards GitHub telemetry handlers from manager configuration and useStdio options', function () {
        $handler = fn (GitHubTelemetryNotification $notification) => null;
        $receivedOptions = [];

        $this->app->bind(Client::class, function ($app, array $parameters) use (&$receivedOptions) {
            $receivedOptions[] = $parameters['options'];

            $client = Mockery::mock(CopilotClient::class);
            $client->shouldReceive('start')->once();
            $client->shouldReceive('stop')->andReturn([]);

            return $client;
        });

        $manager = new CopilotManager(['onGitHubTelemetry' => $handler]);
        $manager->client();
        $manager->useStdio(['on_github_telemetry' => $handler]);
        $manager->stop();

        expect($receivedOptions)->toHaveCount(2)
            ->and($receivedOptions[0]['onGitHubTelemetry'])->toBe($handler)
            ->and($receivedOptions[1]['on_github_telemetry'])->toBe($handler);
    });

    it('forwards Entra registration from manager configuration and transport options', function () {
        $entra = new EntraAuthConfig(clientId: 'host-application-id', tokenProvider: fn () => ['kind' => 'unavailable']);
        $receivedOptions = [];

        $this->app->bind(Client::class, function ($app, array $parameters) use (&$receivedOptions) {
            $receivedOptions[] = $parameters['options'];

            $client = Mockery::mock(CopilotClient::class);
            $client->shouldReceive('start')->once();
            $client->shouldReceive('stop')->andReturn([]);

            return $client;
        });

        it('forwards GitHub OAuth credentials through all manager paths', function (array $credentials) {
            $receivedOptions = [];
            $this->app->bind(Client::class, function ($app, array $parameters) use (&$receivedOptions) {
                $receivedOptions[] = $parameters['options'];
                $client = Mockery::mock(CopilotClient::class);
                $client->shouldReceive('start')->once();
                $client->shouldReceive('stop')->andReturn([]);

                return $client;
            });

            $manager = new CopilotManager($credentials);
            $manager->client();
            $manager->useStdio($credentials);
            $manager->stop();
            $tcpManager = new CopilotManager([...$credentials, 'url' => 'tcp://127.0.0.1:12345']);
            $tcpManager->client();
            $tcpManager->useTcp('tcp://127.0.0.1:12345');
            $tcpManager->stop();

            expect($receivedOptions)->toHaveCount(4);
            foreach ($receivedOptions as $options) {
                foreach ($credentials as $key => $value) {
                    expect($options)->toHaveKey($key, $value);
                }
            }
        })->with([
            [['github_client_id' => 'app-id', 'github_client_secret' => 'example-secret']],
            [['githubClientId' => 'app-id', 'githubClientSecret' => 'example-secret']],
        ]);

        $manager = new CopilotManager(['entra' => $entra]);
        $manager->client();
        $manager->useStdio(['entra' => $entra]);
        $manager->stop();

        $tcpManager = new CopilotManager(['entra' => $entra, 'url' => 'tcp://127.0.0.1:12345']);
        $tcpManager->client();
        $tcpManager->useTcp('tcp://127.0.0.1:12345');
        $tcpManager->stop();

        expect($receivedOptions)->toHaveCount(4)
            ->and($receivedOptions[0]['entra'])->toBe($entra)
            ->and($receivedOptions[1]['entra'])->toBe($entra)
            ->and($receivedOptions[2]['entra'])->toBe($entra)
            ->and($receivedOptions[3]['entra'])->toBe($entra);
    });

    it('forwards built-in plugin directories from manager configuration and useStdio options', function () {
        $receivedOptions = [];

        $this->app->bind(Client::class, function ($app, array $parameters) use (&$receivedOptions) {
            $receivedOptions[] = $parameters['options'];

            $client = Mockery::mock(CopilotClient::class);
            $client->shouldReceive('start')->once();
            $client->shouldReceive('stop')->andReturn([]);

            return $client;
        });

        config(['copilot.builtin_plugin_directories' => ['/config/plugins']]);

        $manager = new CopilotManager(config('copilot'));
        $manager->client();
        $manager->useStdio(['builtinPluginDirectories' => ['/stdio/plugins']]);
        $manager->stop();

        $tcpManager = new CopilotManager([
            'url' => 'tcp://127.0.0.1:12345',
            'builtinPluginDirectories' => ['/tcp/plugins'],
        ]);
        $tcpManager->client();
        $tcpManager->stop();

        expect($receivedOptions)->toHaveCount(3)
            ->and($receivedOptions[0]['builtin_plugin_directories'])->toBe(['/config/plugins'])
            ->and($receivedOptions[1]['builtinPluginDirectories'])->toBe(['/stdio/plugins'])
            ->and($receivedOptions[2]['builtinPluginDirectories'])->toBe(['/tcp/plugins']);
    });

    it('forwards extension launch providers from manager and transport options', function () {
        $handler = fn (ExtensionLaunchProviderResolveRequest $request) => null;
        $receivedOptions = [];

        $this->app->bind(Client::class, function ($app, array $parameters) use (&$receivedOptions) {
            $receivedOptions[] = $parameters['options'];

            $client = Mockery::mock(CopilotClient::class);
            $client->shouldReceive('start')->once();
            $client->shouldReceive('stop')->andReturn([]);

            return $client;
        });

        $manager = new CopilotManager(['extensionLaunchProvider' => $handler]);
        $manager->client();
        $manager->useStdio(['extension_launch_provider' => $handler]);
        $manager->stop();

        $tcpManager = new CopilotManager([
            'url' => 'tcp://127.0.0.1:12345',
            'extension_launch_provider' => $handler,
        ]);
        $tcpManager->client();
        $tcpManager->stop();

        expect($receivedOptions)->toHaveCount(3)
            ->and($receivedOptions[0]['extensionLaunchProvider'])->toBe($handler)
            ->and($receivedOptions[1]['extension_launch_provider'])->toBe($handler)
            ->and($receivedOptions[2]['extension_launch_provider'])->toBe($handler);
    });

    it('forwards session handoff options through every transport path', function () {
        $handoff = ['progress' => fn () => null, 'confirm' => fn () => true];
        $receivedOptions = [];
        $this->app->bind(Client::class, function ($app, array $parameters) use (&$receivedOptions) {
            $receivedOptions[] = $parameters['options'];
            $client = Mockery::mock(CopilotClient::class);
            $client->shouldReceive('start')->once();
            $client->shouldReceive('stop')->andReturn([]);

            return $client;
        });

        $manager = new CopilotManager(['sessionHandoff' => $handoff]);
        $manager->client();
        $manager->useStdio(['session_handoff' => $handoff]);
        $manager->stop();
        $tcpManager = new CopilotManager(['url' => 'tcp://127.0.0.1:12345', 'session_handoff' => $handoff]);
        $tcpManager->client();
        $tcpManager->stop();
        $useTcpManager = new CopilotManager(['sessionHandoff' => $handoff]);
        $useTcpManager->useTcp('tcp://127.0.0.1:12345');
        $useTcpManager->stop();

        expect($receivedOptions)->toHaveCount(4)
            ->and($receivedOptions[0]['sessionHandoff'])->toBe($handoff)
            ->and($receivedOptions[1]['session_handoff'])->toBe($handoff)
            ->and($receivedOptions[2]['session_handoff'])->toBe($handoff)
            ->and($receivedOptions[3]['sessionHandoff'])->toBe($handoff);
    });

    it('forwards network options from manager and transport configuration', function () {
        $network = [
            'resolveProxy' => fn () => 'DIRECT',
            'authenticateBasic' => fn () => null,
        ];
        $receivedOptions = [];

        $this->app->bind(Client::class, function ($app, array $parameters) use (&$receivedOptions) {
            $receivedOptions[] = $parameters['options'];

            $client = Mockery::mock(CopilotClient::class);
            $client->shouldReceive('start')->once();
            $client->shouldReceive('stop')->andReturn([]);

            return $client;
        });

        $manager = new CopilotManager(['network' => $network]);
        $manager->client();
        $manager->useStdio(['network' => $network]);
        $manager->stop();

        $tcpManager = new CopilotManager([
            'url' => 'tcp://127.0.0.1:12345',
            'network' => $network,
        ]);
        $tcpManager->client();
        $tcpManager->stop();

        $useTcpManager = new CopilotManager([
            'url' => 'tcp://127.0.0.1:12345',
            'network' => $network,
        ]);
        $useTcpManager->useTcp('tcp://127.0.0.1:12345');
        $useTcpManager->stop();

        expect($receivedOptions)->toHaveCount(4)
            ->and($receivedOptions[0]['network'])->toBe($network)
            ->and($receivedOptions[1]['network'])->toBe($network)
            ->and($receivedOptions[2]['network'])->toBe($network)
            ->and($receivedOptions[3]['network'])->toBe($network);
    });

    it('forwards request handlers from manager and transport options', function () {
        $handler = fn () => null;
        $receivedOptions = [];

        $this->app->bind(Client::class, function ($app, array $parameters) use (&$receivedOptions) {
            $receivedOptions[] = $parameters['options'];

            $client = Mockery::mock(CopilotClient::class);
            $client->shouldReceive('start')->once();
            $client->shouldReceive('stop')->andReturn([]);

            return $client;
        });

        $manager = new CopilotManager(['request_handler' => $handler]);
        $manager->client();
        $manager->useStdio(['requestHandler' => $handler]);
        $manager->stop();

        $tcpManager = new CopilotManager([
            'url' => 'tcp://127.0.0.1:12345',
            'request_handler' => $handler,
        ]);
        $tcpManager->client();
        $tcpManager->stop();

        expect($receivedOptions)->toHaveCount(3)
            ->and($receivedOptions[0]['request_handler'])->toBe($handler)
            ->and($receivedOptions[1]['requestHandler'])->toBe($handler)
            ->and($receivedOptions[2]['request_handler'])->toBe($handler);
    });

    it('forwards client mode through configured stdio and TCP options', function () {
        $receivedOptions = [];

        $this->app->bind(Client::class, function ($app, array $parameters) use (&$receivedOptions) {
            $receivedOptions[] = $parameters['options'];

            $client = Mockery::mock(CopilotClient::class);
            $client->shouldReceive('start')->once();
            $client->shouldReceive('stop')->andReturn([]);

            return $client;
        });

        $configuredManager = new CopilotManager(['mode' => 'empty']);
        $configuredManager->client();
        $configuredManager->stop();

        $defaultManager = new CopilotManager;
        $defaultManager->useStdio();
        $defaultManager->stop();

        $stdioManager = new CopilotManager;
        $stdioManager->useStdio(['mode' => 'empty']);
        $stdioManager->stop();

        $tcpManager = new CopilotManager(['mode' => 'empty']);
        $tcpManager->useTcp('tcp://127.0.0.1:12345');
        $tcpManager->stop();

        expect($receivedOptions)->toHaveCount(4)
            ->and($receivedOptions[0]['mode'])->toBe('empty')
            ->and($receivedOptions[1]['mode'])->toBe('copilot-cli')
            ->and($receivedOptions[2]['mode'])->toBe('empty')
            ->and($receivedOptions[3]['mode'])->toBe('empty');
    });

    it('use stdio', function () {
        $mockClient = mock(CopilotClient::class, function (MockInterface $mock) {
            $mock->expects('start')->once();
            $mock->expects('stop')->andReturn([]);
        });
        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager;
        $manager->useStdio();

        $manager->stop();
    });

    it('use tcp', function () {
        $mockClient = mock(CopilotClient::class, function (MockInterface $mock) {
            $mock->expects('start')->once();
            $mock->expects('stop')->andReturn([]);
        });
        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager;
        $manager->useTcp(url: '127.0.0.1:12345');

        $manager->stop();
    });

    it('use tcp exception', function () {
        $this->expectException(RuntimeException::class);

        $mockClient = mock(CopilotClient::class, function (MockInterface $mock) {
            $mock->expects('start')->never();
        });
        $this->app->bind(Client::class, fn () => $mockClient);

        $manager = new CopilotManager;
        $manager->useTcp();

        $manager->stop();
    });
});
