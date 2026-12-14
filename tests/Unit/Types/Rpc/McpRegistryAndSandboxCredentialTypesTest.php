<?php

declare(strict_types=1);

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Enums\McpRegistryPolicyFilterKind;
use Revolution\Copilot\Enums\McpRegistryPolicyLogLevel;
use Revolution\Copilot\Enums\OptionsUpdateToolFilterPrecedence;
use Revolution\Copilot\Types\Rpc\McpAllowedServer;
use Revolution\Copilot\Types\Rpc\McpFilteredServer;
use Revolution\Copilot\Types\Rpc\McpRegistryCancelRequest;
use Revolution\Copilot\Types\Rpc\McpRegistryCancelResult;
use Revolution\Copilot\Types\Rpc\McpRegistryFilterConfigRequest;
use Revolution\Copilot\Types\Rpc\McpRegistryFilterConfigResult;
use Revolution\Copilot\Types\Rpc\McpRegistryPolicy;
use Revolution\Copilot\Types\Rpc\McpRegistryPolicyLog;
use Revolution\Copilot\Types\Rpc\McpRegistryRequestIdResult;
use Revolution\Copilot\Types\Rpc\McpRegistryResolvePolicyRequest;
use Revolution\Copilot\Types\Rpc\McpRegistryResolvePolicyResult;
use Revolution\Copilot\Types\Rpc\McpRegistrySearchRequest;
use Revolution\Copilot\Types\Rpc\McpRegistrySearchResult;
use Revolution\Copilot\Types\Rpc\McpShouldExcludeGitHubToolsRequest;
use Revolution\Copilot\Types\Rpc\McpShouldExcludeGitHubToolsResult;
use Revolution\Copilot\Types\Rpc\SandboxCredentialSuggestion;
use Revolution\Copilot\Types\Rpc\SandboxCredentialSuggestionsResult;

describe('McpRegistryCancelRequest', function () {
    it('round trips the request ID', function () {
        $request = McpRegistryCancelRequest::fromArray(['requestId' => 12]);

        expect($request->requestId)->toBe(12)
            ->and($request->toArray())->toBe(['requestId' => 12]);
    });
});

describe('McpRegistryCancelResult', function () {
    it('round trips whether a running search was canceled', function () {
        $result = McpRegistryCancelResult::fromArray(['canceled' => true]);

        expect($result->canceled)->toBeTrue()
            ->and($result->toArray())->toBe(['canceled' => true]);
    });
});

describe('McpRegistryRequestIdResult', function () {
    it('round trips an allocated request ID', function () {
        $result = McpRegistryRequestIdResult::fromArray(['requestId' => 23]);

        expect($result->requestId)->toBe(23)
            ->and($result->toArray())->toBe(['requestId' => 23]);
    });
});

describe('McpRegistrySearchRequest', function () {
    it('preserves opaque auth data and optional search fields', function () {
        $authInfo = ['kind' => 'gh-cli', 'metadata' => ['source' => 'host']];
        $request = McpRegistrySearchRequest::fromArray([
            'requestId' => 31,
            'authInfo' => $authInfo,
            'query' => 'database',
            'repository' => 'owner/project',
            'limit' => 15,
        ]);

        expect($request->authInfo)->toBe($authInfo)
            ->and($request->toArray())->toBe([
                'requestId' => 31,
                'authInfo' => $authInfo,
                'query' => 'database',
                'repository' => 'owner/project',
                'limit' => 15,
            ]);
    });

    it('omits unset optional search fields', function () {
        $request = new McpRegistrySearchRequest(
            requestId: 32,
            authInfo: [],
            limit: 5,
        );

        expect($request->toArray())->toBe([
            'requestId' => 32,
            'authInfo' => [],
            'limit' => 5,
        ]);
    });

    it('implements Arrayable', function () {
        expect(new McpRegistrySearchRequest(requestId: 1, authInfo: [], limit: 1))
            ->toBeInstanceOf(Arrayable::class);
    });
});

