<?php

declare(strict_types=1);

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Enums\ElicitationAction;
use Revolution\Copilot\Enums\ExtensionSource;
use Revolution\Copilot\Enums\ExtensionStatus;
use Revolution\Copilot\Enums\LocalSkillDefinitionSource;
use Revolution\Copilot\Enums\McpServerStatus;
use Revolution\Copilot\Enums\ServerSource;
use Revolution\Copilot\Types\Rpc\AgentReloadResult;
use Revolution\Copilot\Types\Rpc\CommandsHandlePendingCommandRequest;
use Revolution\Copilot\Types\Rpc\CommandsHandlePendingCommandResult;
use Revolution\Copilot\Types\Rpc\DiscoveredExtension;
use Revolution\Copilot\Types\Rpc\DiscoveredExtensionPlugin;
use Revolution\Copilot\Types\Rpc\ExtensionInfo;
use Revolution\Copilot\Types\Rpc\ExtensionList;
use Revolution\Copilot\Types\Rpc\ExtensionsDisableRequest;
use Revolution\Copilot\Types\Rpc\ExtensionsEnableRequest;
use Revolution\Copilot\Types\Rpc\ExtensionsSetDisabledRequest;
use Revolution\Copilot\Types\Rpc\InstalledPlugin;
use Revolution\Copilot\Types\Rpc\InstalledPluginInfo;
use Revolution\Copilot\Types\Rpc\LocalSkillDefinition;
use Revolution\Copilot\Types\Rpc\McpDisableRequest;
use Revolution\Copilot\Types\Rpc\McpEnableRequest;
use Revolution\Copilot\Types\Rpc\McpServerInfo;
use Revolution\Copilot\Types\Rpc\McpServerList;
use Revolution\Copilot\Types\Rpc\PluginDirectoryMetadata;
use Revolution\Copilot\Types\Rpc\PluginInfo;
use Revolution\Copilot\Types\Rpc\PluginList;
use Revolution\Copilot\Types\Rpc\PluginsScanDirectoriesRequest;
use Revolution\Copilot\Types\Rpc\PluginsScanDirectoriesResult;
use Revolution\Copilot\Types\Rpc\SkillInfo;
use Revolution\Copilot\Types\Rpc\SkillList;
use Revolution\Copilot\Types\Rpc\SkillScanInputs;
use Revolution\Copilot\Types\Rpc\SkillScanSource;
use Revolution\Copilot\Types\Rpc\SkillsDisableRequest;
use Revolution\Copilot\Types\Rpc\SkillsEnableRequest;
use Revolution\Copilot\Types\Rpc\SkillsGetCacheGenerationResult;
use Revolution\Copilot\Types\Rpc\SkillsGetInvokedResult;
use Revolution\Copilot\Types\Rpc\SkillsInvalidateResult;
use Revolution\Copilot\Types\Rpc\SkillsInvokedSkill;
use Revolution\Copilot\Types\Rpc\SkillsLoadRequest;
use Revolution\Copilot\Types\Rpc\SkillsLoadResult;
use Revolution\Copilot\Types\Rpc\UIElicitationRequest;
use Revolution\Copilot\Types\Rpc\UIElicitationResponse;

