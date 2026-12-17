<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\DecisionErrorKind;
use Revolution\Copilot\Types\Rpc\DecisionErrorData;
use Revolution\Copilot\Types\Rpc\DecisionViolation;

describe('DecisionErrorData', function () {
    it('converts known error kinds and nested violations', function () {
        $data = DecisionErrorData::fromArray([
            'kind' => 'invalidRequest',
            'statusCode' => 400,
            'retryAfterMs' => 25,
            'violations' => [[
                'path' => 'questions[2].options',
                'rule' => 'minOptions',
                'actual' => 1,
                'limit' => 2,
            ]],
        ]);

        expect($data->kind)->toBe(DecisionErrorKind::InvalidRequest)
            ->and($data->violations[0])->toBeInstanceOf(DecisionViolation::class)
            ->and($data->toArray())->toBe([
                'kind' => 'invalidRequest',
                'statusCode' => 400,
                'retryAfterMs' => 25,
                'violations' => [[
                    'path' => 'questions[2].options',
                    'rule' => 'minOptions',
                    'actual' => 1,
                    'limit' => 2,
                ]],
            ]);
    });

    it('preserves unknown string kinds on round trip', function () {
        $data = DecisionErrorData::fromArray(['kind' => 'futureDecisionError']);

        expect($data->kind)->toBe('futureDecisionError')
            ->and($data->toArray())->toBe(['kind' => 'futureDecisionError']);
    });
});
