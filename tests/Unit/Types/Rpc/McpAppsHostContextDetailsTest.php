<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\MCPAppsDisplayMode;
use Revolution\Copilot\Enums\MCPAppsHostContextDetailsPlatform;
use Revolution\Copilot\Types\Rpc\McpAppsHostContextDetails;

describe('McpAppsHostContextDetails', function () {
    it('hydrates known fields and preserves additional properties', function () {
        $context = McpAppsHostContextDetails::fromArray([
            'theme' => 'dark',
            'locale' => 'en-US',
            'timeZone' => 'America/Los_Angeles',
            'displayMode' => 'fullscreen',
            'availableDisplayModes' => ['inline', 'pip'],
            'platform' => 'web',
            'userAgent' => 'Example Host',
            'customField' => ['enabled' => true],
        ]);

        expect($context->theme)->toBe('dark')
            ->and($context->locale)->toBe('en-US')
            ->and($context->timeZone)->toBe('America/Los_Angeles')
            ->and($context->displayMode)->toBe(MCPAppsDisplayMode::FULLSCREEN)
            ->and($context->availableDisplayModes)->toBe([MCPAppsDisplayMode::INLINE, MCPAppsDisplayMode::PIP])
            ->and($context->platform)->toBe(MCPAppsHostContextDetailsPlatform::WEB)
            ->and($context->userAgent)->toBe('Example Host')
            ->and($context->additionalProperties)->toBe(['customField' => ['enabled' => true]])
            ->and($context->toArray())->toBe([
                'theme' => 'dark',
                'locale' => 'en-US',
                'timeZone' => 'America/Los_Angeles',
                'displayMode' => 'fullscreen',
                'availableDisplayModes' => ['inline', 'pip'],
                'platform' => 'web',
                'userAgent' => 'Example Host',
                'customField' => ['enabled' => true],
            ]);
    });

    it('preserves unknown display mode and platform values', function () {
        $context = McpAppsHostContextDetails::fromArray([
            'displayMode' => 'future-mode',
            'availableDisplayModes' => ['inline', 'future-mode'],
            'platform' => 'future-platform',
        ]);

        expect($context->displayMode)->toBe('future-mode')
            ->and($context->availableDisplayModes)->toBe([MCPAppsDisplayMode::INLINE, 'future-mode'])
            ->and($context->platform)->toBe('future-platform')
            ->and($context->toArray())->toBe([
                'displayMode' => 'future-mode',
                'availableDisplayModes' => ['inline', 'future-mode'],
                'platform' => 'future-platform',
            ]);
    });

    it('defaults missing fields and omits nullable values from the array', function () {
        $context = McpAppsHostContextDetails::fromArray([]);

        expect($context->theme)->toBeNull()
            ->and($context->locale)->toBeNull()
            ->and($context->timeZone)->toBeNull()
            ->and($context->displayMode)->toBeNull()
            ->and($context->availableDisplayModes)->toBeNull()
            ->and($context->platform)->toBeNull()
            ->and($context->userAgent)->toBeNull()
            ->and($context->additionalProperties)->toBe([])
            ->and($context->toArray())->toBe([]);
    });
});