describe('plugin directory scan types', function () {
    it('round trips requests in precedence order including an empty working directory', function () {
        $data = ['paths' => ['first', 'second'], 'workingDirectory' => ''];

        expect(PluginsScanDirectoriesRequest::fromArray($data)->toArray())->toBe($data);
    });

    describe('server skill load types', function () {
        it('round trips every request field including nested scan inputs and plugins', function () {
            $data = [
                'cwd' => '/workspace',
                'configDir' => '/config',
                'homeDirectory' => '/home',
                'environmentSkillDirectories' => '',
                'builtinDirectory' => '/builtin',
                'inputs' => [
                    'customDirectories' => ['/custom'],
                    'skillSources' => [[
                        'path' => '/plugin/skills', 'source' => 'plugin', 'pluginId' => 'id',
                        'pluginName' => 'plugin', 'pluginVersion' => '1', 'tier' => 'first',
                    ]],
                    'commandSources' => [['path' => '/commands', 'source' => 'future-source']],
                    'traversalDirectory' => '/workspace', 'projectRoot' => '/workspace',
                ],
                'additionalPlugins' => [[
                    'name' => 'plugin', 'marketplace' => 'market', 'installed_at' => 'today', 'enabled' => false,
                    'installed_source' => ['source' => 'local', 'path' => '/plugin'],
                ]],
                'enabledPlugins' => ['plugin' => false],
                'teamDefaultEnabledPlugins' => ['plugin' => true],
                'enableConfigDiscovery' => false,
                'enableSkills' => true,
                'ignoredSkillLocations' => [],
                'blockUserAndWorkspaceSkills' => false,
                'useCache' => false,
                'checkSources' => true,
                'checkOnly' => false,
            ];

            $request = SkillsLoadRequest::fromArray($data);

            expect($request->inputs->skillSources[0]->source)->toBe(LocalSkillDefinitionSource::Plugin)
                ->and($request->inputs->commandSources[0]->source)->toBe('future-source')
                ->and($request->additionalPlugins[0])->toBeInstanceOf(InstalledPlugin::class)
                ->and($request->toArray())->toEqual($data);
        });

        it('round trips all result fields and preserves unknown source values', function () {
            $definition = [
                'name' => 'review', 'description' => 'Review', 'source' => 'future-source',
                'filePath' => '/workspace/SKILL.md', 'baseDir' => '/workspace',
                'allowedTools' => ['read'], 'content' => 'content',
                'userInvocable' => true, 'disableModelInvocation' => false, 'isCommand' => false,
                'repositoryBoundary' => '/workspace', 'argumentHint' => 'path', 'pluginName' => 'plugin',
                'pluginVersion' => '1', 'invocationName' => 'review',
            ];
            $data = [
                'skills' => [$definition], 'warnings' => ['warning'], 'errors' => ['error'],
                'configurationWarnings' => ['configuration warning'], 'displayCwd' => '/workspace',
                'cacheGeneration' => 0, 'sourcesChanged' => false,
            ];
            $result = SkillsLoadResult::fromArray($data);

            expect($result->skills[0])->toBeInstanceOf(LocalSkillDefinition::class)
                ->and($result->skills[0]->source)->toBe('future-source')
                ->and($result->toArray())->toEqual($data);

            unset($data['configurationWarnings']);
            expect(SkillsLoadResult::fromArray($data)->toArray())->toEqual($data);

            $definition['source'] = 'project';
            expect(LocalSkillDefinition::fromArray($definition)->source)
                ->toBe(LocalSkillDefinitionSource::Project);
        });

        it('rejects missing required result fields', function (string $field) {
            $data = [
                'skills' => [], 'warnings' => [], 'errors' => [], 'displayCwd' => '/workspace',
                'cacheGeneration' => 0, 'sourcesChanged' => false,
            ];
            unset($data[$field]);
            SkillsLoadResult::fromArray($data);
        })->with(['skills', 'warnings', 'errors', 'displayCwd', 'cacheGeneration', 'sourcesChanged'])
            ->throws(InvalidArgumentException::class);

        it('rejects missing required nested fields and cache generations', function (string $class, array $data) {
            $class::fromArray($data);
        })->with([
            [SkillScanInputs::class, ['customDirectories' => [], 'skillSources' => []]],
            [SkillScanSource::class, ['path' => '/skills']],
            [LocalSkillDefinition::class, ['source' => 'project']],
            [SkillsInvalidateResult::class, []],
            [SkillsGetCacheGenerationResult::class, []],
        ])->throws(InvalidArgumentException::class);
    });

    it('round trips plugin records, directory metadata, and warnings', function () {
        $data = [
            'plugins' => [[
                'name' => 'example',
                'marketplace' => 'local',
                'installed_at' => '2026-01-01',
                'enabled' => false,
                'cache_path' => '/plugins/example',
                'source' => ['type' => 'future-source'],
            ]],
            'directories' => [[
                'pluginPath' => '/plugins/example',
                'canonicalDirectory' => '/real/example',
                'description' => 'Example',
            ], ['pluginPath' => '/plugins/other']],
            'warnings' => ['Unknown manifest field'],
        ];

        $result = PluginsScanDirectoriesResult::fromArray($data);

        expect($result->plugins[0]->source)->toBe(['type' => 'future-source'])
            ->and($result->directories[0])->toBeInstanceOf(PluginDirectoryMetadata::class)
            ->and($result->directories[1]->description)->toBeNull()
            ->and($result->toArray())->toBe($data);
    });

    it('preserves empty result arrays', function () {
        $data = ['plugins' => [], 'directories' => [], 'warnings' => []];

        expect(PluginsScanDirectoriesResult::fromArray($data)->toArray())->toBe($data);
    });

    it('rejects missing required fields', function (string $type, array $data) {
        $type::fromArray($data);
    })->with([
        [PluginsScanDirectoriesRequest::class, ['workingDirectory' => '/workspace']],
        [PluginsScanDirectoriesRequest::class, ['paths' => []]],
        [PluginDirectoryMetadata::class, []],
        [PluginsScanDirectoriesResult::class, ['directories' => [], 'warnings' => []]],
        [PluginsScanDirectoriesResult::class, ['plugins' => [], 'warnings' => []]],
        [PluginsScanDirectoriesResult::class, ['plugins' => [], 'directories' => []]],
        [PluginsScanDirectoriesResult::class, ['plugins' => [], 'directories' => [[]], 'warnings' => []]],
    ])->throws(InvalidArgumentException::class);
});

