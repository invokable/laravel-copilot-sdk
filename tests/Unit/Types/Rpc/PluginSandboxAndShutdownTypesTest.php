<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\AdaptiveThinkingSupport;
use Revolution\Copilot\Enums\SandboxSessionChange;
use Revolution\Copilot\Types\ModelCapabilities;
use Revolution\Copilot\Types\Rpc\InstalledPluginInfo;
use Revolution\Copilot\Types\Rpc\ManagedMcpServerConfig;
use Revolution\Copilot\Types\Rpc\ModeSetResult;
use Revolution\Copilot\Types\Rpc\SandboxConfig;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicy;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicyFilesystem;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicyNetwork;
use Revolution\Copilot\Types\Rpc\ShutdownRequest;
use Revolution\Copilot\Types\Rpc\SlashCommandTextResult;

describe('plugin, sandbox, and shutdown types', function () {
    it('retains installed plugin source metadata', function () {
        $plugin = InstalledPluginInfo::fromArray([
            'name' => 'trusted-plugin',
            'marketplace' => '',
            'enabled' => true,
            'displayName' => 'Trusted Plugin',
            'id' => 'opaque-plugin-id',
            'rootPath' => '/home/user/.copilot/plugins/trusted-plugin',
            'source' => 'builtin',
            'directSourceId' => 'stable-id',
            'description' => 'A reviewed plugin.',
            'verifiedSource' => [
                'repository' => 'owner/repo',
                'revision' => '0123456789abcdef0123456789abcdef01234567',
            ],
            'iconUrl' => 'https://raw.githubusercontent.com/owner/repo/0123456789/icon.png',
        ]);

        expect($plugin->source)->toBe('builtin')
            ->and($plugin->displayName)->toBe('Trusted Plugin')
            ->and($plugin->id)->toBe('opaque-plugin-id')
            ->and($plugin->rootPath)->toBe('/home/user/.copilot/plugins/trusted-plugin')
            ->and($plugin->directSourceId)->toBe('stable-id')
            ->and($plugin->description)->toBe('A reviewed plugin.')
            ->and($plugin->verifiedSource->repository)->toBe('owner/repo')
            ->and($plugin->verifiedSource->revision)->toBe('0123456789abcdef0123456789abcdef01234567')
            ->and($plugin->iconUrl)->toBe('https://raw.githubusercontent.com/owner/repo/0123456789/icon.png')
            ->and($plugin->toArray()['source'])->toBe('builtin')
            ->and($plugin->toArray()['displayName'])->toBe('Trusted Plugin')
            ->and($plugin->toArray()['id'])->toBe('opaque-plugin-id')
            ->and($plugin->toArray()['rootPath'])->toBe('/home/user/.copilot/plugins/trusted-plugin')
            ->and($plugin->toArray()['verifiedSource'])->toBe([
                'repository' => 'owner/repo',
                'revision' => '0123456789abcdef0123456789abcdef01234567',
            ]);
    });

    it('omits installed plugin identity fields for older responses', function () {
        $plugin = InstalledPluginInfo::fromArray([
            'name' => 'legacy-plugin',
            'marketplace' => 'official',
            'enabled' => true,
        ]);

        expect($plugin->id)->toBeNull()
            ->and($plugin->displayName)->toBeNull()
            ->and($plugin->rootPath)->toBeNull()
            ->and($plugin->toArray())->not->toHaveKey('id')
            ->and($plugin->toArray())->not->toHaveKey('displayName')
            ->and($plugin->toArray())->not->toHaveKey('rootPath');
    });

    it('round trips managed MCP server and sandbox policy configuration', function () {
        $server = ManagedMcpServerConfig::fromArray([
            'displayName' => 'Documentation',
            'url' => 'https://example.test/mcp',
            'headersRefreshTtlMs' => 5000,
        ]);
        $sandbox = SandboxConfig::fromArray([
            'enabled' => true,
            'userPolicy' => [
                'filesystem' => ['readwritePaths' => ['/tmp/project']],
                'network' => [
                    'allowedHosts' => ['example.test'],
                    'blockedHosts' => ['evil.test'],
                    'extraCaCertificates' => ['/path/to/ca.pem'],
                ],
            ],
        ]);

        expect($server->toArray()['headersRefreshTtlMs'])->toBe(5000)
            ->and($sandbox->userPolicy)->toBeInstanceOf(SandboxConfigUserPolicy::class)
            ->and($sandbox->userPolicy->filesystem)->toBeInstanceOf(SandboxConfigUserPolicyFilesystem::class)
            ->and($sandbox->userPolicy->network)->toBeInstanceOf(SandboxConfigUserPolicyNetwork::class)
            ->and($sandbox->toArray()['userPolicy']['network']['blockedHosts'])->toBe(['evil.test'])
            ->and($sandbox->toArray()['userPolicy']['network']['extraCaCertificates'])->toBe(['/path/to/ca.pem']);
    });

    it('round trips extra sandbox CA certificates, including an empty list', function (array $certificates) {
        $network = SandboxConfigUserPolicyNetwork::fromArray(['extraCaCertificates' => $certificates]);

        expect($network->toArray())->toBe(['extraCaCertificates' => $certificates])
            ->and((new SandboxConfigUserPolicyNetwork(extraCaCertificates: $certificates))->toArray())
            ->toBe(['extraCaCertificates' => $certificates]);
    })->with([
        'certificate paths' => [['/path/to/ca.pem', '/path/to/other-ca.pem']],
        'empty list' => [[]],
    ]);

    it('omits extra sandbox CA certificates when not specified or null', function () {
        expect((new SandboxConfigUserPolicyNetwork)->toArray())->not->toHaveKey('extraCaCertificates')
            ->and(SandboxConfigUserPolicyNetwork::fromArray(['extraCaCertificates' => null])->toArray())
            ->not->toHaveKey('extraCaCertificates');
    });

    it('exposes adaptive thinking support for model metadata', function () {
        $capabilities = ModelCapabilities::fromArray([
            'supports' => ['adaptive_thinking' => 'adaptive_only'],
            'limits' => [],
        ]);

        expect($capabilities->adaptiveThinkingSupport())
            ->toBe(AdaptiveThinkingSupport::ADAPTIVE_ONLY);
    });

    it('round trips mode-set, shutdown, and sandbox slash-command results', function () {
        $mode = ModeSetResult::fromArray([
            'status' => 'applied',
            'modelChanged' => false,
            'modeApplied' => true,
            'armInteractiveContinuation' => true,
        ]);
        $shutdown = ShutdownRequest::fromArray(['detachSessionEndHooks' => true]);
        $command = SlashCommandTextResult::fromArray([
            'kind' => 'text',
            'text' => 'Sandbox disabled for this session',
            'sandboxSessionChange' => 'disabled',
        ]);

        expect($mode->toArray()['modeApplied'])->toBeTrue()
            ->and($mode->toArray()['armInteractiveContinuation'])->toBeTrue()
            ->and($shutdown->toArray()['detachSessionEndHooks'])->toBeTrue()
            ->and($command->sandboxSessionChange)->toBe(SandboxSessionChange::DISABLED)
            ->and($command->toArray()['sandboxSessionChange'])->toBe('disabled');
    });

    it('round trips the optional granted directory in slash-command text results', function (array $data, ?string $directory) {
        $result = SlashCommandTextResult::fromArray($data);

        expect($result->directoryGranted)->toBe($directory)
            ->and($result->toArray())->toBe($data);
    })->with([
        'with directory' => [['kind' => 'text', 'text' => 'Granted', 'markdown' => false, 'directoryGranted' => '/resolved/path'], '/resolved/path'],
        'without directory' => [['kind' => 'text', 'text' => 'Done'], null],
        'empty directory' => [['kind' => 'text', 'text' => 'Done', 'directoryGranted' => ''], ''],
    ]);
});
