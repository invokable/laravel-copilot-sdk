<?php

declare(strict_types=1);

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Enums\AskUserVariant;
use Revolution\Copilot\Enums\MemoryMode;
use Revolution\Copilot\Enums\PermissionMode;
use Revolution\Copilot\Enums\ReasoningEffort;
use Revolution\Copilot\Enums\ServiceTier;
use Revolution\Copilot\Enums\SessionLifecycleMode;
use Revolution\Copilot\Enums\TrustedRootScope;
use Revolution\Copilot\Enums\WorkingDirectoryTrust;
use Revolution\Copilot\Support\ToolSet;
use Revolution\Copilot\Types\CopilotExpAssignmentResponse;
use Revolution\Copilot\Types\ExtensionSources;
use Revolution\Copilot\Types\InfiniteSessionConfig;
use Revolution\Copilot\Types\MemoryConfiguration;
use Revolution\Copilot\Types\ProgrammaticToolCallingConfig;
use Revolution\Copilot\Types\ProviderConfig;
use Revolution\Copilot\Types\Rpc\AutopilotOptions;
use Revolution\Copilot\Types\Rpc\ManagedMcpServerConfig;
use Revolution\Copilot\Types\Rpc\SandboxConfig;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicy;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicyNetwork;
use Revolution\Copilot\Types\Rpc\ServiceTierOptions;
use Revolution\Copilot\Types\Rpc\SessionLimitsConfig;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\SessionHooks;
use Revolution\Copilot\Types\SystemMessageConfig;
use Revolution\Copilot\Types\TrustedRoot;