describe('SkillInfo', function () {
    it('can be created from array', function () {
        $info = SkillInfo::fromArray([
            'name' => 'code-review',
            'description' => 'Reviews code changes',
            'source' => 'project',
            'userInvocable' => true,
            'enabled' => true,
            'path' => '/workspace/.copilot/skills/code-review',
            'pluginId' => 'opaque-plugin-id',
        ]);

        expect($info->name)->toBe('code-review')
            ->and($info->description)->toBe('Reviews code changes')
            ->and($info->source)->toBe('project')
            ->and($info->userInvocable)->toBeTrue()
            ->and($info->enabled)->toBeTrue()
            ->and($info->path)->toBe('/workspace/.copilot/skills/code-review')
            ->and($info->pluginId)->toBe('opaque-plugin-id');
    });

    it('can be created from array without optional path', function () {
        $info = SkillInfo::fromArray([
            'name' => 'testing',
            'description' => 'Runs tests',
            'source' => 'personal',
            'userInvocable' => false,
            'enabled' => false,
        ]);

        expect($info->path)->toBeNull()
            ->and($info->pluginId)->toBeNull()
            ->and($info->toArray())->not->toHaveKey('pluginId');
    });

    it('can convert to array', function () {
        $info = new SkillInfo(
            name: 'code-review',
            description: 'Reviews code',
            source: 'project',
            userInvocable: true,
            enabled: true,
            pluginId: 'opaque-plugin-id',
        );

        expect($info->toArray())->toBe([
            'name' => 'code-review',
            'description' => 'Reviews code',
            'source' => 'project',
            'userInvocable' => true,
            'enabled' => true,
            'pluginId' => 'opaque-plugin-id',
        ]);
    });

    it('includes path in toArray when set', function () {
        $info = new SkillInfo(
            name: 'test',
            description: 'Testing',
            source: 'project',
            userInvocable: true,
            enabled: true,
            path: '/skills/test',
        );

        expect($info->toArray())->toHaveKey('path', '/skills/test');
    });

    it('implements Arrayable interface', function () {
        $info = new SkillInfo(name: 'a', description: 'b', source: 'c', userInvocable: true, enabled: true);
        expect($info)->toBeInstanceOf(Arrayable::class);
    });
});

describe('SkillsInvokedSkill', function () {
    it('reads and serializes optional invocation details', function () {
        $skill = SkillsInvokedSkill::fromArray([
            'name' => 'code-review',
            'path' => '/skills/code-review/SKILL.md',
            'content' => 'Review code',
            'allowedTools' => ['read_file'],
            'disableModelInvocation' => false,
            'invokedAtTurn' => 2,
        ]);

        expect($skill->disableModelInvocation)->toBeFalse()
            ->and($skill->toArray())->toBe([
                'name' => 'code-review',
                'path' => '/skills/code-review/SKILL.md',
                'content' => 'Review code',
                'allowedTools' => ['read_file'],
                'disableModelInvocation' => false,
                'invokedAtTurn' => 2,
            ]);
    });

    it('omits optional invocation details when absent', function () {
        $skill = SkillsInvokedSkill::fromArray([
            'name' => 'code-review',
            'path' => '/skills/code-review/SKILL.md',
            'content' => 'Review code',
            'invokedAtTurn' => 2,
        ]);

        expect($skill->allowedTools)->toBeNull()
            ->and($skill->disableModelInvocation)->toBeNull()
            ->and($skill->toArray())->not->toHaveKey('allowedTools')
            ->and($skill->toArray())->not->toHaveKey('disableModelInvocation');
    });
});

