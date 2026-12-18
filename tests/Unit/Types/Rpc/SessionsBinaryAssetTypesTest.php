<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\EventsBinaryReferences;
use Revolution\Copilot\Enums\SessionsBinaryAssetType;
use Revolution\Copilot\Types\Rpc\EventLogReadRequest;
use Revolution\Copilot\Types\Rpc\SessionsBinaryAsset;
use Revolution\Copilot\Types\Rpc\SessionsReadBinaryAssetRequest;
use Revolution\Copilot\Types\Rpc\SessionsReadBinaryAssetResult;
use Revolution\Copilot\Types\Rpc\SessionsReadPersistedEventsRequest;

describe('binary asset types', function () {
    it('round trips requests and optional results', function () {
        $request = new SessionsReadBinaryAssetRequest(sessionId: 'session-id', assetId: 'asset-id');
        $asset = new SessionsBinaryAsset(
            assetId: 'asset-id',
            type: SessionsBinaryAssetType::RESOURCE,
            mimeType: 'application/octet-stream',
            byteLength: 0,
            data: '',
            description: '',
            metadata: [],
        );
        $result = new SessionsReadBinaryAssetResult(asset: $asset);

        foreach ([$request, $asset, $result, new SessionsReadBinaryAssetResult] as $value) {
            expect($value::fromArray($value->toArray())->toArray())->toBe($value->toArray());
        }
        expect(SessionsReadBinaryAssetResult::fromArray([])->asset)->toBeNull();
    });

    it('preserves unknown asset types', function () {
        $data = [
            'assetId' => 'asset-id',
            'type' => 'future-type',
            'mimeType' => 'application/octet-stream',
            'byteLength' => 1,
            'data' => 'AA==',
        ];
        $asset = SessionsBinaryAsset::fromArray($data);

        expect($asset->type)->toBe('future-type')->and($asset->toArray())->toBe($data);
    });

    it('requires both request identifiers', function (array $data) {
        SessionsReadBinaryAssetRequest::fromArray($data);
    })->with([[[]], [['sessionId' => 'session-id']], [['assetId' => 'asset-id']]])
        ->throws(InvalidArgumentException::class);

    it('round trips binary reference options for both history readers', function (string $class, array $base) {
        foreach (['keep', 'resolve', 'future-option'] as $option) {
            $data = [...$base, 'binaryReferences' => $option];
            $request = $class::fromArray($data);

            expect($request->binaryReferences)->toBe(EventsBinaryReferences::tryFrom($option) ?? $option)
                ->and($request->toArray())->toBe($data);
        }
        expect($class::fromArray($base)->toArray())->toBe($base);
    })->with([
        [EventLogReadRequest::class, []],
        [SessionsReadPersistedEventsRequest::class, ['sessionId' => 'session-id']],
    ]);
});