describe('SessionConfig', function () {
    it('round-trips parkOnAutopilotBlock including false', function () {
        foreach ([true, false] as $value) {
            $typed = new SessionConfig(parkOnAutopilotBlock: $value);
            $fromArray = SessionConfig::fromArray(['parkOnAutopilotBlock' => $value]);

            expect($typed->toArray())->toHaveKey('parkOnAutopilotBlock', $value)
                ->and($fromArray->parkOnAutopilotBlock)->toBe($value)
                ->and($fromArray->toArray())->toHaveKey('parkOnAutopilotBlock', $value);
        }

        expect(SessionConfig::fromArray([])->parkOnAutopilotBlock)->toBeNull()
            ->and((new SessionConfig)->toArray())->not->toHaveKey('parkOnAutopilotBlock');
    });

    it('round-trips additional directory instruction discovery', function () {
        foreach ([true, false] as $value) {
            $typed = new SessionConfig(includeAdditionalDirectoryInstructions: $value);
            $fromArray = SessionConfig::fromArray(['includeAdditionalDirectoryInstructions' => $value]);

            expect($typed->toArray())->toHaveKey('includeAdditionalDirectoryInstructions', $value)
                ->and($fromArray->includeAdditionalDirectoryInstructions)->toBe($value)
                ->and($fromArray->toArray())->toHaveKey('includeAdditionalDirectoryInstructions', $value);
        }

        expect(SessionConfig::fromArray([])->includeAdditionalDirectoryInstructions)->toBeNull()
            ->and((new SessionConfig)->toArray())->not->toHaveKey('includeAdditionalDirectoryInstructions');
    });

    it('round-trips the image retention limit', function () {
        $typed = new SessionConfig(maxImagesRetained: 1);
        $fromArray = SessionConfig::fromArray(['maxImagesRetained' => 5]);

        expect($typed->toArray())->toHaveKey('maxImagesRetained', 1)
            ->and($fromArray->maxImagesRetained)->toBe(5)
            ->and($fromArray->toArray())->toHaveKey('maxImagesRetained', 5)
            ->and(SessionConfig::fromArray([])->maxImagesRetained)->toBeNull()
            ->and((new SessionConfig)->toArray())->not->toHaveKey('maxImagesRetained');
    });

    it('round-trips the repository trust requirement', function () {
        foreach ([true, false] as $value) {
            $typed = new SessionConfig(requireRepositoryTrust: $value);
            $fromArray = SessionConfig::fromArray(['requireRepositoryTrust' => $value]);

            expect($typed->toArray())->toHaveKey('requireRepositoryTrust', $value)
                ->and($fromArray->requireRepositoryTrust)->toBe($value)
                ->and($fromArray->toArray())->toHaveKey('requireRepositoryTrust', $value);
        }

        expect(SessionConfig::fromArray([])->requireRepositoryTrust)->toBeNull()
            ->and((new SessionConfig)->toArray())->not->toHaveKey('requireRepositoryTrust');
    });

    it('round-trips host hooks and lifecycle mode', function () {
        foreach (SessionLifecycleMode::cases() as $mode) {
            $typed = new SessionConfig(enableHostHooks: false, sessionLifecycleMode: $mode);
            $fromArray = SessionConfig::fromArray(['enableHostHooks' => false, 'sessionLifecycleMode' => $mode->value]);

            expect($typed->toArray())->toHaveKey('enableHostHooks', false)->toHaveKey('sessionLifecycleMode', $mode->value)
                ->and($fromArray->enableHostHooks)->toBeFalse()
                ->and($fromArray->sessionLifecycleMode)->toBe($mode)
                ->and($fromArray->toArray())->toHaveKey('enableHostHooks', false)->toHaveKey('sessionLifecycleMode', $mode->value);
        }

        expect((new SessionConfig)->toArray())->not->toHaveKey('enableHostHooks')->not->toHaveKey('sessionLifecycleMode')
            ->and((new SessionConfig(enableHostHooks: true, sessionLifecycleMode: 'per-turn'))->toArray())
            ->toHaveKey('enableHostHooks', true)->toHaveKey('sessionLifecycleMode', 'per-turn');
    });

    it('round-trips extension paths and source overrides', function () {
        $paths = ['/host/extensions/extension.mjs'];
        $sources = ['user' => false, 'project' => true, 'plugins' => false];
        $typed = new SessionConfig(
            extensionPaths: $paths,
            extensionSources: new ExtensionSources(user: false, project: true, plugins: false),
        );
        $fromArray = SessionConfig::fromArray([
            'extensionPaths' => [],
            'extensionSources' => $sources,
        ]);
        $arrayConfig = new SessionConfig(extensionPaths: [], extensionSources: $sources);

        expect($typed->toArray())->toHaveKey('extensionPaths', $paths)
            ->toHaveKey('extensionSources', $sources)
            ->and($fromArray->extensionPaths)->toBe([])
            ->and($fromArray->extensionSources)->toBeInstanceOf(ExtensionSources::class)
            ->and($fromArray->toArray())->toHaveKey('extensionPaths', [])
            ->toHaveKey('extensionSources', $sources)
            ->and($arrayConfig->toArray())->toHaveKey('extensionPaths', [])
            ->toHaveKey('extensionSources', $sources)
            ->and((new SessionConfig)->toArray())->not->toHaveKey('extensionPaths')->not->toHaveKey('extensionSources');
    });

    it('round-trips session disabled extensions and preserves an explicit empty list', function () {
        $ids = ['user:my-ext', 'project:another-ext'];
        $typed = new SessionConfig(disabledExtensions: $ids);
        $fromArray = SessionConfig::fromArray(['disabledExtensions' => $ids]);
        $empty = SessionConfig::fromArray(['disabledExtensions' => []]);

        expect($typed->toArray())->toHaveKey('disabledExtensions', $ids)
            ->and($fromArray->disabledExtensions)->toBe($ids)
            ->and($fromArray->toArray())->toHaveKey('disabledExtensions', $ids)
            ->and($empty->disabledExtensions)->toBe([])
            ->and($empty->toArray())->toHaveKey('disabledExtensions', [])
            ->and(SessionConfig::fromArray([])->disabledExtensions)->toBeNull()
            ->and((new SessionConfig)->toArray())->not->toHaveKey('disabledExtensions');
    });

    it('round-trips service tier and distinguishes a cleared default provider', function () {
        $options = ['tier' => 'flex', 'timeoutSeconds' => 0];
        $typed = new SessionConfig(serviceTier: new ServiceTierOptions(ServiceTier::FLEX, 0), defaultProvider: 'my-provider');
        $array = SessionConfig::fromArray(['serviceTier' => $options, 'defaultProvider' => 'my-provider']);

        expect($typed->toArray())->toHaveKey('serviceTier', $options)->toHaveKey('defaultProvider', 'my-provider')
            ->and($array->serviceTier)->toBeInstanceOf(ServiceTierOptions::class)
            ->and($array->toArray())->toHaveKey('serviceTier', $options)->toHaveKey('defaultProvider', 'my-provider')
            ->and((new SessionConfig(serviceTier: $options))->toArray())->toHaveKey('serviceTier', $options)
            ->and((new SessionConfig)->toArray())->not->toHaveKey('serviceTier')->not->toHaveKey('defaultProvider')
            ->and((new SessionConfig(clearDefaultProvider: true))->toArray())->toHaveKey('defaultProvider', null)
            ->and(SessionConfig::fromArray(['defaultProvider' => null])->toArray())->toHaveKey('defaultProvider', null)
            ->and(SessionConfig::fromArray([])->toArray())->not->toHaveKey('defaultProvider');
    });

    it('serializes working directory trust scopes and omits an unset scope', function () {
        foreach ([
            [WorkingDirectoryTrust::Session, 'session'],
            [WorkingDirectoryTrust::User, 'user'],
        ] as [$scope, $value]) {
            $config = new SessionConfig(trustWorkingDirectory: $scope);
            $fromArray = SessionConfig::fromArray(['trustWorkingDirectory' => $value]);

            expect($config->toArray())->toHaveKey('trustWorkingDirectory', $value);
            expect($fromArray->trustWorkingDirectory)->toBe($scope);
            expect($fromArray->toArray())->toHaveKey('trustWorkingDirectory', $value);
        }

        expect((new SessionConfig)->toArray())->not->toHaveKey('trustWorkingDirectory');
    });

    it('round-trips trusted roots and preserves an explicit empty list', function () {
        $roots = [new TrustedRoot('/workspace/shared', TrustedRootScope::Session)];
        $fromArray = SessionConfig::fromArray(['trustedRoots' => [['path' => '/workspace/shared', 'scope' => 'session']]]);
        $arrayConfig = new SessionConfig(trustedRoots: [['path' => '/workspace/shared', 'scope' => 'session']]);
        $empty = SessionConfig::fromArray(['trustedRoots' => []]);

        expect((new SessionConfig(trustedRoots: $roots))->toArray())
            ->toHaveKey('trustedRoots', [['path' => '/workspace/shared', 'scope' => 'session']])
            ->and($fromArray->trustedRoots[0])->toBeInstanceOf(TrustedRoot::class)
            ->and($fromArray->toArray())->toHaveKey('trustedRoots', [['path' => '/workspace/shared', 'scope' => 'session']])
            ->and($arrayConfig->toArray())->toHaveKey('trustedRoots', [['path' => '/workspace/shared', 'scope' => 'session']])
            ->and($empty->trustedRoots)->toBe([])
            ->and($empty->toArray())->toHaveKey('trustedRoots', [])
            ->and(SessionConfig::fromArray([])->trustedRoots)->toBeNull()
            ->and((new SessionConfig)->toArray())->not->toHaveKey('trustedRoots');
    });

    it('round-trips a session name', function () {
        $config = SessionConfig::fromArray(['name' => 'issue-triage']);

        expect($config->name)->toBe('issue-triage')
            ->and($config->toArray()['name'])->toBe('issue-triage')
            ->and((new SessionConfig(name: 'release-check'))->toArray()['name'])->toBe('release-check');
    });

    it('round-trips interactive user configuration while preserving explicit false', function () {
        $default = new SessionConfig;
        $enabled = SessionConfig::fromArray(['interactiveUser' => true]);
        $explicitFalse = SessionConfig::fromArray(['interactiveUser' => false]);

        expect($default->interactiveUser)->toBeNull()
            ->and($default->toArray())->not->toHaveKey('interactiveUser')
            ->and($enabled->interactiveUser)->toBeTrue()
            ->and($enabled->toArray())->toHaveKey('interactiveUser', true)
            ->and($explicitFalse->interactiveUser)->toBeFalse()
            ->and($explicitFalse->toArray())->toHaveKey('interactiveUser', false);
    });

    it('round-trips allowMultipleToolCalls while preserving explicit false', function () {
        $default = new SessionConfig;
        $enabled = SessionConfig::fromArray(['allowMultipleToolCalls' => true]);
        $explicitFalse = SessionConfig::fromArray(['allowMultipleToolCalls' => false]);

        expect($default->allowMultipleToolCalls)->toBeNull()
            ->and($default->toArray())->not->toHaveKey('allowMultipleToolCalls')
            ->and($enabled->allowMultipleToolCalls)->toBeTrue()
            ->and($enabled->toArray())->toHaveKey('allowMultipleToolCalls', true)
            ->and($explicitFalse->allowMultipleToolCalls)->toBeFalse()
            ->and($explicitFalse->toArray())->toHaveKey('allowMultipleToolCalls', false);
    });

    it('round-trips programmatic tool calling configuration', function () {
        $data = ['enabled' => true];
        $default = new SessionConfig;
        $typed = new SessionConfig(programmaticToolCalling: new ProgrammaticToolCallingConfig(enabled: true));
        $fromArray = SessionConfig::fromArray(['programmaticToolCalling' => $data]);
        $arrayConfig = new SessionConfig(programmaticToolCalling: $data);

        expect($default->programmaticToolCalling)->toBeNull()
            ->and($default->toArray())->not->toHaveKey('programmaticToolCalling')
            ->and($typed->toArray())->toHaveKey('programmaticToolCalling', $data)
            ->and($fromArray->programmaticToolCalling)->toBeInstanceOf(ProgrammaticToolCallingConfig::class)
            ->and($fromArray->toArray())->toHaveKey('programmaticToolCalling', $data)
            ->and($arrayConfig->toArray())->toHaveKey('programmaticToolCalling', $data);
    });

    it('round-trips autopilot configuration while preserving false and zero', function () {
        $options = ['continuationEnabled' => false, 'maxContinues' => 0];
        $config = SessionConfig::fromArray(['autopilot' => $options]);
        $typedConfig = new SessionConfig(autopilot: new AutopilotOptions(
            continuationEnabled: false,
            maxContinues: 0,
        ));

        expect($config->autopilot)->toBeInstanceOf(AutopilotOptions::class)
            ->and($config->toArray())->toHaveKey('autopilot', $options)
            ->and($typedConfig->toArray())->toHaveKey('autopilot', $options)
            ->and((new SessionConfig(autopilot: ['continuationEnabled' => null]))->toArray())
            ->not->toHaveKey('autopilot')
            ->and((new SessionConfig(autopilot: new AutopilotOptions))->toArray())
            ->not->toHaveKey('autopilot')
            ->and((new SessionConfig)->toArray())->not->toHaveKey('autopilot');
    });

    it('serializes ToolSet tool filters', function () {
        $availableTools = (new ToolSet)->addBuiltIn('read_file');
        $excludedTools = (new ToolSet)->addMcp('github-delete_repository');

        $config = new SessionConfig(
            availableTools: $availableTools,
            excludedTools: $excludedTools,
        );

        expect($config->toArray()['availableTools'])->toBe(['builtin:read_file'])
            ->and($config->toArray()['excludedTools'])->toBe(['mcp:github-delete_repository'])
            ->and(SessionConfig::fromArray([
                'availableTools' => $availableTools,
                'excludedTools' => $excludedTools,
            ])->toArray())
            ->toMatchArray([
                'availableTools' => ['builtin:read_file'],
                'excludedTools' => ['mcp:github-delete_repository'],
            ]);
    });

    it('serializes the ask user variant', function () {
        $config = SessionConfig::fromArray(['askUserVariant' => 'elicitation']);

        expect($config->askUserVariant)->toBe(AskUserVariant::ELICITATION)
            ->and($config->toArray()['askUserVariant'])->toBe('elicitation');
    });

    it('serializes the auth client id metadata url', function () {
        $config = SessionConfig::fromArray(['authClientIdMetadataUrl' => 'https://example.com/client-metadata.json']);

        expect($config->authClientIdMetadataUrl)->toBe('https://example.com/client-metadata.json')
            ->and($config->toArray()['authClientIdMetadataUrl'])->toBe('https://example.com/client-metadata.json');
    });

    it('serializes managed MCP servers and refresh custom instructions', function () {
        $config = SessionConfig::fromArray([
            'managedMcpServers' => [
                'catalog-server' => ['displayName' => 'Catalog Server', 'url' => 'https://example.com/mcp'],
            ],
            'refreshCustomInstructions' => true,
            'diagnostics' => ['sources' => ['mcp' => ['level' => 'debug']]],
        ]);

        expect($config->managedMcpServers)->toBe([
            'catalog-server' => ['displayName' => 'Catalog Server', 'url' => 'https://example.com/mcp'],
        ])
            ->and($config->refreshCustomInstructions)->toBeTrue()
            ->and($config->diagnostics)->toBe(['sources' => ['mcp' => ['level' => 'debug']]])
            ->and($config->toArray()['managedMcpServers'])->toBe([
                'catalog-server' => ['displayName' => 'Catalog Server', 'url' => 'https://example.com/mcp'],
            ])
            ->and($config->toArray()['refreshCustomInstructions'])->toBeTrue();
        expect($config->toArray()['diagnostics'])->toBe(['sources' => ['mcp' => ['level' => 'debug']]]);
    });

    it('serializes typed managed MCP server and sandbox policy configuration', function () {
        $config = SessionConfig::fromArray([
            'managedMcpServers' => [
                'docs' => new ManagedMcpServerConfig(
                    displayName: 'Docs',
                    url: 'https://example.test/mcp',
                    tools: ['search'],
                ),
            ],
            'sandbox' => new SandboxConfig(
                enabled: true,
                userPolicy: new SandboxConfigUserPolicy(
                    network: new SandboxConfigUserPolicyNetwork(
                        allowedHosts: ['docs.example.test'],
                        blockedHosts: ['unsafe.example.test'],
                    ),
                ),
            ),
        ]);

        expect($config->toArray()['managedMcpServers']['docs'])->toBe([
            'displayName' => 'Docs',
            'url' => 'https://example.test/mcp',
            'tools' => ['search'],
        ])
            ->and($config->toArray()['sandboxConfig']['userPolicy']['network']['allowedHosts'])
            ->toBe(['docs.example.test'])
            ->and($config->toArray()['sandboxConfig']['userPolicy']['network']['blockedHosts'])
            ->toBe(['unsafe.example.test']);
    });

    it('prefers sandboxConfig to the legacy sandbox alias', function () {
        $sandboxConfig = ['enabled' => true, 'sandboxMcpServers' => false];
        $legacySandbox = ['enabled' => false];
        $config = SessionConfig::fromArray([
            'sandboxConfig' => $sandboxConfig,
            'sandbox' => $legacySandbox,
        ]);

        expect($config->sandboxConfig)->toBeInstanceOf(SandboxConfig::class)
            ->and($config->sandbox)->toBeInstanceOf(SandboxConfig::class)
            ->and($config->toArray()['sandboxConfig'])->toBe($sandboxConfig)
            ->and($config->toArray())->not->toHaveKey('sandbox');
    });

    it('can be created from array with all fields', function () {
        $handler = fn () => true;
        $userInputHandler = fn () => ['answer' => 'test', 'wasFreeform' => false];
        $shellAuthenticationHandler = fn () => ['action' => 'cancel'];
        $exitPlanModeHandler = fn () => ['approved' => true];
        $autoModeSwitchHandler = fn () => ['approved' => true];
        $mcpAuthHandler = fn () => null;
        $preToolUseHook = fn () => null;

        $config = SessionConfig::fromArray([
            'sessionId' => 'test-session-id',
            'clientName' => 'my-app',
            'model' => 'claude-sonnet-4.5',
            'configDir' => '/tmp/config',
            'tools' => [['name' => 'test_tool']],
            'systemMessage' => ['mode' => 'append', 'content' => 'Extra instructions'],
            'availableTools' => ['bash', 'view'],
            'excludedTools' => ['edit'],
            'provider' => ['baseUrl' => 'https://api.example.com'],
            'onPermissionRequest' => $handler,
            'onUserInputRequest' => $userInputHandler,
            'onShellAuthenticationRequest' => $shellAuthenticationHandler,
            'onExitPlanModeRequest' => $exitPlanModeHandler,
            'onAutoModeSwitchRequest' => $autoModeSwitchHandler,
            'onMcpAuthRequest' => $mcpAuthHandler,
            'hooks' => ['onPreToolUse' => $preToolUseHook],
            'workingDirectory' => '/home/user/project',
            'streaming' => true,
            'includeSubAgentStreamingEvents' => false,
            'mcpServers' => ['server1' => ['command' => 'npx']],
            'customAgents' => [[
                'name' => 'agent1',
                'hooks' => [
                    'preToolUse' => [['permissionDecision' => 'deny']],
                ],
            ]],
            'skillDirectories' => ['/path/to/skills'],
            'agentDirectories' => ['/path/to/agents'],
            'hookDirectories' => ['/path/to/hooks'],
            'instructionDirectories' => ['/path/to/instructions'],
            'disabledSkills' => ['skill1'],
            'skipCustomInstructions' => true,
            'customAgentsLocalOnly' => true,
            'coauthorEnabled' => false,
            'manageScheduleEnabled' => true,
            'autoModeRecovery' => true,
            'infiniteSessions' => ['enabled' => true, 'backgroundCompactionThreshold' => 0.80],
            'agent' => 'reviewer',
        ]);

        expect($config->sessionId)->toBe('test-session-id')
            ->and($config->clientName)->toBe('my-app')
            ->and($config->model)->toBe('claude-sonnet-4.5')
            ->and($config->configDir)->toBe('/tmp/config')
            ->and($config->tools)->toBe([['name' => 'test_tool']])
            ->and($config->systemMessage)->toBeInstanceOf(SystemMessageConfig::class)
            ->and($config->availableTools)->toBe(['bash', 'view'])
            ->and($config->excludedTools)->toBe(['edit'])
            ->and($config->provider)->toBeInstanceOf(ProviderConfig::class)
            ->and($config->onPermissionRequest)->toBe($handler)
            ->and($config->onUserInputRequest)->toBe($userInputHandler)
            ->and($config->onShellAuthenticationRequest)->toBe($shellAuthenticationHandler)
            ->and($config->onExitPlanModeRequest)->toBe($exitPlanModeHandler)
            ->and($config->onAutoModeSwitchRequest)->toBe($autoModeSwitchHandler)
            ->and($config->autoModeRecovery)->toBeTrue()
            ->and($config->onMcpAuthRequest)->toBe($mcpAuthHandler)
            ->and($config->hooks)->toBeInstanceOf(SessionHooks::class)
            ->and($config->hooks->onPreToolUse)->toBe($preToolUseHook)
            ->and($config->workingDirectory)->toBe('/home/user/project')
            ->and($config->streaming)->toBeTrue()
            ->and($config->includeSubAgentStreamingEvents)->toBeFalse()
            ->and($config->mcpServers)->toBe(['server1' => ['command' => 'npx']])
            ->and($config->customAgents)->toBe([[
                'name' => 'agent1',
                'hooks' => [
                    'preToolUse' => [['permissionDecision' => 'deny']],
                ],
            ]])
            ->and($config->skillDirectories)->toBe(['/path/to/skills'])
            ->and($config->agentDirectories)->toBe(['/path/to/agents'])
            ->and($config->hookDirectories)->toBe(['/path/to/hooks'])
            ->and($config->instructionDirectories)->toBe(['/path/to/instructions'])
            ->and($config->disabledSkills)->toBe(['skill1'])
            ->and($config->skipCustomInstructions)->toBeTrue()
            ->and($config->customAgentsLocalOnly)->toBeTrue()
            ->and($config->coauthorEnabled)->toBeFalse()
            ->and($config->manageScheduleEnabled)->toBeTrue()
            ->and($config->infiniteSessions)->toBeInstanceOf(InfiniteSessionConfig::class)
            ->and($config->infiniteSessions->enabled)->toBeTrue()
            ->and($config->infiniteSessions->backgroundCompactionThreshold)->toBe(0.80)
            ->and($config->agent)->toBe('reviewer');
    });

    it('can be created from array with minimal fields', function () {
        $config = SessionConfig::fromArray([]);

        expect($config->sessionId)->toBeNull()
            ->and($config->clientName)->toBeNull()
            ->and($config->model)->toBeNull()
            ->and($config->configDir)->toBeNull()
            ->and($config->tools)->toBeNull()
            ->and($config->systemMessage)->toBeNull()
            ->and($config->availableTools)->toBeNull()
            ->and($config->excludedTools)->toBeNull()
            ->and($config->provider)->toBeNull()
            ->and($config->onPermissionRequest)->toBeNull()
            ->and($config->onUserInputRequest)->toBeNull()
            ->and($config->hooks)->toBeNull()
            ->and($config->workingDirectory)->toBeNull()
            ->and($config->streaming)->toBeNull()
            ->and($config->includeSubAgentStreamingEvents)->toBeNull()
            ->and($config->mcpServers)->toBeNull()
            ->and($config->customAgents)->toBeNull()
            ->and($config->skillDirectories)->toBeNull()
            ->and($config->agentDirectories)->toBeNull()
            ->and($config->hookDirectories)->toBeNull()
            ->and($config->instructionDirectories)->toBeNull()
            ->and($config->disabledSkills)->toBeNull()
            ->and($config->skipCustomInstructions)->toBeNull()
            ->and($config->customAgentsLocalOnly)->toBeNull()
            ->and($config->coauthorEnabled)->toBeNull()
            ->and($config->manageScheduleEnabled)->toBeNull()
            ->and($config->infiniteSessions)->toBeNull()
            ->and($config->agent)->toBeNull();
    });

    it('preserves SystemMessageConfig instance when passed directly', function () {
        $systemMessage = new SystemMessageConfig(mode: 'replace', content: 'Custom message');
        $config = SessionConfig::fromArray([
            'systemMessage' => $systemMessage,
        ]);

        expect($config->systemMessage)->toBe($systemMessage);
    });

    it('preserves ProviderConfig instance when passed directly', function () {
        $provider = new ProviderConfig(baseUrl: 'https://api.test.com');
        $config = SessionConfig::fromArray([
            'provider' => $provider,
        ]);

        expect($config->provider)->toBe($provider);
    });

    it('can convert to array with all fields', function () {
        $handler = fn () => true;
        $userInputHandler = fn () => ['answer' => 'test', 'wasFreeform' => false];
        $shellAuthenticationHandler = fn () => ['action' => 'cancel'];
        $exitPlanModeHandler = fn () => ['approved' => true];
        $autoModeSwitchHandler = fn () => ['approved' => true];
        $mcpAuthHandler = fn () => null;
        $preToolUseHook = fn () => null;

        $config = new SessionConfig(
            sessionId: 'session-123',
            clientName: 'my-app',
            model: 'gpt-4',
            configDir: '/config',
            tools: [['name' => 'tool1']],
            systemMessage: new SystemMessageConfig(mode: 'append', content: 'Instructions'),
            availableTools: ['bash'],
            excludedTools: ['view'],
            provider: new ProviderConfig(baseUrl: 'https://api.test.com'),
            onPermissionRequest: $handler,
            onUserInputRequest: $userInputHandler,
            onShellAuthenticationRequest: $shellAuthenticationHandler,
            onExitPlanModeRequest: $exitPlanModeHandler,
            onAutoModeSwitchRequest: $autoModeSwitchHandler,
            onMcpAuthRequest: $mcpAuthHandler,
            hooks: new SessionHooks(onPreToolUse: $preToolUseHook),
            workingDirectory: '/home/user',
            streaming: false,
            includeSubAgentStreamingEvents: true,
            mcpServers: ['server1' => ['command' => 'test']],
            customAgents: [[
                'name' => 'agent1',
                'hooks' => [
                    'preToolUse' => [['permissionDecision' => 'deny']],
                ],
            ]],
            skillDirectories: ['/skills'],
            agentDirectories: ['/agents'],
            hookDirectories: ['/hooks'],
            instructionDirectories: ['/instructions'],
            disabledSkills: ['skill1'],
            skipCustomInstructions: true,
            customAgentsLocalOnly: true,
            coauthorEnabled: false,
            manageScheduleEnabled: true,
            infiniteSessions: new InfiniteSessionConfig(enabled: false),
            agent: 'reviewer',
            autoModeRecovery: true,
        );

        $array = $config->toArray();

        expect($array['sessionId'])->toBe('session-123')
            ->and($array['clientName'])->toBe('my-app')
            ->and($array['model'])->toBe('gpt-4')
            ->and($array['configDir'])->toBe('/config')
            ->and($array['tools'])->toBe([['name' => 'tool1']])
            ->and($array['systemMessage'])->toBe(['mode' => 'append', 'content' => 'Instructions'])
            ->and($array['availableTools'])->toBe(['bash'])
            ->and($array['excludedTools'])->toBe(['view'])
            ->and($array['provider'])->toBe(['baseUrl' => 'https://api.test.com'])
            ->and($array['onPermissionRequest'])->toBe($handler)
            ->and($array['onUserInputRequest'])->toBe($userInputHandler)
            ->and($array['onShellAuthenticationRequest'])->toBe($shellAuthenticationHandler)
            ->and($array['onExitPlanModeRequest'])->toBe($exitPlanModeHandler)
            ->and($array['onAutoModeSwitchRequest'])->toBe($autoModeSwitchHandler)
            ->and($array['autoModeRecovery'])->toBeTrue()
            ->and($array['hooks'])->toBe(['onPreToolUse' => $preToolUseHook])
            ->and($array['workingDirectory'])->toBe('/home/user')
            ->and($array['streaming'])->toBeFalse()
            ->and($array['includeSubAgentStreamingEvents'])->toBeTrue()
            ->and($array['mcpServers'])->toBe(['server1' => ['command' => 'test']])
            ->and($array['customAgents'])->toBe([[
                'name' => 'agent1',
                'hooks' => [
                    'preToolUse' => [['permissionDecision' => 'deny']],
                ],
            ]])
            ->and($array['skillDirectories'])->toBe(['/skills'])
            ->and($array['agentDirectories'])->toBe(['/agents'])
            ->and($array['hookDirectories'])->toBe(['/hooks'])
            ->and($array['instructionDirectories'])->toBe(['/instructions'])
            ->and($array['disabledSkills'])->toBe(['skill1'])
            ->and($array['skipCustomInstructions'])->toBeTrue()
            ->and($array['customAgentsLocalOnly'])->toBeTrue()
            ->and($array['coauthorEnabled'])->toBeFalse()
            ->and($array['manageScheduleEnabled'])->toBeTrue()
            ->and($array['infiniteSessions'])->toBe(['enabled' => false])
            ->and($array['agent'])->toBe('reviewer');

        expect($array)->not->toHaveKey('onMcpAuthRequest');
    });

    it('filters null values in toArray', function () {
        $config = new SessionConfig;

        expect($config->toArray())->toBe([]);
    });

    it('preserves explicitly empty discovery roots in toArray', function () {
        $config = SessionConfig::fromArray([
            'skillDirectories' => [],
            'agentDirectories' => [],
            'hookDirectories' => [],
            'instructionDirectories' => [],
        ]);

        expect($config->toArray())->toMatchArray([
            'skillDirectories' => [],
            'agentDirectories' => [],
            'hookDirectories' => [],
            'instructionDirectories' => [],
        ]);
    });

    it('handles systemMessage as array in toArray', function () {
        $config = new SessionConfig(
            systemMessage: ['mode' => 'replace', 'content' => 'Custom'],
        );

        expect($config->toArray()['systemMessage'])->toBe([
            'mode' => 'replace',
            'content' => 'Custom',
        ]);
    });

    it('handles provider as array in toArray', function () {
        $config = new SessionConfig(
            provider: ['baseUrl' => 'https://api.example.com', 'type' => 'openai'],
        );

        expect($config->toArray()['provider'])->toBe([
            'baseUrl' => 'https://api.example.com',
            'type' => 'openai',
        ]);
    });

    it('preserves InfiniteSessionConfig instance when passed directly', function () {
        $infiniteSessions = new InfiniteSessionConfig(enabled: true, backgroundCompactionThreshold: 0.75);
        $config = SessionConfig::fromArray([
            'infiniteSessions' => $infiniteSessions,
        ]);

        expect($config->infiniteSessions)->toBe($infiniteSessions);
    });

    it('handles infiniteSessions as array in toArray', function () {
        $config = new SessionConfig(
            infiniteSessions: ['enabled' => true, 'bufferExhaustionThreshold' => 0.90],
        );

        expect($config->toArray()['infiniteSessions'])->toBe([
            'enabled' => true,
            'bufferExhaustionThreshold' => 0.90,
        ]);
    });

    it('implements Arrayable interface', function () {
        $config = new SessionConfig;

        expect($config)->toBeInstanceOf(Arrayable::class);
    });

    it('accepts old handler names as aliases', function () {
        $exitPlanModeHandler = fn () => ['approved' => true];
        $autoModeSwitchHandler = fn () => ['approved' => true];
        $mcpAuthHandler = fn () => null;

        $config = SessionConfig::fromArray([
            'onExitPlanMode' => $exitPlanModeHandler,
            'onAutoModeSwitch' => $autoModeSwitchHandler,
            'on_mcp_auth_request' => $mcpAuthHandler,
        ]);

        expect($config->onExitPlanModeRequest)->toBe($exitPlanModeHandler)
            ->and($config->onAutoModeSwitchRequest)->toBe($autoModeSwitchHandler)
            ->and($config->onMcpAuthRequest)->toBe($mcpAuthHandler);
    });

    it('accepts reasoningEffort as enum', function () {
        $config = new SessionConfig(
            reasoningEffort: ReasoningEffort::HIGH,
        );

        expect($config->reasoningEffort)->toBe(ReasoningEffort::HIGH);
    });

    it('accepts reasoningEffort as string', function () {
        $config = new SessionConfig(
            reasoningEffort: 'medium',
        );

        expect($config->reasoningEffort)->toBe('medium');
    });

    it('converts reasoningEffort enum to string in toArray', function () {
        $config = new SessionConfig(
            reasoningEffort: ReasoningEffort::XHIGH,
        );

        $array = $config->toArray();

        expect($array['reasoningEffort'])->toBe('xhigh');
    });

    it('preserves reasoningEffort string in toArray', function () {
        $config = new SessionConfig(
            reasoningEffort: 'low',
        );

        $array = $config->toArray();

        expect($array['reasoningEffort'])->toBe('low');
    });

    it('can be created from array with reasoningEffort as string', function () {
        $config = SessionConfig::fromArray([
            'reasoningEffort' => 'high',
        ]);

        expect($config->reasoningEffort)->toBe('high');
    });

    it('preserves reasoningEffort enum when passed to fromArray', function () {
        $config = SessionConfig::fromArray([
            'reasoningEffort' => ReasoningEffort::MEDIUM,
        ]);

        expect($config->reasoningEffort)->toBe(ReasoningEffort::MEDIUM);
    });

    it('accepts agent parameter', function () {
        $config = new SessionConfig(agent: 'reviewer');

        expect($config->agent)->toBe('reviewer');
    });

    it('includes agent in toArray', function () {
        $config = new SessionConfig(agent: 'code-review');

        expect($config->toArray()['agent'])->toBe('code-review');
    });

    it('can be created from array with agent', function () {
        $config = SessionConfig::fromArray(['agent' => 'my-agent']);

        expect($config->agent)->toBe('my-agent');
    });

    it('excludes agent from toArray when null', function () {
        $config = new SessionConfig;

        expect($config->toArray())->not->toHaveKey('agent');
    });

    it('accepts commands parameter', function () {
        $handler = fn () => null;
        $commands = [
            ['name' => 'deploy', 'handler' => $handler, 'description' => 'Deploy the app'],
        ];

        $config = new SessionConfig(commands: $commands);

        expect($config->commands)->toBe($commands);
    });

    it('includes commands in toArray', function () {
        $handler = fn () => null;
        $config = new SessionConfig(commands: [
            ['name' => 'deploy', 'handler' => $handler],
        ]);

        expect($config->toArray()['commands'])->toHaveCount(1)
            ->and($config->toArray()['commands'][0]['name'])->toBe('deploy');
    });

    it('can be created from array with commands', function () {
        $handler = fn () => null;
        $config = SessionConfig::fromArray([
            'commands' => [
                ['name' => 'test', 'handler' => $handler],
            ],
        ]);

        expect($config->commands)->toHaveCount(1)
            ->and($config->commands[0]['name'])->toBe('test');
    });

    it('excludes commands from toArray when null', function () {
        $config = new SessionConfig;

        expect($config->toArray())->not->toHaveKey('commands');
    });

    it('accepts providers parameter', function () {
        $config = new SessionConfig(
            providers: [['id' => 'my-openai', 'type' => 'openai', 'apiKey' => 'sk-test']],
        );

        expect($config->providers)->toHaveCount(1);
    });

    it('accepts models parameter', function () {
        $config = new SessionConfig(
            models: [['id' => 'gpt-5', 'providerId' => 'my-openai']],
        );

        expect($config->models)->toHaveCount(1);
    });

    it('accepts memory as MemoryConfiguration', function () {
        $memory = new MemoryConfiguration(enabled: true, mode: MemoryMode::UserPrompt);
        $config = new SessionConfig(memory: $memory);

        expect($config->memory)->toBeInstanceOf(MemoryConfiguration::class)
            ->and($config->memory->enabled)->toBeTrue()
            ->and($config->memory->mode)->toBe(MemoryMode::UserPrompt);
    });

    it('accepts memory as array and deserializes to MemoryConfiguration', function () {
        $config = SessionConfig::fromArray([
            'memory' => ['enabled' => true, 'mode' => 'user-prompt'],
        ]);

        expect($config->memory)->toBeInstanceOf(MemoryConfiguration::class)
            ->and($config->memory->enabled)->toBeTrue()
            ->and($config->memory->mode)->toBe(MemoryMode::UserPrompt);
    });

    it('includes providers and models in toArray', function () {
        $config = new SessionConfig(
            providers: [['id' => 'p1', 'type' => 'openai']],
            models: [['id' => 'm1', 'providerId' => 'p1']],
        );

        expect($config->toArray())->toHaveKey('providers')
            ->and($config->toArray())->toHaveKey('models');
    });

    it('includes memory mode in toArray', function () {
        $memory = new MemoryConfiguration(enabled: false, mode: MemoryMode::SystemPrompt);
        $config = new SessionConfig(memory: $memory);

        expect($config->toArray()['memory'])->toBe([
            'enabled' => false,
            'mode' => 'system-prompt',
        ]);
    });

    it('excludes providers/models/memory from toArray when null', function () {
        $config = new SessionConfig;

        expect($config->toArray())->not->toHaveKey('providers')
            ->and($config->toArray())->not->toHaveKey('models')
            ->and($config->toArray())->not->toHaveKey('memory');
    });

    it('accepts enableCitations parameter', function () {
        $config = new SessionConfig(enableCitations: true);

        expect($config->enableCitations)->toBeTrue();
    });

    it('includes enableCitations in toArray', function () {
        $config = new SessionConfig(enableCitations: true);

        expect($config->toArray())->toHaveKey('enableCitations')
            ->and($config->toArray()['enableCitations'])->toBeTrue();
    });

    it('excludes enableCitations from toArray when null', function () {
        $config = new SessionConfig;

        expect($config->toArray())->not->toHaveKey('enableCitations');
    });

    it('can be created from array with enableCitations', function () {
        $config = SessionConfig::fromArray(['enableCitations' => true]);

        expect($config->enableCitations)->toBeTrue();
    });

    it('ignores the removed GitHub cache store setting', function () {
        $config = SessionConfig::fromArray(['enableGitHubCacheStore' => true]);

        expect($config->toArray())->not->toHaveKey('enableGitHubCacheStore');
    });

    it('accepts excludedBuiltinAgents parameter', function () {
        $config = new SessionConfig(excludedBuiltinAgents: ['agent1', 'agent2']);

        expect($config->excludedBuiltinAgents)->toBe(['agent1', 'agent2']);
    });

    it('includes excludedBuiltinAgents in toArray', function () {
        $config = new SessionConfig(excludedBuiltinAgents: ['agent1']);

        expect($config->toArray())->toHaveKey('excludedBuiltinAgents')
            ->and($config->toArray()['excludedBuiltinAgents'])->toBe(['agent1']);
    });

    it('excludes excludedBuiltinAgents from toArray when null', function () {
        $config = new SessionConfig;

        expect($config->toArray())->not->toHaveKey('excludedBuiltinAgents');
    });

    it('can be created from array with excludedBuiltinAgents', function () {
        $config = SessionConfig::fromArray(['excludedBuiltinAgents' => ['agent1', 'agent2']]);

        expect($config->excludedBuiltinAgents)->toBe(['agent1', 'agent2']);
    });

    it('accepts sessionLimits parameter', function () {
        $limits = new SessionLimitsConfig(maxAiCredits: 100.0);
        $config = new SessionConfig(sessionLimits: $limits);

        expect($config->sessionLimits)->toBeInstanceOf(SessionLimitsConfig::class)
            ->and($config->sessionLimits->maxAiCredits)->toBe(100.0);
    });

    it('includes sessionLimits in toArray', function () {
        $config = new SessionConfig(sessionLimits: new SessionLimitsConfig(maxAiCredits: 50.0));

        expect($config->toArray())->toHaveKey('sessionLimits')
            ->and($config->toArray()['sessionLimits'])->toBe(['maxAiCredits' => 50.0]);
    });

    it('excludes sessionLimits from toArray when null', function () {
        $config = new SessionConfig;

        expect($config->toArray())->not->toHaveKey('sessionLimits');
    });

    it('can be created from array with sessionLimits', function () {
        $config = SessionConfig::fromArray(['sessionLimits' => ['maxAiCredits' => 75.0]]);

        expect($config->sessionLimits)->toBeInstanceOf(SessionLimitsConfig::class)
            ->and($config->sessionLimits->maxAiCredits)->toBe(75.0);
    });

    it('accepts sessionLimits as SessionLimitsConfig instance in fromArray', function () {
        $limits = new SessionLimitsConfig(maxAiCredits: 25.0);
        $config = SessionConfig::fromArray(['sessionLimits' => $limits]);

        expect($config->sessionLimits)->toBe($limits);
    });

    it('accepts featureFlags parameter', function () {
        $config = new SessionConfig(featureFlags: ['enable-foo' => true]);

        expect($config->featureFlags)->toBe(['enable-foo' => true]);
    });

    it('includes featureFlags in toArray', function () {
        $config = new SessionConfig(featureFlags: ['enable-foo' => true]);

        expect($config->toArray())->toHaveKey('featureFlags')
            ->and($config->toArray()['featureFlags'])->toBe(['enable-foo' => true]);
    });

    it('excludes featureFlags from toArray when null', function () {
        $config = new SessionConfig;

        expect($config->toArray())->not->toHaveKey('featureFlags');
    });

    it('can be created from array with featureFlags', function () {
        $config = SessionConfig::fromArray(['featureFlags' => ['enable-bar' => false]]);

        expect($config->featureFlags)->toBe(['enable-bar' => false]);
    });

    it('round-trips excluded managed settings', function () {
        $paths = ['permissions'];
        $default = new SessionConfig;
        $fromArray = SessionConfig::fromArray(['excludedManagedSettings' => $paths]);
        $typed = new SessionConfig(excludedManagedSettings: $paths);
        $empty = new SessionConfig(excludedManagedSettings: []);

        expect($default->excludedManagedSettings)->toBeNull()
            ->and($default->toArray())->not->toHaveKey('excludedManagedSettings')
            ->and($fromArray->excludedManagedSettings)->toBe($paths)
            ->and($fromArray->toArray())->toHaveKey('excludedManagedSettings', $paths)
            ->and($typed->toArray())->toHaveKey('excludedManagedSettings', $paths)
            ->and($empty->toArray())->toHaveKey('excludedManagedSettings', []);
    });
});

