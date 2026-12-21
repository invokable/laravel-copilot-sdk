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
use Revolution\Copilot\Types\CanvasProviderIdentity;
use Revolution\Copilot\Types\CopilotExpAssignmentResponse;
use Revolution\Copilot\Types\ExtensionSources;
use Revolution\Copilot\Types\ImageGenerationConfig;
use Revolution\Copilot\Types\InfiniteSessionConfig;
use Revolution\Copilot\Types\LargeToolOutputConfig;
use Revolution\Copilot\Types\MemoryConfiguration;
use Revolution\Copilot\Types\ProgrammaticToolCallingConfig;
use Revolution\Copilot\Types\ProviderConfig;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\Rpc\AutopilotOptions;
use Revolution\Copilot\Types\Rpc\SandboxConfig;
use Revolution\Copilot\Types\Rpc\ServiceTierOptions;
use Revolution\Copilot\Types\Rpc\SessionLimitsConfig;
use Revolution\Copilot\Types\SessionHooks;
use Revolution\Copilot\Types\SystemMessageConfig;
use Revolution\Copilot\Types\ToolSearchConfig;
use Revolution\Copilot\Types\TrustedRoot;

describe('ResumeSessionConfig', function () {
    it('round-trips parkOnAutopilotBlock including false', function () {
        foreach ([true, false] as $value) {
            $typed = new ResumeSessionConfig(parkOnAutopilotBlock: $value);
            $fromArray = ResumeSessionConfig::fromArray(['parkOnAutopilotBlock' => $value]);

            expect($typed->toArray())->toHaveKey('parkOnAutopilotBlock', $value)
                ->and($fromArray->parkOnAutopilotBlock)->toBe($value)
                ->and($fromArray->toArray())->toHaveKey('parkOnAutopilotBlock', $value);
        }

        expect(ResumeSessionConfig::fromArray([])->parkOnAutopilotBlock)->toBeNull()
            ->and((new ResumeSessionConfig)->toArray())->not->toHaveKey('parkOnAutopilotBlock');
    });

    it('round-trips additional directory instruction discovery', function () {
        foreach ([true, false] as $value) {
            $typed = new ResumeSessionConfig(includeAdditionalDirectoryInstructions: $value);
            $fromArray = ResumeSessionConfig::fromArray(['includeAdditionalDirectoryInstructions' => $value]);

            expect($typed->toArray())->toHaveKey('includeAdditionalDirectoryInstructions', $value)
                ->and($fromArray->includeAdditionalDirectoryInstructions)->toBe($value)
                ->and($fromArray->toArray())->toHaveKey('includeAdditionalDirectoryInstructions', $value);
        }

        expect(ResumeSessionConfig::fromArray([])->includeAdditionalDirectoryInstructions)->toBeNull()
            ->and((new ResumeSessionConfig)->toArray())->not->toHaveKey('includeAdditionalDirectoryInstructions');
    });

    it('round-trips the image retention limit', function () {
        $typed = new ResumeSessionConfig(maxImagesRetained: 1);
        $fromArray = ResumeSessionConfig::fromArray(['maxImagesRetained' => 5]);

        expect($typed->toArray())->toHaveKey('maxImagesRetained', 1)
            ->and($fromArray->maxImagesRetained)->toBe(5)
            ->and($fromArray->toArray())->toHaveKey('maxImagesRetained', 5)
            ->and(ResumeSessionConfig::fromArray([])->maxImagesRetained)->toBeNull()
            ->and((new ResumeSessionConfig)->toArray())->not->toHaveKey('maxImagesRetained');
    });

    it('round-trips the repository trust requirement', function () {
        foreach ([true, false] as $value) {
            $typed = new ResumeSessionConfig(requireRepositoryTrust: $value);
            $fromArray = ResumeSessionConfig::fromArray(['requireRepositoryTrust' => $value]);

            expect($typed->toArray())->toHaveKey('requireRepositoryTrust', $value)
                ->and($fromArray->requireRepositoryTrust)->toBe($value)
                ->and($fromArray->toArray())->toHaveKey('requireRepositoryTrust', $value);
        }

        expect(ResumeSessionConfig::fromArray([])->requireRepositoryTrust)->toBeNull()
            ->and((new ResumeSessionConfig)->toArray())->not->toHaveKey('requireRepositoryTrust');
    });

    it('supports session-only working directory trust on resume', function () {
        $typed = new ResumeSessionConfig(trustWorkingDirectory: WorkingDirectoryTrust::Session);
        $fromString = ResumeSessionConfig::fromArray(['trustWorkingDirectory' => 'session']);
        $fromEnum = ResumeSessionConfig::fromArray(['trustWorkingDirectory' => WorkingDirectoryTrust::Session]);
        $stringConfig = new ResumeSessionConfig(trustWorkingDirectory: 'session');

        expect($typed->toArray())->toHaveKey('trustWorkingDirectory', 'session')
            ->and($fromString->trustWorkingDirectory)->toBe(WorkingDirectoryTrust::Session)
            ->and($fromString->toArray())->toHaveKey('trustWorkingDirectory', 'session')
            ->and($fromEnum->toArray())->toHaveKey('trustWorkingDirectory', 'session')
            ->and($stringConfig->toArray())->toHaveKey('trustWorkingDirectory', 'session')
            ->and(ResumeSessionConfig::fromArray([])->trustWorkingDirectory)->toBeNull()
            ->and((new ResumeSessionConfig)->toArray())->not->toHaveKey('trustWorkingDirectory');

        expect(fn () => new ResumeSessionConfig(trustWorkingDirectory: WorkingDirectoryTrust::User))
            ->toThrow(InvalidArgumentException::class, 'trustWorkingDirectory')
            ->and(fn () => ResumeSessionConfig::fromArray(['trustWorkingDirectory' => 'user']))
            ->toThrow(InvalidArgumentException::class, 'trustWorkingDirectory')
            ->and(fn () => ResumeSessionConfig::fromArray(['trustWorkingDirectory' => 'invalid']))
            ->toThrow(InvalidArgumentException::class, 'trustWorkingDirectory');
    });

    it('round-trips trusted roots and preserves an explicit empty list', function () {
        $roots = [new TrustedRoot('/workspace/shared', TrustedRootScope::Session)];
        $fromArray = ResumeSessionConfig::fromArray(['trustedRoots' => [['path' => '/workspace/shared', 'scope' => 'session']]]);
        $arrayConfig = new ResumeSessionConfig(trustedRoots: [['path' => '/workspace/shared', 'scope' => 'session']]);
        $empty = ResumeSessionConfig::fromArray(['trustedRoots' => []]);

        expect((new ResumeSessionConfig(trustedRoots: $roots))->toArray())
            ->toHaveKey('trustedRoots', [['path' => '/workspace/shared', 'scope' => 'session']])
            ->and($fromArray->trustedRoots[0])->toBeInstanceOf(TrustedRoot::class)
            ->and($fromArray->toArray())->toHaveKey('trustedRoots', [['path' => '/workspace/shared', 'scope' => 'session']])
            ->and($arrayConfig->toArray())->toHaveKey('trustedRoots', [['path' => '/workspace/shared', 'scope' => 'session']])
            ->and($empty->trustedRoots)->toBe([])
            ->and($empty->toArray())->toHaveKey('trustedRoots', [])
            ->and(ResumeSessionConfig::fromArray([])->trustedRoots)->toBeNull()
            ->and((new ResumeSessionConfig)->toArray())->not->toHaveKey('trustedRoots');
    });

    it('round-trips host hooks and lifecycle mode', function () {
        foreach (SessionLifecycleMode::cases() as $mode) {
            $typed = new ResumeSessionConfig(enableHostHooks: false, sessionLifecycleMode: $mode);
            $fromArray = ResumeSessionConfig::fromArray(['enableHostHooks' => false, 'sessionLifecycleMode' => $mode->value]);

            expect($typed->toArray())->toHaveKey('enableHostHooks', false)->toHaveKey('sessionLifecycleMode', $mode->value)
                ->and($fromArray->enableHostHooks)->toBeFalse()
                ->and($fromArray->sessionLifecycleMode)->toBe($mode)
                ->and($fromArray->toArray())->toHaveKey('enableHostHooks', false)->toHaveKey('sessionLifecycleMode', $mode->value);
        }

        expect((new ResumeSessionConfig)->toArray())->not->toHaveKey('enableHostHooks')->not->toHaveKey('sessionLifecycleMode')
            ->and((new ResumeSessionConfig(enableHostHooks: true, sessionLifecycleMode: 'per-turn'))->toArray())
            ->toHaveKey('enableHostHooks', true)->toHaveKey('sessionLifecycleMode', 'per-turn');
    });

    it('round-trips extension paths and source overrides', function () {
        $paths = ['/host/extensions/extension.cjs'];
        $sources = ['user' => false, 'project' => true, 'plugins' => false];
        $typed = new ResumeSessionConfig(
            extensionPaths: $paths,
            extensionSources: new ExtensionSources(user: false, project: true, plugins: false),
        );
        $fromArray = ResumeSessionConfig::fromArray([
            'extensionPaths' => [],
            'extensionSources' => $sources,
        ]);
        $arrayConfig = new ResumeSessionConfig(extensionPaths: [], extensionSources: $sources);

        expect($typed->toArray())->toHaveKey('extensionPaths', $paths)
            ->toHaveKey('extensionSources', $sources)
            ->and($fromArray->extensionPaths)->toBe([])
            ->and($fromArray->extensionSources)->toBeInstanceOf(ExtensionSources::class)
            ->and($fromArray->toArray())->toHaveKey('extensionPaths', [])
            ->toHaveKey('extensionSources', $sources)
            ->and($arrayConfig->toArray())->toHaveKey('extensionPaths', [])
            ->toHaveKey('extensionSources', $sources)
            ->and((new ResumeSessionConfig)->toArray())->not->toHaveKey('extensionPaths')->not->toHaveKey('extensionSources');
    });

    it('round-trips session disabled extensions and preserves an explicit empty list', function () {
        $ids = ['user:my-ext', 'project:another-ext'];
        $typed = new ResumeSessionConfig(disabledExtensions: $ids);
        $fromArray = ResumeSessionConfig::fromArray(['disabledExtensions' => $ids]);
        $empty = ResumeSessionConfig::fromArray(['disabledExtensions' => []]);

        expect($typed->toArray())->toHaveKey('disabledExtensions', $ids)
            ->and($fromArray->disabledExtensions)->toBe($ids)
            ->and($fromArray->toArray())->toHaveKey('disabledExtensions', $ids)
            ->and($empty->disabledExtensions)->toBe([])
            ->and($empty->toArray())->toHaveKey('disabledExtensions', [])
            ->and(ResumeSessionConfig::fromArray([])->disabledExtensions)->toBeNull()
            ->and((new ResumeSessionConfig)->toArray())->not->toHaveKey('disabledExtensions');
    });

    it('round-trips service tier and distinguishes a cleared default provider', function () {
        $options = ['tier' => 'flex', 'timeoutSeconds' => 0];
        $typed = new ResumeSessionConfig(serviceTier: new ServiceTierOptions(ServiceTier::FLEX, 0), defaultProvider: 'my-provider');
        $array = ResumeSessionConfig::fromArray(['serviceTier' => $options, 'defaultProvider' => 'my-provider']);

        expect($typed->toArray())->toHaveKey('serviceTier', $options)->toHaveKey('defaultProvider', 'my-provider')
            ->and($array->serviceTier)->toBeInstanceOf(ServiceTierOptions::class)
            ->and($array->toArray())->toHaveKey('serviceTier', $options)->toHaveKey('defaultProvider', 'my-provider')
            ->and((new ResumeSessionConfig(serviceTier: $options))->toArray())->toHaveKey('serviceTier', $options)
            ->and((new ResumeSessionConfig)->toArray())->not->toHaveKey('serviceTier')->not->toHaveKey('defaultProvider')
            ->and((new ResumeSessionConfig(clearDefaultProvider: true))->toArray())->toHaveKey('defaultProvider', null)
            ->and(ResumeSessionConfig::fromArray(['defaultProvider' => null])->toArray())->toHaveKey('defaultProvider', null)
            ->and(ResumeSessionConfig::fromArray([])->toArray())->not->toHaveKey('defaultProvider');
    });

    it('round trips transcript recovery configuration including false', function () {
        $config = ResumeSessionConfig::fromArray(['allowTranscriptRecovery' => false]);

        expect($config->allowTranscriptRecovery)->toBeFalse()
            ->and($config->toArray())->toHaveKey('allowTranscriptRecovery', false);
    });

    it('round-trips interactive user configuration while preserving explicit false', function () {
        $default = new ResumeSessionConfig;
        $enabled = ResumeSessionConfig::fromArray(['interactiveUser' => true]);
        $explicitFalse = ResumeSessionConfig::fromArray(['interactiveUser' => false]);

        expect($default->interactiveUser)->toBeNull()
            ->and($default->toArray())->not->toHaveKey('interactiveUser')
            ->and($enabled->interactiveUser)->toBeTrue()
            ->and($enabled->toArray())->toHaveKey('interactiveUser', true)
            ->and($explicitFalse->interactiveUser)->toBeFalse()
            ->and($explicitFalse->toArray())->toHaveKey('interactiveUser', false);
    });

    it('round-trips allowMultipleToolCalls while preserving explicit false', function () {
        $default = new ResumeSessionConfig;
        $enabled = ResumeSessionConfig::fromArray(['allowMultipleToolCalls' => true]);
        $explicitFalse = ResumeSessionConfig::fromArray(['allowMultipleToolCalls' => false]);

        expect($default->allowMultipleToolCalls)->toBeNull()
            ->and($default->toArray())->not->toHaveKey('allowMultipleToolCalls')
            ->and($enabled->allowMultipleToolCalls)->toBeTrue()
            ->and($enabled->toArray())->toHaveKey('allowMultipleToolCalls', true)
            ->and($explicitFalse->allowMultipleToolCalls)->toBeFalse()
            ->and($explicitFalse->toArray())->toHaveKey('allowMultipleToolCalls', false);
    });

    it('round-trips programmatic tool calling configuration', function () {
        $data = ['enabled' => true];
        $default = new ResumeSessionConfig;
        $typed = new ResumeSessionConfig(programmaticToolCalling: new ProgrammaticToolCallingConfig(enabled: true));
        $fromArray = ResumeSessionConfig::fromArray(['programmaticToolCalling' => $data]);
        $arrayConfig = new ResumeSessionConfig(programmaticToolCalling: $data);

        expect($default->programmaticToolCalling)->toBeNull()
            ->and($default->toArray())->not->toHaveKey('programmaticToolCalling')
            ->and($typed->toArray())->toHaveKey('programmaticToolCalling', $data)
            ->and($fromArray->programmaticToolCalling)->toBeInstanceOf(ProgrammaticToolCallingConfig::class)
            ->and($fromArray->toArray())->toHaveKey('programmaticToolCalling', $data)
            ->and($arrayConfig->toArray())->toHaveKey('programmaticToolCalling', $data);
    });

    it('round-trips autopilot configuration while preserving false and zero', function () {
        $options = ['continuationEnabled' => false, 'maxContinues' => 0];
        $config = ResumeSessionConfig::fromArray(['autopilot' => $options]);
        $typedConfig = new ResumeSessionConfig(autopilot: new AutopilotOptions(
            continuationEnabled: false,
            maxContinues: 0,
        ));

        expect($config->autopilot)->toBeInstanceOf(AutopilotOptions::class)
            ->and($config->toArray())->toHaveKey('autopilot', $options)
            ->and($typedConfig->toArray())->toHaveKey('autopilot', $options)
            ->and((new ResumeSessionConfig(autopilot: ['maxContinues' => null]))->toArray())
            ->not->toHaveKey('autopilot')
            ->and((new ResumeSessionConfig(autopilot: new AutopilotOptions))->toArray())
            ->not->toHaveKey('autopilot')
            ->and((new ResumeSessionConfig)->toArray())->not->toHaveKey('autopilot');
    });

    it('round-trips excluded managed settings', function () {
        $paths = ['permissions'];
        $default = new ResumeSessionConfig;
        $fromArray = ResumeSessionConfig::fromArray(['excludedManagedSettings' => $paths]);
        $typed = new ResumeSessionConfig(excludedManagedSettings: $paths);
        $empty = new ResumeSessionConfig(excludedManagedSettings: []);

        expect($default->excludedManagedSettings)->toBeNull()
            ->and($default->toArray())->not->toHaveKey('excludedManagedSettings')
            ->and($fromArray->excludedManagedSettings)->toBe($paths)
            ->and($fromArray->toArray())->toHaveKey('excludedManagedSettings', $paths)
            ->and($typed->toArray())->toHaveKey('excludedManagedSettings', $paths)
            ->and($empty->toArray())->toHaveKey('excludedManagedSettings', []);
    });

    it('round-trips included built-in agents and omits them when unset', function () {
        $agents = ['explainer'];
        $default = new ResumeSessionConfig;
        $fromArray = ResumeSessionConfig::fromArray(['includedBuiltinAgents' => $agents]);
        $typed = new ResumeSessionConfig(includedBuiltinAgents: $agents);
        $empty = new ResumeSessionConfig(includedBuiltinAgents: []);

        expect($default->toArray())->not->toHaveKey('includedBuiltinAgents')
            ->and($fromArray->includedBuiltinAgents)->toBe($agents)
            ->and($fromArray->toArray())->toHaveKey('includedBuiltinAgents', $agents)
            ->and($typed->toArray())->toHaveKey('includedBuiltinAgents', $agents)
            ->and($empty->toArray())->toHaveKey('includedBuiltinAgents', []);
    });

    it('ignores the removed GitHub cache store setting', function () {
        $config = ResumeSessionConfig::fromArray(['enableGitHubCacheStore' => true]);

        expect($config->toArray())->not->toHaveKey('enableGitHubCacheStore');
    });

    it('serializes ToolSet tool filters', function () {
        $availableTools = (new ToolSet)->addBuiltIn('ask_user');
        $excludedTools = (new ToolSet)->addCustom('unsafe_tool');

        $config = new ResumeSessionConfig(
            availableTools: $availableTools,
            excludedTools: $excludedTools,
        );

        expect($config->toArray()['availableTools'])->toBe(['builtin:ask_user'])
            ->and($config->toArray()['excludedTools'])->toBe(['custom:unsafe_tool']);
    });

    it('serializes the ask user variant', function () {
        $config = ResumeSessionConfig::fromArray(['askUserVariant' => AskUserVariant::LEGACY]);

        expect($config->askUserVariant)->toBe(AskUserVariant::LEGACY)
            ->and($config->toArray()['askUserVariant'])->toBe('legacy');
    });

    it('serializes the auth client id metadata url', function () {
        $config = ResumeSessionConfig::fromArray(['authClientIdMetadataUrl' => 'https://example.com/client-metadata.json']);

        expect($config->authClientIdMetadataUrl)->toBe('https://example.com/client-metadata.json')
            ->and($config->toArray()['authClientIdMetadataUrl'])->toBe('https://example.com/client-metadata.json');
    });

    it('serializes diagnostics configuration', function () {
        $diagnostics = ['sources' => ['mcp' => ['level' => 'trace']]];
        $config = ResumeSessionConfig::fromArray(['diagnostics' => $diagnostics]);

        expect($config->diagnostics)->toBe($diagnostics)
            ->and($config->toArray()['diagnostics'])->toBe($diagnostics);
    });

    it('serializes the additional session configuration options', function () {
        $config = ResumeSessionConfig::fromArray([
            'toolSearch' => ['enabled' => true, 'deferThreshold' => 15],
            'canvasProvider' => ['id' => 'resume-host'],
            'providers' => [['name' => 'openai', 'baseUrl' => 'https://api.example.com']],
            'models' => [['id' => 'custom-model', 'provider' => 'openai']],
            'memory' => ['enabled' => true, 'mode' => 'user-prompt'],
            'enableCitations' => false,
            'excludedBuiltinAgents' => ['explainer'],
            'sessionLimits' => ['maxAiCredits' => 25.0],
            'imageGeneration' => ['enabled' => true, 'watermark' => false],
            'programmaticToolCalling' => ['enabled' => true],
        ]);

        expect($config->toolSearch)->toBeInstanceOf(ToolSearchConfig::class)
            ->and($config->canvasProvider)->toBeInstanceOf(CanvasProviderIdentity::class)
            ->and($config->memory)->toBeInstanceOf(MemoryConfiguration::class)
            ->and($config->memory->mode)->toBe(MemoryMode::UserPrompt)
            ->and($config->sessionLimits)->toBeInstanceOf(SessionLimitsConfig::class)
            ->and($config->imageGeneration)->toBeInstanceOf(ImageGenerationConfig::class)
            ->and($config->toArray())->toMatchArray([
                'toolSearch' => ['enabled' => true, 'deferThreshold' => 15],
                'canvasProvider' => ['id' => 'resume-host'],
                'providers' => [['name' => 'openai', 'baseUrl' => 'https://api.example.com']],
                'models' => [['id' => 'custom-model', 'provider' => 'openai']],
                'memory' => ['enabled' => true, 'mode' => 'user-prompt'],
                'enableCitations' => false,
                'excludedBuiltinAgents' => ['explainer'],
                'sessionLimits' => ['maxAiCredits' => 25],
                'imageGeneration' => ['enabled' => true, 'watermark' => false],
                'programmaticToolCalling' => ['enabled' => true],
            ]);
    });

    it('serializes sandbox configuration when resuming', function () {
        $sandboxConfig = [
            'enabled' => true,
            'sandboxMcpServers' => false,
        ];
        $legacySandbox = [
            'enabled' => false,
        ];
        $config = ResumeSessionConfig::fromArray([
            'sandboxConfig' => $sandboxConfig,
            'sandbox' => $legacySandbox,
        ]);
        $legacyConfig = ResumeSessionConfig::fromArray([
            'sandbox' => ['enabled' => true, 'sandboxMcpServers' => false],
        ]);

        expect($config->sandboxConfig)->toBeInstanceOf(SandboxConfig::class)
            ->and($config->sandbox)->toBeInstanceOf(SandboxConfig::class)
            ->and($config->toArray()['sandboxConfig'])->toBe($sandboxConfig)
            ->and($config->toArray())->not->toHaveKey('sandbox')
            ->and($legacyConfig->sandbox)->toBeInstanceOf(SandboxConfig::class)
            ->and($legacyConfig->toArray()['sandboxConfig'])->toBe($sandboxConfig);
    });

    it('can be created from array with all fields', function () {
        $handler = fn () => true;
        $userInputHandler = fn () => ['answer' => 'test', 'wasFreeform' => false];
        $shellAuthenticationHandler = fn () => ['action' => 'cancel'];
        $exitPlanModeHandler = fn () => ['approved' => true];
        $autoModeSwitchHandler = fn () => ['approved' => true];
        $mcpAuthHandler = fn () => null;
        $preToolUseHook = fn () => null;

        $config = ResumeSessionConfig::fromArray([
            'clientName' => 'my-app',
            'model' => 'claude-opus-4.7',
            'reasoningEffort' => ReasoningEffort::XHIGH,
            'reasoningSummary' => 'none',
            'contextTier' => 'long_context',
            'configDir' => './src',
            'configDirectory' => './config',
            'tools' => [['name' => 'test_tool']],
            'systemMessage' => new SystemMessageConfig(mode: 'append', content: 'Instructions'),
            'availableTools' => [],
            'excludedTools' => [],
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
            'includeSubAgentStreamingEvents' => true,
            'mcpServers' => ['server1' => ['command' => 'npx']],
            'customAgents' => [['name' => 'agent1']],
            'defaultAgent' => ['excludedTools' => ['builtin:bash']],
            'skillDirectories' => ['/path/to/skills'],
            'agentDirectories' => ['/path/to/agents'],
            'hookDirectories' => ['/path/to/hooks'],
            'pluginDirectories' => ['/path/to/plugins'],
            'instructionDirectories' => ['/path/to/instructions'],
            'disabledSkills' => ['skill1'],
            'skipCustomInstructions' => true,
            'customAgentsLocalOnly' => true,
            'coauthorEnabled' => false,
            'manageScheduleEnabled' => true,
            'autoModeRecovery' => true,
            'infiniteSessions' => new InfiniteSessionConfig(enabled: true, backgroundCompactionThreshold: 0.80, bufferExhaustionThreshold: 0.95),
            'suppressResumeEvent' => true,
            'agent' => 'reviewer',
            'largeOutput' => ['enabled' => true, 'maxSizeBytes' => 1024],
            'extensionSdkPath' => '/path/to/copilot-sdk',
            'enableMcpApps' => true,
            'mcpOAuthTokenStorage' => 'in-memory',
            'skipEmbeddingRetrieval' => true,
            'embeddingCacheStorage' => 'in-memory',
            'organizationCustomInstructions' => 'Use Laravel conventions.',
            'enableOnDemandInstructionDiscovery' => true,
            'enableFileHooks' => true,
            'enableHostGitOperations' => true,
            'enableSessionStore' => true,
            'enableSkills' => true,
            'displayPrompt' => 'Displayed prompt',
        ]);

        expect($config->tools)->toBe([['name' => 'test_tool']])
            ->and($config->clientName)->toBe('my-app')
            ->and($config->model)->toBe('claude-opus-4.7')
            ->and($config->reasoningEffort)->toBe(ReasoningEffort::XHIGH)
            ->and($config->reasoningSummary)->toBe('none')
            ->and($config->contextTier)->toBe('long_context')
            ->and($config->configDirectory)->toBe('./config')
            ->and($config->systemMessage->content)->toBe('Instructions')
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
            ->and($config->suppressResumeEvent)->toBeTrue()
            ->and($config->streaming)->toBeTrue()
            ->and($config->includeSubAgentStreamingEvents)->toBeTrue()
            ->and($config->mcpServers)->toBe(['server1' => ['command' => 'npx']])
            ->and($config->customAgents)->toBe([['name' => 'agent1']])
            ->and($config->defaultAgent)->toBe(['excludedTools' => ['builtin:bash']])
            ->and($config->skillDirectories)->toBe(['/path/to/skills'])
            ->and($config->agentDirectories)->toBe(['/path/to/agents'])
            ->and($config->hookDirectories)->toBe(['/path/to/hooks'])
            ->and($config->pluginDirectories)->toBe(['/path/to/plugins'])
            ->and($config->instructionDirectories)->toBe(['/path/to/instructions'])
            ->and($config->disabledSkills)->toBe(['skill1'])
            ->and($config->skipCustomInstructions)->toBeTrue()
            ->and($config->customAgentsLocalOnly)->toBeTrue()
            ->and($config->coauthorEnabled)->toBeFalse()
            ->and($config->manageScheduleEnabled)->toBeTrue()
            ->and($config->largeOutput)->toBeInstanceOf(LargeToolOutputConfig::class)
            ->and($config->extensionSdkPath)->toBe('/path/to/copilot-sdk')
            ->and($config->enableMcpApps)->toBeTrue()
            ->and($config->mcpOAuthTokenStorage)->toBe('in-memory')
            ->and($config->skipEmbeddingRetrieval)->toBeTrue()
            ->and($config->embeddingCacheStorage)->toBe('in-memory')
            ->and($config->organizationCustomInstructions)->toBe('Use Laravel conventions.')
            ->and($config->enableOnDemandInstructionDiscovery)->toBeTrue()
            ->and($config->enableFileHooks)->toBeTrue()
            ->and($config->enableHostGitOperations)->toBeTrue()
            ->and($config->enableSessionStore)->toBeTrue()
            ->and($config->enableSkills)->toBeTrue()
            ->and($config->displayPrompt)->toBe('Displayed prompt')
            ->and($config->agent)->toBe('reviewer');
    });

    it('can be created from array with minimal fields', function () {
        $config = ResumeSessionConfig::fromArray([]);

        expect($config->tools)->toBeNull()
            ->and($config->provider)->toBeNull()
            ->and($config->onPermissionRequest)->toBeNull()
            ->and($config->onUserInputRequest)->toBeNull()
            ->and($config->hooks)->toBeNull()
            ->and($config->workingDirectory)->toBeNull()
            ->and($config->suppressResumeEvent)->toBeNull()
            ->and($config->streaming)->toBeNull()
            ->and($config->includeSubAgentStreamingEvents)->toBeNull()
            ->and($config->mcpServers)->toBeNull()
            ->and($config->customAgents)->toBeNull()
            ->and($config->defaultAgent)->toBeNull()
            ->and($config->skillDirectories)->toBeNull()
            ->and($config->agentDirectories)->toBeNull()
            ->and($config->hookDirectories)->toBeNull()
            ->and($config->pluginDirectories)->toBeNull()
            ->and($config->instructionDirectories)->toBeNull()
            ->and($config->disabledSkills)->toBeNull()
            ->and($config->skipCustomInstructions)->toBeNull()
            ->and($config->customAgentsLocalOnly)->toBeNull()
            ->and($config->coauthorEnabled)->toBeNull()
            ->and($config->manageScheduleEnabled)->toBeNull()
            ->and($config->agent)->toBeNull();
    });

    it('preserves ProviderConfig instance when passed directly', function () {
        $provider = new ProviderConfig(baseUrl: 'https://api.test.com');
        $config = ResumeSessionConfig::fromArray([
            'provider' => $provider,
        ]);

        expect($config->provider)->toBe($provider);
    });

    it('preserves SessionHooks instance when passed directly', function () {
        $hooks = new SessionHooks(onPreToolUse: fn () => null);
        $config = ResumeSessionConfig::fromArray([
            'hooks' => $hooks,
        ]);

        expect($config->hooks)->toBe($hooks);
    });

    it('can convert to array with all fields', function () {
        $handler = fn () => true;
        $userInputHandler = fn () => ['answer' => 'test', 'wasFreeform' => false];
        $shellAuthenticationHandler = fn () => ['action' => 'cancel'];
        $exitPlanModeHandler = fn () => ['approved' => true];
        $autoModeSwitchHandler = fn () => ['approved' => true];
        $mcpAuthHandler = fn () => null;
        $preToolUseHook = fn () => null;

        $config = new ResumeSessionConfig(
            clientName: 'my-app',
            model: 'claude-opus-4.7',
            reasoningEffort: ReasoningEffort::XHIGH,
            reasoningSummary: 'none',
            contextTier: 'long_context',
            configDir: './src',
            configDirectory: './config',
            tools: [['name' => 'tool1']],
            systemMessage: new SystemMessageConfig(mode: 'append', content: 'Instructions'),
            availableTools: [],
            excludedTools: [],
            provider: new ProviderConfig(baseUrl: 'https://api.test.com'),
            onPermissionRequest: $handler,
            onUserInputRequest: $userInputHandler,
            onShellAuthenticationRequest: $shellAuthenticationHandler,
            onExitPlanModeRequest: $exitPlanModeHandler,
            onAutoModeSwitchRequest: $autoModeSwitchHandler,
            onMcpAuthRequest: $mcpAuthHandler,
            hooks: new SessionHooks(onPreToolUse: $preToolUseHook),
            workingDirectory: '/home/user',
            streaming: true,
            includeSubAgentStreamingEvents: false,
            mcpServers: ['server1' => ['command' => 'test']],
            customAgents: [['name' => 'agent1']],
            defaultAgent: ['excludedTools' => ['builtin:bash']],
            skillDirectories: ['/skills'],
            agentDirectories: ['/agents'],
            hookDirectories: ['/hooks'],
            pluginDirectories: ['/plugins'],
            instructionDirectories: ['/instructions'],
            disabledSkills: ['skill1'],
            skipCustomInstructions: true,
            customAgentsLocalOnly: true,
            coauthorEnabled: false,
            manageScheduleEnabled: true,
            infiniteSessions: new InfiniteSessionConfig(enabled: true, backgroundCompactionThreshold: 0.80, bufferExhaustionThreshold: 0.95),
            suppressResumeEvent: false,
            agent: 'reviewer',
            largeOutput: new LargeToolOutputConfig(enabled: true, maxSizeBytes: 1024),
            extensionSdkPath: '/path/to/copilot-sdk',
            enableMcpApps: true,
            mcpOAuthTokenStorage: 'persistent',
            skipEmbeddingRetrieval: true,
            embeddingCacheStorage: 'in-memory',
            organizationCustomInstructions: 'Use Laravel conventions.',
            enableOnDemandInstructionDiscovery: true,
            enableFileHooks: true,
            enableHostGitOperations: true,
            enableSessionStore: true,
            enableSkills: true,
            displayPrompt: 'Displayed prompt',
            autoModeRecovery: true,
        );

        $array = $config->toArray();

        expect($array['tools'])->toBe([['name' => 'tool1']])
            ->and($array['clientName'])->toBe('my-app')
            ->and($array['reasoningSummary'])->toBe('none')
            ->and($array['contextTier'])->toBe('long_context')
            ->and($array['configDirectory'])->toBe('./config')
            ->and($array['provider'])->toBe(['baseUrl' => 'https://api.test.com'])
            ->and($array['onPermissionRequest'])->toBe($handler)
            ->and($array['onUserInputRequest'])->toBe($userInputHandler)
            ->and($array['onShellAuthenticationRequest'])->toBe($shellAuthenticationHandler)
            ->and($array['onExitPlanModeRequest'])->toBe($exitPlanModeHandler)
            ->and($array['onAutoModeSwitchRequest'])->toBe($autoModeSwitchHandler)
            ->and($array['autoModeRecovery'])->toBeTrue()
            ->and($array['hooks'])->toBe(['onPreToolUse' => $preToolUseHook])
            ->and($array['workingDirectory'])->toBe('/home/user')
            ->and($array['disableResume'])->toBeFalse()
            ->and($array['streaming'])->toBeTrue()
            ->and($array['includeSubAgentStreamingEvents'])->toBeFalse()
            ->and($array['mcpServers'])->toBe(['server1' => ['command' => 'test']])
            ->and($array['customAgents'])->toBe([['name' => 'agent1']])
            ->and($array['defaultAgent'])->toBe(['excludedTools' => ['builtin:bash']])
            ->and($array['skillDirectories'])->toBe(['/skills'])
            ->and($array['agentDirectories'])->toBe(['/agents'])
            ->and($array['hookDirectories'])->toBe(['/hooks'])
            ->and($array['pluginDirectories'])->toBe(['/plugins'])
            ->and($array['instructionDirectories'])->toBe(['/instructions'])
            ->and($array['disabledSkills'])->toBe(['skill1'])
            ->and($array['skipCustomInstructions'])->toBeTrue()
            ->and($array['customAgentsLocalOnly'])->toBeTrue()
            ->and($array['coauthorEnabled'])->toBeFalse()
            ->and($array['manageScheduleEnabled'])->toBeTrue()
            ->and($array['largeOutput'])->toBe(['enabled' => true, 'maxSizeBytes' => 1024])
            ->and($array['extensionSdkPath'])->toBe('/path/to/copilot-sdk')
            ->and($array['enableMcpApps'])->toBeTrue()
            ->and($array['mcpOAuthTokenStorage'])->toBe('persistent')
            ->and($array['skipEmbeddingRetrieval'])->toBeTrue()
            ->and($array['embeddingCacheStorage'])->toBe('in-memory')
            ->and($array['organizationCustomInstructions'])->toBe('Use Laravel conventions.')
            ->and($array['enableOnDemandInstructionDiscovery'])->toBeTrue()
            ->and($array['enableFileHooks'])->toBeTrue()
            ->and($array['enableHostGitOperations'])->toBeTrue()
            ->and($array['enableSessionStore'])->toBeTrue()
            ->and($array['enableSkills'])->toBeTrue()
            ->and($array['displayPrompt'])->toBe('Displayed prompt')
            ->and($array['agent'])->toBe('reviewer');

        expect($array)->not->toHaveKey('onMcpAuthRequest');
    });

    it('filters null values in toArray', function () {
        $config = new ResumeSessionConfig;

        expect($config->toArray())->toBe([]);
    });

    it('preserves explicitly empty discovery roots in toArray', function () {
        $config = ResumeSessionConfig::fromArray([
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

    it('handles provider as array in toArray', function () {
        $config = new ResumeSessionConfig(
            provider: ['baseUrl' => 'https://api.example.com', 'type' => 'openai'],
        );

        expect($config->toArray()['provider'])->toBe([
            'baseUrl' => 'https://api.example.com',
            'type' => 'openai',
        ]);
    });

    it('implements Arrayable interface', function () {
        $config = new ResumeSessionConfig;

        expect($config)->toBeInstanceOf(Arrayable::class);
    });

    it('accepts old names as aliases', function () {
        $exitPlanModeHandler = fn () => ['approved' => true];
        $autoModeSwitchHandler = fn () => ['approved' => true];
        $mcpAuthHandler = fn () => null;

        $config = ResumeSessionConfig::fromArray([
            'onExitPlanMode' => $exitPlanModeHandler,
            'onAutoModeSwitch' => $autoModeSwitchHandler,
            'on_mcp_auth_request' => $mcpAuthHandler,
        ]);

        expect($config->onExitPlanModeRequest)->toBe($exitPlanModeHandler)
            ->and($config->onAutoModeSwitchRequest)->toBe($autoModeSwitchHandler)
            ->and($config->onMcpAuthRequest)->toBe($mcpAuthHandler);
    });

    it('accepts reasoningEffort as enum', function () {
        $config = new ResumeSessionConfig(
            reasoningEffort: ReasoningEffort::HIGH,
        );

        expect($config->reasoningEffort)->toBe(ReasoningEffort::HIGH);
    });

    it('accepts reasoningEffort as string', function () {
        $config = new ResumeSessionConfig(
            reasoningEffort: 'medium',
        );

        expect($config->reasoningEffort)->toBe('medium');
    });

    it('converts reasoningEffort enum to string in toArray', function () {
        $config = new ResumeSessionConfig(
            reasoningEffort: ReasoningEffort::XHIGH,
        );

        $array = $config->toArray();

        expect($array['reasoningEffort'])->toBe('xhigh');
    });

    it('preserves reasoningEffort string in toArray', function () {
        $config = new ResumeSessionConfig(
            reasoningEffort: 'low',
        );

        $array = $config->toArray();

        expect($array['reasoningEffort'])->toBe('low');
    });

    it('can be created from array with reasoningEffort as string', function () {
        $config = ResumeSessionConfig::fromArray([
            'reasoningEffort' => 'high',
        ]);

        expect($config->reasoningEffort)->toBe('high');
    });

    it('preserves reasoningEffort enum when passed to fromArray', function () {
        $config = ResumeSessionConfig::fromArray([
            'reasoningEffort' => ReasoningEffort::MEDIUM,
        ]);

        expect($config->reasoningEffort)->toBe(ReasoningEffort::MEDIUM);
    });

    it('accepts agent parameter', function () {
        $config = new ResumeSessionConfig(agent: 'reviewer');

        expect($config->agent)->toBe('reviewer');
    });

    it('includes agent in toArray', function () {
        $config = new ResumeSessionConfig(agent: 'code-review');

        expect($config->toArray()['agent'])->toBe('code-review');
    });

    it('can be created from array with agent', function () {
        $config = ResumeSessionConfig::fromArray(['agent' => 'my-agent']);

        expect($config->agent)->toBe('my-agent');
    });

    it('excludes agent from toArray when null', function () {
        $config = new ResumeSessionConfig;

        expect($config->toArray())->not->toHaveKey('agent');
    });

    it('accepts commands parameter', function () {
        $handler = fn () => null;
        $commands = [
            ['name' => 'deploy', 'handler' => $handler, 'description' => 'Deploy the app'],
        ];

        $config = new ResumeSessionConfig(commands: $commands);

        expect($config->commands)->toBe($commands);
    });

    it('includes commands in toArray', function () {
        $handler = fn () => null;
        $config = new ResumeSessionConfig(commands: [
            ['name' => 'deploy', 'handler' => $handler],
        ]);

        expect($config->toArray()['commands'])->toHaveCount(1)
            ->and($config->toArray()['commands'][0]['name'])->toBe('deploy');
    });

    it('can be created from array with commands', function () {
        $handler = fn () => null;
        $config = ResumeSessionConfig::fromArray([
            'commands' => [
                ['name' => 'test', 'handler' => $handler],
            ],
        ]);

        expect($config->commands)->toHaveCount(1)
            ->and($config->commands[0]['name'])->toBe('test');
    });

    it('excludes commands from toArray when null', function () {
        $config = new ResumeSessionConfig;

        expect($config->toArray())->not->toHaveKey('commands');
    });

    it('accepts featureFlags parameter', function () {
        $config = new ResumeSessionConfig(featureFlags: ['enable-foo' => true]);

        expect($config->featureFlags)->toBe(['enable-foo' => true])
            ->and($config->toArray()['featureFlags'])->toBe(['enable-foo' => true]);
    });

    it('can be created from array with featureFlags', function () {
        $config = ResumeSessionConfig::fromArray(['featureFlags' => ['enable-bar' => false]]);

        expect($config->featureFlags)->toBe(['enable-bar' => false]);
    });

    it('excludes featureFlags from toArray when null', function () {
        $config = new ResumeSessionConfig;

        expect($config->toArray())->not->toHaveKey('featureFlags');
    });

    it('round-trips valid maxToolTurns and rejects out-of-range values', function () {
        foreach ([0, 10, 4294967295] as $value) {
            expect((new ResumeSessionConfig(maxToolTurns: $value))->toArray())->toHaveKey('maxToolTurns', $value)
                ->and(ResumeSessionConfig::fromArray(['maxToolTurns' => $value])->toArray())->toHaveKey('maxToolTurns', $value);
        }

        expect((new ResumeSessionConfig)->toArray())->not->toHaveKey('maxToolTurns');

        foreach ([-1, 4294967296] as $value) {
            expect(fn () => new ResumeSessionConfig(maxToolTurns: $value))->toThrow(InvalidArgumentException::class)
                ->and(fn () => ResumeSessionConfig::fromArray(['maxToolTurns' => $value]))->toThrow(InvalidArgumentException::class);
        }
    });

    it('round-trips permission mode and omits an unset mode', function () {
        foreach ([
            [PermissionMode::Manual, 'manual'],
            [PermissionMode::Assisted, 'assisted'],
            [PermissionMode::AllowAll, 'allow-all'],
        ] as [$mode, $value]) {
            $config = new ResumeSessionConfig(permissionMode: $mode);
            $fromArray = ResumeSessionConfig::fromArray(['permissionMode' => $value]);

            expect($config->toArray())->toHaveKey('permissionMode', $value)
                ->and($fromArray->permissionMode)->toBe($mode)
                ->and($fromArray->toArray())->toHaveKey('permissionMode', $value);
        }

        expect((new ResumeSessionConfig)->toArray())->not->toHaveKey('permissionMode')
            ->and(ResumeSessionConfig::fromArray(['permissionMode' => 'assisted'])->permissionMode)->toBe(PermissionMode::Assisted)
            ->and((new ResumeSessionConfig(permissionMode: 'assisted'))->toArray())->toHaveKey('permissionMode', 'assisted');
    });

    it('round-trips the Fusion feedback opt-in and preserves false', function () {
        expect(ResumeSessionConfig::fromArray(['fusionFeedback' => true])->toArray())
            ->toHaveKey('fusionFeedback', true)
            ->and((new ResumeSessionConfig(fusionFeedback: false))->toArray())
            ->toHaveKey('fusionFeedback', false)
            ->and((new ResumeSessionConfig)->toArray())
            ->not->toHaveKey('fusionFeedback');
    });
});

describe('expAssignments in ResumeSessionConfig', function () {
    it('accepts expAssignments', function () {
        $config = new ResumeSessionConfig(
            expAssignments: ['flag' => 'val'],
        );

        expect($config->expAssignments)->toBe(['flag' => 'val']);
    });

    it('roundtrips expAssignments', function () {
        $config = ResumeSessionConfig::fromArray([
            'expAssignments' => [
                'Features' => ['ff_abc'],
                'AssignmentContext' => 'resume',
            ],
        ]);

        expect($config->expAssignments)->toBeInstanceOf(CopilotExpAssignmentResponse::class);
        expect($config->toArray()['expAssignments'])->toBe([
            'Features' => ['ff_abc'],
            'Flights' => [],
            'Configs' => [],
            'AssignmentContext' => 'resume',
        ]);
    });

    it('omits expAssignments when null', function () {
        $config = new ResumeSessionConfig;
        expect($config->toArray())->not->toHaveKey('expAssignments');
    });
});