describe('SkillsGetInvokedResult', function () {
    it('converts invoked skills to typed objects and arrays', function () {
        $result = SkillsGetInvokedResult::fromArray([
            'skills' => [[
                'name' => 'code-review',
                'path' => '/skills/code-review/SKILL.md',
                'content' => 'Review code',
                'invokedAtTurn' => 2,
            ]],
        ]);

        expect($result->skills[0])->toBeInstanceOf(SkillsInvokedSkill::class)
            ->and($result->toArray()['skills'][0])->toBe([
                'name' => 'code-review',
                'path' => '/skills/code-review/SKILL.md',
                'content' => 'Review code',
                'invokedAtTurn' => 2,
            ]);
    });
});

describe('McpServerInfo', function () {
    it('can be created from array with known source', function () {
        $info = McpServerInfo::fromArray([
            'name' => 'github',
            'status' => 'connected',
            'source' => 'workspace',
            'error' => null,
        ]);

        expect($info->name)->toBe('github')
            ->and($info->status)->toBe(McpServerStatus::CONNECTED)
            ->and($info->source)->toBe(ServerSource::WORKSPACE);
    });

    it('can be created from array with unknown source as string fallback', function () {
        $info = McpServerInfo::fromArray([
            'name' => 'custom',
            'status' => 'connected',
            'source' => 'custom-source',
        ]);

        expect($info->source)->toBe('custom-source');
    });

    it('can be created from array with error', function () {
        $info = McpServerInfo::fromArray([
            'name' => 'broken-server',
            'status' => 'failed',
            'error' => 'Connection refused',
        ]);

        expect($info->status)->toBe(McpServerStatus::FAILED)
            ->and($info->error)->toBe('Connection refused');
    });

    it('can be created from array with minimal fields', function () {
        $info = McpServerInfo::fromArray([
            'name' => 'pending-server',
            'status' => 'pending',
        ]);

        expect($info->source)->toBeNull()
            ->and($info->error)->toBeNull();
    });

    it('can convert to array with enum source', function () {
        $info = new McpServerInfo(
            name: 'github',
            status: McpServerStatus::CONNECTED,
            source: ServerSource::WORKSPACE,
        );

        expect($info->toArray())->toBe([
            'name' => 'github',
            'status' => 'connected',
            'source' => 'workspace',
        ]);
    });

    it('can convert to array with string source', function () {
        $info = new McpServerInfo(
            name: 'github',
            status: McpServerStatus::CONNECTED,
            source: 'custom-source',
        );

        expect($info->toArray())->toBe([
            'name' => 'github',
            'status' => 'connected',
            'source' => 'custom-source',
        ]);
    });

    it('implements Arrayable interface', function () {
        $info = new McpServerInfo(name: 'a', status: McpServerStatus::PENDING);
        expect($info)->toBeInstanceOf(Arrayable::class);
    });

    it('can be created from array with displayName', function () {
        $info = McpServerInfo::fromArray([
            'name' => 'managed-server',
            'status' => 'connected',
            'displayName' => 'Managed Server',
            'url' => 'https://mcp.example.com',
        ]);

        expect($info->displayName)->toBe('Managed Server')
            ->and($info->url)->toBe('https://mcp.example.com');
    });

    it('can convert to array with displayName and URL', function () {
        $info = new McpServerInfo(
            name: 'managed-server',
            status: McpServerStatus::CONNECTED,
            displayName: 'Managed Server',
            url: 'https://mcp.example.com',
        );

        expect($info->toArray())->toBe([
            'name' => 'managed-server',
            'status' => 'connected',
            'displayName' => 'Managed Server',
            'url' => 'https://mcp.example.com',
        ]);
    });
});

