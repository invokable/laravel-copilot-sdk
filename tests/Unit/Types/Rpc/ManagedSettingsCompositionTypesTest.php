<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\ManagedPermissionsContext;
use Revolution\Copilot\Types\Rpc\ManagedSettingMeta;
use Revolution\Copilot\Types\Rpc\ManagedSettingsComposeLayer;
use Revolution\Copilot\Types\Rpc\ManagedSettingsComposeRequest;
use Revolution\Copilot\Types\Rpc\ManagedSettingsDiagnostic;
use Revolution\Copilot\Types\Rpc\ManagedSettingsLayer;
use Revolution\Copilot\Types\Rpc\ManagedSettingsMeta;
use Revolution\Copilot\Types\Rpc\ManagedSettingsResolveRequest;
use Revolution\Copilot\Types\Rpc\ManagedSettingsResolveResult;
use Revolution\Copilot\Types\Rpc\ManagedSettingsValues;

it('round trips typed managed-settings composition data', function () {
    $request = ManagedSettingsComposeRequest::fromArray([
        'layers' => [
            ['source' => 'device', 'settings' => ['model' => 'gpt-5']],
        ],
    ]);
    $values = ManagedSettingsValues::fromArray([
        'model' => 'gpt-5',
        'autoTier' => 'balance',
        'contextTier' => 'long_context',
        'effortLevel' => 'high',
    ]);
    $meta = ManagedSettingsMeta::fromArray([
        'model' => ['overridable' => false, 'source' => 'device'],
        'contextTier' => ['overridable' => true, 'source' => 'policy', 'requested' => 'long_context'],
        'effortLevel' => ['overridable' => false, 'source' => 'device'],
    ]);
    $layer = ManagedSettingsLayer::fromArray([
        'source' => 'device',
        'settings' => ['model' => ['value' => 'gpt-5', 'overridable' => false]],
    ]);
    $diagnostic = ManagedSettingsDiagnostic::fromArray([
        'path' => 'model',
        'severity' => 'warning',
        'message' => 'Unknown field ignored',
    ]);

    expect($request->layers[0])->toBeInstanceOf(ManagedSettingsComposeLayer::class)
        ->and($request->toArray()['layers'][0]['source'])->toBe('device')
        ->and($values->toArray()['autoTier'])->toBe('balance')
        ->and($values->toArray()['contextTier'])->toBe('long_context')
        ->and($values->toArray()['effortLevel'])->toBe('high')
        ->and($meta->model)->toBeInstanceOf(ManagedSettingMeta::class)
        ->and($meta->toArray()['model']['overridable'])->toBeFalse()
        ->and($meta->toArray()['contextTier']['requested'])->toBe('long_context')
        ->and($meta->effortLevel)->toBeInstanceOf(ManagedSettingMeta::class)
        ->and($layer->toArray()['settings']['model']['value'])->toBe('gpt-5')
        ->and($diagnostic->toArray()['severity'])->toBe('warning');
});

it('includes the working directory when resolving organization managed settings', function () {
    expect(ManagedSettingsResolveRequest::fromArray([
        'selectionId' => 'selection-1',
        'workingDirectory' => '/workspace/project',
    ])->toArray())->toBe([
        'selectionId' => 'selection-1',
        'workingDirectory' => '/workspace/project',
    ]);
});

it('rejects malformed managed-settings auto tiers', function () {
    expect(fn () => ManagedSettingsValues::fromArray(['autoTier' => 42]))
        ->toThrow(InvalidArgumentException::class);
});

it('rejects non-string context tiers and effort levels in managed settings', function () {
    expect(fn () => ManagedSettingsValues::fromArray(['contextTier' => 1]))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => ManagedSettingsValues::fromArray(['effortLevel' => false]))
        ->toThrow(InvalidArgumentException::class);
});

it('hydrates managed settings resolve results with typed nested data', function () {
    $result = ManagedSettingsResolveResult::fromArray([
        'resolved' => ['model' => 'gpt-5'],
        'account' => 'octocat',
        'values' => ['model' => 'gpt-5', 'autoTier' => 'balance'],
        'meta' => ['model' => ['overridable' => false, 'source' => 'device']],
        'layers' => [['source' => 'device', 'settings' => ['model' => 'gpt-5']]],
        'diagnostics' => [['path' => 'model', 'severity' => 'warning', 'message' => 'Ignored']],
        'permissionsContext' => ['failClosed' => true, 'permissions' => ['url' => []]],
    ]);

    expect($result->values)->toBeInstanceOf(ManagedSettingsValues::class)
        ->and($result->meta)->toBeInstanceOf(ManagedSettingsMeta::class)
        ->and($result->layers[0])->toBeInstanceOf(ManagedSettingsLayer::class)
        ->and($result->diagnostics[0])->toBeInstanceOf(ManagedSettingsDiagnostic::class)
        ->and($result->permissionsContext)->toBeInstanceOf(ManagedPermissionsContext::class)
        ->and($result->toArray())->toBe([
            'account' => 'octocat',
            'resolved' => ['model' => 'gpt-5'],
            'values' => ['model' => 'gpt-5', 'autoTier' => 'balance'],
            'meta' => ['model' => ['overridable' => false, 'source' => 'device']],
            'layers' => [['source' => 'device', 'settings' => ['model' => 'gpt-5']]],
            'diagnostics' => [['path' => 'model', 'severity' => 'warning', 'message' => 'Ignored']],
            'permissionsContext' => ['failClosed' => true, 'permissions' => ['url' => []]],
        ]);
});

it('keeps already typed managed settings resolve data without rewrapping it', function () {
    $values = new ManagedSettingsValues(model: 'gpt-5');
    $layer = new ManagedSettingsLayer(source: 'policy');
    $permissionsContext = new ManagedPermissionsContext(failClosed: false);

    $result = ManagedSettingsResolveResult::fromArray([
        'values' => $values,
        'layers' => [$layer],
        'permissionsContext' => $permissionsContext,
    ]);

    expect($result->values)->toBe($values)
        ->and($result->layers[0])->toBe($layer)
        ->and($result->permissionsContext)->toBe($permissionsContext)
        ->and($result->toArray())->toBe([
            'resolved' => [],
            'values' => ['model' => 'gpt-5'],
            'layers' => [['source' => 'policy']],
            'diagnostics' => [],
            'permissionsContext' => ['failClosed' => false],
        ]);
});

it('omits unset optional fields from managed settings resolve results', function () {
    expect(ManagedSettingsResolveResult::fromArray([])->toArray())->toBe([
        'resolved' => [],
        'layers' => [],
        'diagnostics' => [],
    ]);
});
