<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\CatalogMcpServerInstallability;
use Revolution\Copilot\Enums\McpServerCardMediaType;
use Revolution\Copilot\Types\Rpc\CatalogCandidateSourceEmbedded;
use Revolution\Copilot\Types\Rpc\CatalogCandidateSourceUrl;
use Revolution\Copilot\Types\Rpc\CatalogMcpServerCandidate;

describe('CatalogMcpServerCandidate', function () {
    it('round-trips a URL candidate with optional fields', function () {
        $data = [
            'handle' => 'candidate-1',
            'handleExpiresAt' => '2026-10-17T01:00:00Z',
            'kind' => 'mcp-server',
            'mediaType' => 'application/mcp-server-card+json',
            'installability' => 'installable',
            'displayName' => 'Example Server',
            'source' => ['kind' => 'url', 'url' => 'https://example.com/card.json'],
            'provenance' => [
                'authority' => 'example.com',
                'observedAt' => '2026-10-17T00:00:00Z',
                'mediaType' => 'application/mcp-server-card+json',
            ],
            'description' => 'An example server',
            'publisher' => 'Example',
        ];

        $candidate = CatalogMcpServerCandidate::fromArray($data);

        expect($candidate->source)->toBeInstanceOf(CatalogCandidateSourceUrl::class)
            ->and($candidate->mediaType)->toBe(McpServerCardMediaType::McpServerCard)
            ->and($candidate->installability)->toBe(CatalogMcpServerInstallability::Installable)
            ->and($candidate->toArray())->toBe($data);
    });

    it('round-trips an embedded candidate without optional fields', function () {
        $data = [
            'handle' => 'candidate-2',
            'handleExpiresAt' => '2026-10-17T01:00:00Z',
            'kind' => 'mcp-server',
            'mediaType' => 'application/mcp-server+json',
            'installability' => 'not-installable-policy',
            'displayName' => 'Embedded Server',
            'source' => ['kind' => 'embedded'],
            'provenance' => [
                'authority' => 'example.com',
                'observedAt' => '2026-10-17T00:00:00Z',
                'mediaType' => 'application/mcp-server+json',
            ],
        ];

        $candidate = CatalogMcpServerCandidate::fromArray($data);

        expect($candidate->source)->toBeInstanceOf(CatalogCandidateSourceEmbedded::class)
            ->and($candidate->mediaType)->toBe(McpServerCardMediaType::LegacyMcpServerCard)
            ->and($candidate->installability)->toBe(CatalogMcpServerInstallability::NotInstallablePolicy)
            ->and($candidate->description)->toBeNull()
            ->and($candidate->publisher)->toBeNull()
            ->and($candidate->toArray())->toBe($data);
    });

    it('treats a missing source and null optional fields as absent', function () {
        $candidate = CatalogMcpServerCandidate::fromArray([
            'handle' => 'candidate-3',
            'handleExpiresAt' => '2026-10-17T01:00:00Z',
            'mediaType' => 'application/mcp-server-card+json',
            'installability' => 'installable',
            'displayName' => 'Server',
            'description' => null,
            'publisher' => null,
            'provenance' => [
                'authority' => 'example.com',
                'observedAt' => '2026-10-17T00:00:00Z',
                'mediaType' => 'application/mcp-server-card+json',
            ],
        ]);

        expect($candidate->source)->toBeInstanceOf(CatalogCandidateSourceEmbedded::class)
            ->and($candidate->toArray()['source'])->toBe(['kind' => 'embedded'])
            ->and($candidate->toArray())->not->toHaveKey('description')
            ->and($candidate->toArray())->not->toHaveKey('publisher');
    });
});
