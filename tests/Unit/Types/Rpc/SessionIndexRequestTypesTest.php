<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\IndexKind;
use Revolution\Copilot\Enums\IndexRequestOutcome;
use Revolution\Copilot\Types\Rpc\SessionIndexRequestRequest;
use Revolution\Copilot\Types\Rpc\SessionIndexRequestResult;

describe('Session index request types', function () {
    it('round trips the index kind and preserves unknown kinds', function (string $value, IndexKind|string $expected) {
        $data = ['index' => $value];
        $request = SessionIndexRequestRequest::fromArray($data);

        expect($request->index)->toBe($expected)
            ->and($request->toArray())->toBe($data)
            ->and((new SessionIndexRequestRequest($expected))->toArray())->toBe($data);
    })->with([
        ['remote', IndexKind::Remote],
        ['future', 'future'],
    ]);

    it('round trips every outcome with and without a repository', function (string $value, IndexRequestOutcome|string $expected, ?string $repository) {
        $data = ['outcome' => $value];
        if ($repository !== null) {
            $data['repository'] = $repository;
        }

        $result = SessionIndexRequestResult::fromArray($data);

        expect($result->outcome)->toBe($expected)
            ->and($result->repository)->toBe($repository)
            ->and($result->toArray())->toBe($data)
            ->and((new SessionIndexRequestResult($expected, $repository))->toArray())->toBe($data);
    })->with([
        ['queued', IndexRequestOutcome::Queued],
        ['alreadyIndexed', IndexRequestOutcome::AlreadyIndexed],
        ['notIndexable', IndexRequestOutcome::NotIndexable],
        ['refused', IndexRequestOutcome::Refused],
        ['unavailable', IndexRequestOutcome::Unavailable],
        ['noRepository', IndexRequestOutcome::NoRepository],
        ['future', 'future'],
    ])->with(['owner/name', null]);
});
