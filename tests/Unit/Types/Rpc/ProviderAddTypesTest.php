<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\ProviderAddRequest;
use Revolution\Copilot\Types\Rpc\ProviderAddResult;

describe('ProviderAddResult', function () {
    it('can be created from array', function () {
        $result = ProviderAddResult::fromArray(['models' => [['id' => 'gpt-5']]]);
        expect($result->models)->toBe([['id' => 'gpt-5']]);
    });

    it('defaults models to empty array', function () {
        $result = ProviderAddResult::fromArray([]);
        expect($result->models)->toBe([]);
    });

    it('roundtrips via array', function () {
        $result = new ProviderAddResult(models: []);
        expect($result->toArray())->toBe(['models' => []]);
    });
});

describe('ProviderAddRequest', function () {
    it('can be created with defaults', function () {
        $request = new ProviderAddRequest;
        expect($request->models)->toBeNull()
            ->and($request->providers)->toBeNull();
    });

    it('roundtrips without data', function () {
        $request = ProviderAddRequest::fromArray([]);
        expect($request->toArray())->toBe([]);
    });

    it('roundtrips from array', function () {
        $request = ProviderAddRequest::fromArray([
            'models' => [['id' => 'my-model', 'provider' => 'my-provider']],
            'providers' => [['name' => 'my-provider', 'baseUrl' => 'https://api.example.com']],
        ]);

        expect($request->models)->toHaveCount(1)
            ->and($request->providers)->toHaveCount(1);

        $array = $request->toArray();
        expect($array)->toHaveKey('models')
            ->and($array)->toHaveKey('providers');
    });
});
