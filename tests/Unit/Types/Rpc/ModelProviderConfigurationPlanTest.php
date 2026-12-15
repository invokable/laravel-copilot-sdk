<?php

declare(strict_types=1);

use Revolution\Copilot\Types\NamedProviderConfig;
use Revolution\Copilot\Types\ProviderModelConfig;
use Revolution\Copilot\Types\Rpc\ModelProviderConfigurationPlan;
use Revolution\Copilot\Types\Rpc\ModelProviderWarning;

describe('ModelProviderConfigurationPlan', function () {
    it('maps nested configurations and warnings and round trips all fields', function () {
        $data = [
            'provider' => ['name' => 'local', 'baseUrl' => 'http://localhost:1234', 'type' => 'openai'],
            'model' => ['id' => 'example', 'provider' => 'local', 'maxOutputTokens' => 1024],
            'providerDisposition' => 'create',
            'modelDisposition' => 'update',
            'selectionId' => 'local/example',
            'warnings' => [
                ['code' => 'first', 'message' => 'First warning'],
                ['code' => 'second', 'message' => 'Second warning'],
            ],
        ];

        $plan = ModelProviderConfigurationPlan::fromArray($data);

        expect($plan->provider)->toBeInstanceOf(NamedProviderConfig::class)
            ->and($plan->model)->toBeInstanceOf(ProviderModelConfig::class)
            ->and($plan->warnings[0])->toBeInstanceOf(ModelProviderWarning::class)
            ->and($plan->warnings[1]->code)->toBe('second')
            ->and($plan->toArray())->toBe($data);
    });

    it('defaults missing and null fields to empty values', function () {
        $expected = [
            'provider' => [],
            'model' => [],
            'providerDisposition' => '',
            'modelDisposition' => '',
            'selectionId' => '',
            'warnings' => [],
        ];

        expect(ModelProviderConfigurationPlan::fromArray([])->toArray())->toBe($expected)
            ->and(ModelProviderConfigurationPlan::fromArray(array_fill_keys(array_keys($expected), null))->toArray())->toBe($expected);
    });

    it('preserves array configurations supplied directly to the constructor', function () {
        $provider = ['name' => 'local'];
        $model = ['id' => 'example'];
        $plan = new ModelProviderConfigurationPlan($provider, $model, 'create', 'create', 'local/example');

        expect($plan->toArray())->toBe([
            'provider' => $provider,
            'model' => $model,
            'providerDisposition' => 'create',
            'modelDisposition' => 'create',
            'selectionId' => 'local/example',
            'warnings' => [],
        ]);
    });
});