describe('PluginInfo', function () {
    it('can be created from array', function () {
        $info = PluginInfo::fromArray([
            'name' => 'eslint',
            'marketplace' => 'npm',
            'enabled' => true,
            'version' => '8.0.0',
            'displayName' => 'ESLint',
        ]);

        expect($info->name)->toBe('eslint')
            ->and($info->marketplace)->toBe('npm')
            ->and($info->enabled)->toBeTrue()
            ->and($info->version)->toBe('8.0.0')
            ->and($info->displayName)->toBe('ESLint')
            ->and($info->toArray()['displayName'])->toBe('ESLint');
    });

    it('can be created from array without version', function () {
        $info = PluginInfo::fromArray([
            'name' => 'prettier',
            'marketplace' => 'npm',
            'enabled' => false,
        ]);

        expect($info->version)->toBeNull()
            ->and($info->displayName)->toBeNull()
            ->and($info->toArray())->not->toHaveKey('displayName');
    });

    it('can convert to array', function () {
        $info = new PluginInfo(name: 'eslint', marketplace: 'npm', enabled: true, version: '8.0.0', displayName: 'ESLint');

        expect($info->toArray())->toBe([
            'name' => 'eslint',
            'marketplace' => 'npm',
            'enabled' => true,
            'version' => '8.0.0',
            'displayName' => 'ESLint',
        ]);
    });

    it('filters null version in toArray', function () {
        $info = new PluginInfo(name: 'eslint', marketplace: 'npm', enabled: true);

        expect($info->toArray())->not->toHaveKey('version');
    });

    it('implements Arrayable interface', function () {
        $info = new PluginInfo(name: 'a', marketplace: 'b', enabled: true);
        expect($info)->toBeInstanceOf(Arrayable::class);
    });
});

describe('ExtensionInfo', function () {
    it('can be created from array', function () {
        $info = ExtensionInfo::fromArray([
            'id' => 'project:my-ext',
            'name' => 'my-ext',
            'source' => 'project',
            'status' => 'running',
            'pid' => 12345,
        ]);

        expect($info->id)->toBe('project:my-ext')
            ->and($info->name)->toBe('my-ext')
            ->and($info->source)->toBe(ExtensionSource::PROJECT)
            ->and($info->status)->toBe(ExtensionStatus::RUNNING)
            ->and($info->pid)->toBe(12345);
    });

    it('can be created from array with the dormant status', function () {
        $info = ExtensionInfo::fromArray([
            'id' => 'user:lazy-helper',
            'name' => 'lazy-helper',
            'source' => 'user',
            'status' => 'dormant',
        ]);

        expect($info->status)->toBe(ExtensionStatus::DORMANT)
            ->and($info->toArray()['status'])->toBe('dormant');
    });

    it('can be created from array without pid', function () {
        $info = ExtensionInfo::fromArray([
            'id' => 'user:auth-helper',
            'name' => 'auth-helper',
            'source' => 'user',
            'status' => 'disabled',
        ]);

        expect($info->source)->toBe(ExtensionSource::USER)
            ->and($info->status)->toBe(ExtensionStatus::DISABLED)
            ->and($info->pid)->toBeNull();
    });

    it('can convert to array', function () {
        $info = new ExtensionInfo(
            id: 'project:my-ext',
            name: 'my-ext',
            source: ExtensionSource::PROJECT,
            status: ExtensionStatus::RUNNING,
            pid: 42,
        );

        expect($info->toArray())->toBe([
            'id' => 'project:my-ext',
            'name' => 'my-ext',
            'source' => 'project',
            'status' => 'running',
            'pid' => 42,
        ]);
    });

    it('filters null pid in toArray', function () {
        $info = new ExtensionInfo(
            id: 'project:test',
            name: 'test',
            source: ExtensionSource::PROJECT,
            status: ExtensionStatus::STARTING,
        );

        expect($info->toArray())->not->toHaveKey('pid');
    });

    it('implements Arrayable interface', function () {
        $info = new ExtensionInfo(id: 'a', name: 'b', source: ExtensionSource::USER, status: ExtensionStatus::FAILED);
        expect($info)->toBeInstanceOf(Arrayable::class);
    });
});

describe('SkillList', function () {
    it('can be created from array', function () {
        $result = SkillList::fromArray([
            'skills' => [
                [
                    'name' => 'code-review',
                    'description' => 'Reviews code',
                    'source' => 'project',
                    'userInvocable' => true,
                    'enabled' => true,
                ],
            ],
        ]);

        expect($result->skills)->toHaveCount(1)
            ->and($result->skills[0])->toBeInstanceOf(SkillInfo::class)
            ->and($result->skills[0]->name)->toBe('code-review');
    });

    it('handles empty skills list', function () {
        $result = SkillList::fromArray([]);
        expect($result->skills)->toBe([]);
    });

    it('can convert to array', function () {
        $result = new SkillList(skills: [
            new SkillInfo(name: 'test', description: 'Testing', source: 'project', userInvocable: true, enabled: true),
        ]);

        $array = $result->toArray();
        expect($array['skills'])->toHaveCount(1)
            ->and($array['skills'][0]['name'])->toBe('test');
    });
});

