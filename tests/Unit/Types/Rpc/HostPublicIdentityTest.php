<?php

declare(strict_types=1);

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Types\Rpc\HostPublicIdentity;
use Revolution\Copilot\Types\Rpc\HostSealingKey;
use Revolution\Copilot\Types\Rpc\HostStartResult;

describe('host public identity', function () {
    it('round trips keys and a host start response', function () {
        $key = [
            'keyId' => 'key-1',
            'use' => 'auth-token',
            'algorithm' => 'example-algorithm',
            'publicKey' => 'cHVibGlj',
        ];
        $identity = [
            'computeId' => 'compute-1',
            'generation' => 'generation-1',
            'address' => 'ws://127.0.0.1:4312',
            'encryptionKeys' => [$key],
        ];
        $response = ['hostId' => 'host-1', 'publicIdentity' => $identity];

        $result = HostStartResult::fromArray($response);

        expect($result->publicIdentity)->toBeInstanceOf(HostPublicIdentity::class)
            ->and($result->publicIdentity)->toBeInstanceOf(Arrayable::class)
            ->and($result->publicIdentity->encryptionKeys[0])->toBeInstanceOf(HostSealingKey::class)
            ->and($result->publicIdentity->encryptionKeys[0])->toBeInstanceOf(Arrayable::class)
            ->and(HostSealingKey::fromArray($key)->toArray())->toBe($key)
            ->and(HostPublicIdentity::fromArray($identity)->toArray())->toBe($identity)
            ->and($result->toArray())->toBe($response)
            ->and(HostStartResult::fromArray(['hostId' => 'host-1', 'publicIdentity' => $result->publicIdentity])->toArray())->toBe($response);
    });

    it('preserves an empty key list and omits a missing identity', function () {
        $identity = [
            'computeId' => 'compute-1',
            'generation' => 'generation-1',
            'address' => 'ws://127.0.0.1:4312',
            'encryptionKeys' => [],
        ];
        $result = HostStartResult::fromArray(['hostId' => 'host-1', 'publicIdentity' => $identity]);
        $withoutIdentity = HostStartResult::fromArray(['hostId' => 'host-1']);

        expect($result->publicIdentity->encryptionKeys)->toBe([])
            ->and($result->toArray()['publicIdentity'])->toBe($identity)
            ->and($withoutIdentity->publicIdentity)->toBeNull()
            ->and($withoutIdentity->toArray())->toBe(['hostId' => 'host-1'])
            ->and((new HostStartResult('host-1', null, null, null, 123))->toArray())->toBe([
                'hostId' => 'host-1',
                'pid' => 123,
            ]);
    });
});
