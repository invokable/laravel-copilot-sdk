<?php

declare(strict_types=1);

use Revolution\Copilot\Types\Rpc\RemoteEnableResult;
use Revolution\Copilot\Types\Rpc\RemoteGetFrontendUrlRequest;
use Revolution\Copilot\Types\Rpc\RemoteGetFrontendUrlResult;

describe('RemoteEnableResult', function () {
    it('can be created from array with all fields', function () {
        $result = RemoteEnableResult::fromArray([
            'remoteSteerable' => true,
            'url' => 'https://github.com/mission-control/session/123',
        ]);

        expect($result->remoteSteerable)->toBeTrue()
            ->and($result->url)->toBe('https://github.com/mission-control/session/123');
    });

    describe('RemoteGetFrontendUrlRequest', function () {
        it('round trips the optional attachment ID and ignores unknown fields', function () {
            $request = RemoteGetFrontendUrlRequest::fromArray(['attachId' => 0, 'unknown' => 'ignored']);

            expect($request->attachId)->toBe(0)
                ->and($request->toArray())->toBe(['attachId' => 0])
                ->and(RemoteGetFrontendUrlRequest::fromArray($request->toArray())->attachId)->toBe(0);
        });

        it('omits an absent attachment ID', function () {
            expect((new RemoteGetFrontendUrlRequest)->toArray())->toBe([])
                ->and(RemoteGetFrontendUrlRequest::fromArray([])->attachId)->toBeNull();
        });
    });

    describe('RemoteGetFrontendUrlResult', function () {
        it('round trips the frontend URL including null', function (?string $url) {
            $result = RemoteGetFrontendUrlResult::fromArray(['frontendUrl' => $url, 'unknown' => 'ignored']);

            expect($result->frontendUrl)->toBe($url)
                ->and($result->toArray())->toBe(['frontendUrl' => $url])
                ->and(RemoteGetFrontendUrlResult::fromArray($result->toArray())->frontendUrl)->toBe($url);
        })->with(['https://example.com/task/1', null]);
    });

    it('can be created from array with minimal fields', function () {
        $result = RemoteEnableResult::fromArray([
            'remoteSteerable' => false,
        ]);

        expect($result->remoteSteerable)->toBeFalse()
            ->and($result->url)->toBeNull();
    });

    it('handles empty array with defaults', function () {
        $result = RemoteEnableResult::fromArray([]);

        expect($result->remoteSteerable)->toBeFalse()
            ->and($result->url)->toBeNull();
    });

    it('converts to array with url', function () {
        $result = RemoteEnableResult::fromArray([
            'remoteSteerable' => true,
            'url' => 'https://example.com',
        ]);

        $array = $result->toArray();

        expect($array)->toHaveKey('remoteSteerable', true)
            ->and($array)->toHaveKey('url', 'https://example.com');
    });

    it('converts to array without null url', function () {
        $result = RemoteEnableResult::fromArray([
            'remoteSteerable' => false,
        ]);

        $array = $result->toArray();

        expect($array)->toHaveKey('remoteSteerable', false)
            ->and($array)->not->toHaveKey('url');
    });
});