describe('SkillsEnableRequest', function () {
    it('can be created and converted', function () {
        $params = new SkillsEnableRequest(name: 'code-review');
        expect($params->toArray())->toBe(['name' => 'code-review']);
    });

    it('can be created from array', function () {
        $params = SkillsEnableRequest::fromArray(['name' => 'testing']);
        expect($params->name)->toBe('testing');
    });
});

describe('SkillsDisableRequest', function () {
    it('can be created and converted', function () {
        $params = new SkillsDisableRequest(name: 'code-review');
        expect($params->toArray())->toBe(['name' => 'code-review']);
    });

    it('can be created from array', function () {
        $params = SkillsDisableRequest::fromArray(['name' => 'testing']);
        expect($params->name)->toBe('testing');
    });
});

describe('McpServerList', function () {
    it('can be created from array', function () {
        $result = McpServerList::fromArray([
            'servers' => [
                [
                    'name' => 'github',
                    'status' => 'connected',
                    'source' => 'workspace',
                ],
            ],
        ]);

        expect($result->servers)->toHaveCount(1)
            ->and($result->servers[0])->toBeInstanceOf(McpServerInfo::class)
            ->and($result->servers[0]->name)->toBe('github');
    });

    it('handles empty servers list', function () {
        $result = McpServerList::fromArray([]);
        expect($result->servers)->toBe([]);
    });

    it('can convert to array', function () {
        $result = new McpServerList(servers: [
            new McpServerInfo(name: 'github', status: McpServerStatus::CONNECTED),
        ]);

        $array = $result->toArray();
        expect($array['servers'])->toHaveCount(1)
            ->and($array['servers'][0]['name'])->toBe('github');
    });
});

describe('McpEnableRequest', function () {
    it('can be created and converted', function () {
        $params = new McpEnableRequest(serverName: 'github');
        expect($params->toArray())->toBe(['serverName' => 'github']);
    });

    it('can be created from array', function () {
        $params = McpEnableRequest::fromArray(['serverName' => 'slack']);
        expect($params->serverName)->toBe('slack');
    });
});

describe('McpDisableRequest', function () {
    it('can be created and converted', function () {
        $params = new McpDisableRequest(serverName: 'github');
        expect($params->toArray())->toBe(['serverName' => 'github']);
    });

    it('can be created from array', function () {
        $params = McpDisableRequest::fromArray(['serverName' => 'slack']);
        expect($params->serverName)->toBe('slack');
    });
});

describe('PluginList', function () {
    it('can be created from array', function () {
        $result = PluginList::fromArray([
            'plugins' => [
                [
                    'name' => 'eslint',
                    'marketplace' => 'npm',
                    'enabled' => true,
                    'version' => '8.0.0',
                    'displayName' => 'ESLint',
                    'id' => 'opaque-plugin-id',
                    'rootPath' => '/plugins/eslint',
                ],
            ],
        ]);

        $roundTrip = PluginList::fromArray($result->toArray());

        expect($result->plugins)->toHaveCount(1)
            ->and($result->plugins[0])->toBeInstanceOf(InstalledPluginInfo::class)
            ->and($result->plugins[0]->name)->toBe('eslint')
            ->and($result->plugins[0]->displayName)->toBe('ESLint')
            ->and($roundTrip->plugins[0]->displayName)->toBe('ESLint')
            ->and($result->plugins[0]->id)->toBe('opaque-plugin-id')
            ->and($result->plugins[0]->rootPath)->toBe('/plugins/eslint')
            ->and($result->toArray()['plugins'][0])->toMatchArray([
                'displayName' => 'ESLint',
                'id' => 'opaque-plugin-id',
                'rootPath' => '/plugins/eslint',
            ]);
    });

    it('handles empty plugins list', function () {
        $result = PluginList::fromArray([]);
        expect($result->plugins)->toBe([]);
    });

    it('can convert to array', function () {
        $result = new PluginList(plugins: [
            new PluginInfo(name: 'eslint', marketplace: 'npm', enabled: true),
        ]);

        $array = $result->toArray();
        expect($array['plugins'])->toHaveCount(1)
            ->and($array['plugins'][0]['name'])->toBe('eslint');
    });
});

