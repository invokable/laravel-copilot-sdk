<?php

declare(strict_types=1);

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Types\EntraAuthConfig;

describe('EntraAuthConfig', function () {
    it('normalizes callable providers without serializing them', function () {
        $provider = fn () => ['kind' => 'unavailable'];
        $config = EntraAuthConfig::fromArray(['clientId' => 'app', 'tokenProvider' => $provider]);

        expect($config->tokenProvider)->toBe($provider)
            ->and($config->toArray())->toBe(['clientId' => 'app'])
            ->and(fn () => EntraAuthConfig::fromArray(['clientId' => 'app', 'tokenProvider' => 'not-callable']))
            ->toThrow(InvalidArgumentException::class, 'entra.tokenProvider must be callable.');
    });
    it('round-trips the host application client ID', function () {
        $data = ['clientId' => 'host-application-id'];
        $config = EntraAuthConfig::fromArray($data);

        expect($config)->toBeInstanceOf(Arrayable::class)
            ->and($config->clientId)->toBe('host-application-id')
            ->and($config->toArray())->toBe($data);
    });

    it('round-trips optional registration fields including blank strings', function (string $matsAppName, string $oneAuthApplicationId) {
        $data = [
            'clientId' => 'host-application-id',
            'matsAppName' => $matsAppName,
            'oneAuthApplicationId' => $oneAuthApplicationId,
        ];

        expect(EntraAuthConfig::fromArray($data)->toArray())->toBe($data)
            ->and((new EntraAuthConfig('host-application-id', $matsAppName, $oneAuthApplicationId))->toArray())->toBe($data);
    })->with([
        ['host-app', 'one-auth-id'],
        ['', " \t "],
    ]);

    it('omits null optional registration fields', function () {
        $config = EntraAuthConfig::fromArray([
            'clientId' => 'host-application-id',
            'matsAppName' => null,
            'oneAuthApplicationId' => null,
        ]);

        expect($config->matsAppName)->toBeNull()
            ->and($config->oneAuthApplicationId)->toBeNull()
            ->and($config->toArray())->toBe(['clientId' => 'host-application-id']);
    });

    it('rejects non-string optional registration fields', function (string $name, mixed $value) {
        expect(fn () => EntraAuthConfig::fromArray(['clientId' => 'host-application-id', $name => $value]))
            ->toThrow(InvalidArgumentException::class, "entra.$name must be a string.");
    })->with([
        ['matsAppName', 123],
        ['matsAppName', false],
        ['oneAuthApplicationId', []],
        ['oneAuthApplicationId', 123],
    ]);

    it('rejects missing, non-string, and blank client IDs', function () {
        expect(fn () => EntraAuthConfig::fromArray([]))
            ->toThrow(InvalidArgumentException::class, 'entra.clientId must be a non-empty string.')
            ->and(fn () => EntraAuthConfig::fromArray(['clientId' => 123]))
            ->toThrow(InvalidArgumentException::class, 'entra.clientId must be a non-empty string.')
            ->and(fn () => new EntraAuthConfig(''))
            ->toThrow(InvalidArgumentException::class, 'entra.clientId must be a non-empty string.')
            ->and(fn () => new EntraAuthConfig(" \t "))
            ->toThrow(InvalidArgumentException::class, 'entra.clientId must be a non-empty string.');
    });
});