it('roundtrips allowedModels', function () {
    $config = SessionConfig::fromArray(['allowedModels' => ['gpt-5']]);

    expect($config->allowedModels)->toBe(['gpt-5'])
        ->and($config->toArray()['allowedModels'])->toBe(['gpt-5'])
        ->and((new SessionConfig)->toArray())->not->toHaveKey('allowedModels');
});

it('round-trips valid maxToolTurns and rejects out-of-range values', function () {
    foreach ([0, 10, 4294967295] as $value) {
        expect((new SessionConfig(maxToolTurns: $value))->toArray())->toHaveKey('maxToolTurns', $value)
            ->and(SessionConfig::fromArray(['maxToolTurns' => $value])->toArray())->toHaveKey('maxToolTurns', $value);
    }

    expect((new SessionConfig)->toArray())->not->toHaveKey('maxToolTurns');

    foreach ([-1, 4294967296] as $value) {
        expect(fn () => new SessionConfig(maxToolTurns: $value))->toThrow(InvalidArgumentException::class)
            ->and(fn () => SessionConfig::fromArray(['maxToolTurns' => $value]))->toThrow(InvalidArgumentException::class);
    }
});

it('round-trips permission mode and omits an unset mode', function () {
    foreach ([
        [PermissionMode::Manual, 'manual'],
        [PermissionMode::Assisted, 'assisted'],
        [PermissionMode::AllowAll, 'allow-all'],
    ] as [$mode, $value]) {
        $config = new SessionConfig(permissionMode: $mode);
        $fromArray = SessionConfig::fromArray(['permissionMode' => $value]);

        expect($config->toArray())->toHaveKey('permissionMode', $value)
            ->and($fromArray->permissionMode)->toBe($mode)
            ->and($fromArray->toArray())->toHaveKey('permissionMode', $value);
    }

    expect((new SessionConfig)->toArray())->not->toHaveKey('permissionMode')
        ->and(SessionConfig::fromArray(['permissionMode' => 'assisted'])->permissionMode)->toBe(PermissionMode::Assisted)
        ->and((new SessionConfig(permissionMode: 'assisted'))->toArray())->toHaveKey('permissionMode', 'assisted');
});