describe('DiscoveredExtensionPlugin', function () {
    it('round trips its identity through a discovered extension', function () {
        $extension = DiscoveredExtension::fromArray([
            'id' => 'extension-1',
            'name' => 'my-extension',
            'path' => '/extensions/my-extension',
            'source' => 'plugin',
            'enabled' => true,
            'plugin' => [
                'name' => 'my-plugin',
                'id' => 'opaque-plugin-id',
            ],
        ]);

        expect($extension->plugin)->toBeInstanceOf(DiscoveredExtensionPlugin::class)
            ->and($extension->plugin->id)->toBe('opaque-plugin-id')
            ->and($extension->toArray())->toBe([
                'id' => 'extension-1',
                'name' => 'my-extension',
                'path' => '/extensions/my-extension',
                'source' => 'plugin',
                'enabled' => true,
                'plugin' => [
                    'name' => 'my-plugin',
                    'id' => 'opaque-plugin-id',
                ],
            ]);
    });

    it('omits the owning plugin id when absent', function () {
        expect(DiscoveredExtensionPlugin::fromArray(['name' => 'my-plugin'])->toArray())
            ->toBe(['name' => 'my-plugin']);
    });
});

describe('ExtensionList', function () {
    it('can be created from array', function () {
        $result = ExtensionList::fromArray([
            'extensions' => [
                [
                    'id' => 'project:my-ext',
                    'name' => 'my-ext',
                    'source' => 'project',
                    'status' => 'running',
                ],
            ],
        ]);

        expect($result->extensions)->toHaveCount(1)
            ->and($result->extensions[0])->toBeInstanceOf(ExtensionInfo::class)
            ->and($result->extensions[0]->id)->toBe('project:my-ext');
    });

    it('handles empty extensions list', function () {
        $result = ExtensionList::fromArray([]);
        expect($result->extensions)->toBe([]);
    });

    it('can convert to array', function () {
        $result = new ExtensionList(extensions: [
            new ExtensionInfo(id: 'project:test', name: 'test', source: ExtensionSource::PROJECT, status: ExtensionStatus::RUNNING),
        ]);

        $array = $result->toArray();
        expect($array['extensions'])->toHaveCount(1)
            ->and($array['extensions'][0]['id'])->toBe('project:test');
    });
});

describe('ExtensionsEnableRequest', function () {
    it('can be created and converted', function () {
        $params = new ExtensionsEnableRequest(id: 'project:my-ext');
        expect($params->toArray())->toBe(['id' => 'project:my-ext']);
    });

    it('can be created from array', function () {
        $params = ExtensionsEnableRequest::fromArray(['id' => 'user:auth-helper']);
        expect($params->id)->toBe('user:auth-helper');
    });
});

describe('ExtensionsDisableRequest', function () {
    it('can be created and converted', function () {
        $params = new ExtensionsDisableRequest(id: 'project:my-ext');
        expect($params->toArray())->toBe(['id' => 'project:my-ext']);
    });

    it('can be created from array', function () {
        $params = ExtensionsDisableRequest::fromArray(['id' => 'user:auth-helper']);
        expect($params->id)->toBe('user:auth-helper');
    });
});

describe('ExtensionsSetDisabledRequest', function () {
    it('can be created and converted', function () {
        $params = new ExtensionsSetDisabledRequest(ids: ['user:my-ext', 'project:another-ext']);
        expect($params->toArray())->toBe(['ids' => ['user:my-ext', 'project:another-ext']]);
    });

    it('can be created from array', function () {
        $params = ExtensionsSetDisabledRequest::fromArray(['ids' => ['user:auth-helper']]);
        expect($params->ids)->toBe(['user:auth-helper']);
    });

    it('preserves an empty list', function () {
        expect(ExtensionsSetDisabledRequest::fromArray(['ids' => []])->toArray())
            ->toBe(['ids' => []]);
    });
});