describe('McpRegistrySearchResult', function () {
    it('preserves opaque registry server data', function () {
        $servers = [
            ['name' => 'docs', 'metadata' => ['stars' => 100]],
        ];
        $result = McpRegistrySearchResult::fromArray(['servers' => $servers]);

        expect($result->servers)->toBe($servers)
            ->and($result->toArray())->toBe(['servers' => $servers]);
    });

    describe('MCP registry policy types', function () {
        it('round trips every policy and log enum value', function () {
            foreach (McpRegistryPolicyFilterKind::cases() as $kind) {
                $data = ['filterKind' => $kind->value, 'outcome' => 'some_outcome', 'registryUrls' => ['https://registry.example.com', 'https://other.example.com']];
                $policy = McpRegistryPolicy::fromArray($data);
                expect($policy)->toBeInstanceOf(Arrayable::class)
                    ->and($policy->filterKind)->toBe($kind)
                    ->and($policy->toArray())->toBe($data);
            }

            foreach (McpRegistryPolicyLogLevel::cases() as $level) {
                $data = ['level' => $level->value, 'message' => 'message'];
                $log = McpRegistryPolicyLog::fromArray($data);
                expect($log->level)->toBe($level)->and($log->toArray())->toBe($data);
            }
        });

        it('preserves opaque authentication and omits only null request fields', function () {
            $data = [
                'authInfo' => ['identity' => (object) ['kind' => 'env'], 'metadata' => []],
                'sessionId' => '',
                'mcp3pEnabled' => false,
                'cwd' => '/workspace',
                'userAgent' => 'host',
            ];
            expect(McpRegistryResolvePolicyRequest::fromArray($data)->toArray())->toBe($data)
                ->and(McpRegistryResolvePolicyRequest::fromArray(['authInfo' => null, 'mcp3pEnabled' => null])->toArray())->toBe([])
                ->and((new McpRegistryResolvePolicyRequest)->toArray())->toBe([]);
        });

        it('round trips policy resolution with optional telemetry or without it', function () {
            $data = [
                'policy' => ['filterKind' => 'block_all', 'outcome' => 'policy_fetch_error', 'registryUrls' => []],
                'hasGitHubToken' => false,
                'registryCount' => 0,
                'orgCount' => 0,
                'durationMs' => 1.5,
                'errorType' => 'fetch_error',
                'statusCode' => 503,
                'errorMessage' => 'unavailable',
                'logs' => [['level' => 'warning', 'message' => 'failed']],
            ];
            $result = McpRegistryResolvePolicyResult::fromArray($data);
            expect($result->policy)->toBeInstanceOf(McpRegistryPolicy::class)
                ->and($result->logs[0])->toBeInstanceOf(McpRegistryPolicyLog::class)
                ->and($result->toArray())->toBe($data);

            unset($data['registryCount'], $data['orgCount'], $data['errorType'], $data['statusCode'], $data['errorMessage']);
            expect(McpRegistryResolvePolicyResult::fromArray($data)->toArray())->toBe($data);
        });

        it('preserves policies and opaque configurations across filtering', function () {
            $policy = ['filterKind' => 'registry', 'outcome' => 'registry', 'registryUrls' => ['https://registry.example.com']];
            $config = ['mcpServers' => ['local' => ['serverInstance' => true]], 'extra' => (object) []];
            $request = ['policy' => $policy, 'config' => $config];
            $result = [
                'config' => $config,
                'filteredServers' => [
                    ['name' => 'blocked', 'reason' => 'policy', 'redactedReason' => ''],
                    ['name' => 'other', 'reason' => 'policy'],
                ],
                'allowedServers' => [['name' => 'local', 'redactedNote' => ''], ['name' => 'another']],
                'logs' => [['level' => 'debug', 'message' => 'filtered']],
            ];
            $filtered = McpRegistryFilterConfigResult::fromArray($result);
            expect(McpRegistryFilterConfigRequest::fromArray($request)->toArray())->toBe($request)
                ->and($filtered->filteredServers[0])->toBeInstanceOf(McpFilteredServer::class)
                ->and($filtered->allowedServers[0])->toBeInstanceOf(McpAllowedServer::class)
                ->and($filtered->logs[0])->toBeInstanceOf(McpRegistryPolicyLog::class)
                ->and($filtered->toArray())->toBe($result)
                ->and(McpRegistryFilterConfigRequest::fromArray(['policy' => $policy, 'config' => null])->toArray()['config'])->toBeNull();
        });
    });
});

describe('McpShouldExcludeGitHubToolsRequest', function () {
    it('maps tool filters and precedence', function () {
        $request = McpShouldExcludeGitHubToolsRequest::fromArray([
            'availableTools' => ['builtin:bash'],
            'excludedTools' => ['builtin:write'],
            'toolFilterPrecedence' => 'excluded',
        ]);

        expect($request->toolFilterPrecedence)->toBe(OptionsUpdateToolFilterPrecedence::Excluded)
            ->and($request->toArray())->toBe([
                'availableTools' => ['builtin:bash'],
                'excludedTools' => ['builtin:write'],
                'toolFilterPrecedence' => 'excluded',
            ]);
    });

    it('omits unset tool filters', function () {
        expect((new McpShouldExcludeGitHubToolsRequest)->toArray())->toBe([]);
    });
});

describe('McpShouldExcludeGitHubToolsResult', function () {
    it('round trips the exclusion decision', function () {
        $result = McpShouldExcludeGitHubToolsResult::fromArray([
            'excludeGhReplaceableTools' => true,
        ]);

        expect($result->excludeGhReplaceableTools)->toBeTrue()
            ->and($result->toArray())->toBe(['excludeGhReplaceableTools' => true]);
    });
});

describe('SandboxCredentialSuggestion', function () {
    it('maps a candidate without exposing a secret value', function () {
        $suggestion = SandboxCredentialSuggestion::fromArray([
            'name' => 'API_TOKEN',
            'suggestedInjectHosts' => ['api.example.com'],
        ]);

        expect($suggestion->name)->toBe('API_TOKEN')
            ->and($suggestion->suggestedInjectHosts)->toBe(['api.example.com'])
            ->and($suggestion->toArray())->toBe([
                'name' => 'API_TOKEN',
                'suggestedInjectHosts' => ['api.example.com'],
            ]);
    });
});

describe('SandboxCredentialSuggestionsResult', function () {
    it('converts nested suggestions to typed objects and back', function () {
        $result = SandboxCredentialSuggestionsResult::fromArray([
            'suggestions' => [
                ['name' => 'API_TOKEN', 'suggestedInjectHosts' => ['api.example.com']],
                ['name' => 'CUSTOM_SECRET', 'suggestedInjectHosts' => []],
            ],
        ]);

        expect($result->suggestions)->toHaveCount(2)
            ->and($result->suggestions[0])->toBeInstanceOf(SandboxCredentialSuggestion::class)
            ->and($result->suggestions[0]->name)->toBe('API_TOKEN')
            ->and($result->suggestions[1]->suggestedInjectHosts)->toBe([])
            ->and($result->toArray())->toBe([
                'suggestions' => [
                    ['name' => 'API_TOKEN', 'suggestedInjectHosts' => ['api.example.com']],
                    ['name' => 'CUSTOM_SECRET', 'suggestedInjectHosts' => []],
                ],
            ]);
    });

    it('defaults missing suggestions to an empty list', function () {
        expect(SandboxCredentialSuggestionsResult::fromArray([])->suggestions)->toBe([]);
    });
});