it('round-trips the Fusion feedback opt-in and preserves false', function () {
    expect(SessionConfig::fromArray(['fusionFeedback' => true])->toArray())
        ->toHaveKey('fusionFeedback', true)
        ->and((new SessionConfig(fusionFeedback: false))->toArray())
        ->toHaveKey('fusionFeedback', false)
        ->and((new SessionConfig)->toArray())
        ->not->toHaveKey('fusionFeedback');
});

describe('expAssignments in SessionConfig', function () {
    it('accepts expAssignments', function () {
        $config = new SessionConfig(
            model: 'gpt-5',
            expAssignments: ['flag_a' => true, 'flag_b' => 'value'],
        );

        expect($config->expAssignments)->toBe(['flag_a' => true, 'flag_b' => 'value']);
    });

    it('defaults expAssignments to null', function () {
        $config = new SessionConfig(model: 'gpt-5');
        expect($config->expAssignments)->toBeNull();
    });

    it('roundtrips expAssignments', function () {
        $config = SessionConfig::fromArray([
            'model' => 'gpt-5',
            'expAssignments' => [
                'Features' => ['ff_new_feature'],
                'AssignmentContext' => 'session',
            ],
        ]);

        expect($config->expAssignments)->toBeInstanceOf(CopilotExpAssignmentResponse::class);
        expect($config->toArray()['expAssignments'])->toBe([
            'Features' => ['ff_new_feature'],
            'Flights' => [],
            'Configs' => [],
            'AssignmentContext' => 'session',
        ]);
    });

    it('omits expAssignments when null', function () {
        $config = new SessionConfig(model: 'gpt-5');
        expect($config->toArray())->not->toHaveKey('expAssignments');
    });
});