describe('CommandsHandlePendingCommandRequest', function () {
    it('can be created with requestId only', function () {
        $params = new CommandsHandlePendingCommandRequest(requestId: 'req-123');
        expect($params->requestId)->toBe('req-123')
            ->and($params->error)->toBeNull();
    });

    it('can be created with error', function () {
        $params = new CommandsHandlePendingCommandRequest(requestId: 'req-123', error: 'Command failed');
        expect($params->toArray())->toBe(['requestId' => 'req-123', 'error' => 'Command failed']);
    });

    it('filters null error in toArray', function () {
        $params = new CommandsHandlePendingCommandRequest(requestId: 'req-123');
        expect($params->toArray())->toBe(['requestId' => 'req-123']);
    });

    it('can be created from array', function () {
        $params = CommandsHandlePendingCommandRequest::fromArray([
            'requestId' => 'req-456',
            'error' => 'Something went wrong',
        ]);
        expect($params->requestId)->toBe('req-456')
            ->and($params->error)->toBe('Something went wrong');
    });

    it('can be created from array without error', function () {
        $params = CommandsHandlePendingCommandRequest::fromArray(['requestId' => 'req-789']);
        expect($params->requestId)->toBe('req-789')
            ->and($params->error)->toBeNull();
    });
});

describe('CommandsHandlePendingCommandResult', function () {
    it('can be created from array', function () {
        $result = CommandsHandlePendingCommandResult::fromArray(['success' => true]);
        expect($result->success)->toBeTrue();
    });

    it('can convert to array', function () {
        $result = new CommandsHandlePendingCommandResult(success: false);
        expect($result->toArray())->toBe(['success' => false]);
    });
});

describe('UIElicitationRequest', function () {
    it('can be created and converted', function () {
        $params = new UIElicitationRequest(
            message: 'Enter your name',
            requestedSchema: ['type' => 'object', 'properties' => ['name' => ['type' => 'string']]],
        );

        expect($params->toArray())->toBe([
            'message' => 'Enter your name',
            'requestedSchema' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string']]],
        ]);
    });

    it('can be created from array', function () {
        $params = UIElicitationRequest::fromArray([
            'message' => 'Confirm action',
            'requestedSchema' => ['type' => 'boolean'],
        ]);

        expect($params->message)->toBe('Confirm action')
            ->and($params->requestedSchema)->toBe(['type' => 'boolean']);
    });
});

describe('UIElicitationResponse', function () {
    it('can be created with accept action and content', function () {
        $result = UIElicitationResponse::fromArray([
            'action' => 'accept',
            'content' => ['name' => 'John'],
        ]);

        expect($result->action)->toBe(ElicitationAction::ACCEPT)
            ->and($result->content)->toBe(['name' => 'John']);
    });

    it('can be created with decline action', function () {
        $result = UIElicitationResponse::fromArray(['action' => 'decline']);

        expect($result->action)->toBe(ElicitationAction::DECLINE)
            ->and($result->content)->toBeNull();
    });

    it('can be created with cancel action', function () {
        $result = UIElicitationResponse::fromArray(['action' => 'cancel']);

        expect($result->action)->toBe(ElicitationAction::CANCEL)
            ->and($result->content)->toBeNull();
    });

    it('can convert to array with content', function () {
        $result = new UIElicitationResponse(
            action: ElicitationAction::ACCEPT,
            content: ['key' => 'value'],
        );

        expect($result->toArray())->toBe([
            'action' => 'accept',
            'content' => ['key' => 'value'],
        ]);
    });

    it('filters null content in toArray', function () {
        $result = new UIElicitationResponse(action: ElicitationAction::DECLINE);

        expect($result->toArray())->toBe(['action' => 'decline']);
    });
});

describe('AgentReloadResult', function () {
    it('can be created from array', function () {
        $result = AgentReloadResult::fromArray([
            'agents' => [
                [
                    'name' => 'custom-agent',
                    'displayName' => 'Custom Agent',
                    'description' => 'A reloaded agent',
                ],
            ],
        ]);

        expect($result->agents)->toHaveCount(1)
            ->and($result->agents[0]->name)->toBe('custom-agent');
    });

    it('handles empty agents list', function () {
        $result = AgentReloadResult::fromArray([]);
        expect($result->agents)->toBe([]);
    });

    it('can convert to array', function () {
        $result = AgentReloadResult::fromArray([
            'agents' => [
                [
                    'name' => 'agent1',
                    'displayName' => 'Agent 1',
                    'description' => 'First agent',
                ],
            ],
        ]);

        $array = $result->toArray();
        expect($array['agents'])->toHaveCount(1)
            ->and($array['agents'][0]['name'])->toBe('agent1');
    });
});
