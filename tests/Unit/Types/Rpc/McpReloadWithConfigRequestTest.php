<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\McpReloadConfig;
use Revolution\Copilot\Types\Rpc\McpReloadWithConfigRequest;

describe('McpReloadWithConfigRequest', function () {
    it('round trips an array configuration as a typed configuration', function () {
        $config = [
            'mcpServers' => ['docs' => ['type' => 'http', 'url' => 'https://mcp.example.com']],
            'disabledServers' => [],
            'forceRestart' => false,
        ];
        $request = McpReloadWithConfigRequest::fromArray(['config' => $config]);

        expect($request->config)->toBeInstanceOf(McpReloadConfig::class)
            ->and($request->toArray())->toBe(['config' => $config]);
    });

    it('retains a typed configuration passed to fromArray', function () {
        $config = new McpReloadConfig(mcpServers: [], enabledServers: ['docs']);
        $request = McpReloadWithConfigRequest::fromArray(['config' => $config]);

        expect($request->config)->toBe($config)
            ->and($request->toArray())->toBe(['config' => ['mcpServers' => [], 'enabledServers' => ['docs']]]);
    });

    it('uses an empty configuration when it is missing or null', function () {
        foreach ([[], ['config' => null]] as $input) {
            $request = McpReloadWithConfigRequest::fromArray($input);

            expect($request->config)->toBeInstanceOf(McpReloadConfig::class)
                ->and($request->toArray())->toBe(['config' => ['mcpServers' => []]]);
        }
    });

    it('preserves a configuration array passed directly to the constructor', function () {
        $config = ['mcpServers' => [], 'custom' => ['enabled' => false]];
        $request = new McpReloadWithConfigRequest(config: $config);

        expect($request->toArray())->toBe(['config' => $config]);
    });
});
