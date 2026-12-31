<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\PermissionsModifyRulesScope;
use Revolution\Copilot\Types\Rpc\PermissionsModifyRulesParams;

describe('PermissionsModifyRulesParams', function () {
    it('round trips populated rule modifications', function () {
        $data = [
            'scope' => 'location',
            'add' => ['shell(git status)'],
            'remove' => ['shell(rm)'],
            'removeAll' => true,
        ];

        $params = PermissionsModifyRulesParams::fromArray($data);

        expect($params->scope)->toBe(PermissionsModifyRulesScope::LOCATION)
            ->and($params->add)->toBe($data['add'])
            ->and($params->remove)->toBe($data['remove'])
            ->and($params->removeAll)->toBeTrue()
            ->and($params->toArray())->toBe($data);
    });

    it('defaults to session scope and omits null fields', function () {
        $params = PermissionsModifyRulesParams::fromArray([
            'scope' => null,
            'add' => null,
            'remove' => null,
            'removeAll' => null,
        ]);

        expect($params->scope)->toBe(PermissionsModifyRulesScope::SESSION)
            ->and($params->toArray())->toBe(['scope' => 'session'])
            ->and(PermissionsModifyRulesParams::fromArray([])->toArray())->toBe(['scope' => 'session']);
    });

    it('retains empty rule lists and a false removeAll value', function () {
        $data = ['scope' => 'session', 'add' => [], 'remove' => [], 'removeAll' => false];

        expect(PermissionsModifyRulesParams::fromArray($data)->toArray())->toBe($data);
    });

    it('accepts enum scopes in arrays and string scopes in the constructor', function () {
        expect(PermissionsModifyRulesParams::fromArray(['scope' => PermissionsModifyRulesScope::LOCATION])->toArray())
            ->toBe(['scope' => 'location'])
            ->and((new PermissionsModifyRulesParams(scope: 'session'))->toArray())->toBe(['scope' => 'session']);
    });

    it('rejects unknown scope strings when decoding', function () {
        PermissionsModifyRulesParams::fromArray(['scope' => 'unknown']);
    })->throws(ValueError::class);
});
