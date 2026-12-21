<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\TrustedRootScope;
use Revolution\Copilot\Types\TrustedRoot;

describe('TrustedRoot', function () {
    it('round-trips the session scope', function () {
        $data = ['path' => '/workspace/project', 'scope' => 'session'];
        $root = TrustedRoot::fromArray($data);

        expect($root->path)->toBe('/workspace/project')
            ->and($root->scope)->toBe(TrustedRootScope::Session)
            ->and($root->toArray())->toBe($data)
            ->and((new TrustedRoot('/workspace/project', TrustedRootScope::Session))->toArray())->toBe($data);
    });

    it('preserves unknown scope strings', function () {
        $data = ['path' => '/workspace/project', 'scope' => 'future-scope'];
        $root = TrustedRoot::fromArray($data);

        expect($root->scope)->toBe('future-scope')
            ->and($root->toArray())->toBe($data);
    });
});
