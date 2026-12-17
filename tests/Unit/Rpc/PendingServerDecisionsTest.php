<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\DecisionErrorKind;
use Revolution\Copilot\Exceptions\DecisionError;
use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingServerDecisions;
use Revolution\Copilot\Types\Rpc\DecisionContext;
use Revolution\Copilot\Types\Rpc\DecisionOption;
use Revolution\Copilot\Types\Rpc\DecisionQuestion;
use Revolution\Copilot\Types\Rpc\DecisionsAskRequest;
use Revolution\Copilot\Types\Rpc\DecisionsAskResult;

describe('PendingServerDecisions', function () {
    it('sends an array request and returns typed boolean answers', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('decisions.ask', [
                'context' => ['kind' => 'text', 'text' => 'The service is failing.'],
                'questions' => [[
                    'kind' => 'boolean',
                    'name' => 'isUrgent',
                    'instructions' => 'Is this urgent?',
                ]],
            ])
            ->andReturn([
                'model' => 'decision-model',
                'answers' => [[
                    'kind' => 'boolean',
                    'name' => 'isUrgent',
                    'probability' => 0.9,
                ]],
                'latencyMs' => 250,
            ]);

        $result = (new PendingServerDecisions($client))->ask([
            'context' => ['kind' => 'text', 'text' => 'The service is failing.'],
            'questions' => [[
                'kind' => 'boolean',
                'name' => 'isUrgent',
                'instructions' => 'Is this urgent?',
            ]],
        ]);

        expect($result)->toBeInstanceOf(DecisionsAskResult::class)
            ->and($result->answers[0]->kind)->toBe('boolean')
            ->and($result->answers[0]->probability)->toBe(0.9);
    });

    it('sends a typed request and returns typed choice answers', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('decisions.ask', [
                'model' => 'decision-model',
                'context' => ['kind' => 'json', 'value' => ['issue' => 42]],
                'questions' => [[
                    'kind' => 'choice',
                    'name' => 'owner',
                    'instructions' => 'Who should own this?',
                    'options' => [['value' => 'platform', 'description' => 'Platform team']],
                ]],
            ])
            ->andReturn([
                'model' => 'decision-model',
                'answers' => [[
                    'kind' => 'choice',
                    'name' => 'owner',
                    'value' => 'platform',
                    'tied' => false,
                    'confidence' => 1.0,
                    'probabilities' => [['value' => 'platform', 'probability' => 1.0]],
                ]],
                'latencyMs' => 325,
            ]);

        $request = new DecisionsAskRequest(
            context: new DecisionContext(kind: 'json', value: ['issue' => 42]),
            questions: [
                new DecisionQuestion(
                    kind: 'choice',
                    name: 'owner',
                    instructions: 'Who should own this?',
                    options: [new DecisionOption(value: 'platform', description: 'Platform team')],
                ),
            ],
            model: 'decision-model',
        );

        $result = (new PendingServerDecisions($client))->ask($request);

        expect($result->answers[0]->kind)->toBe('choice')
            ->and($result->answers[0]->value)->toBe('platform')
            ->and($result->answers[0]->tied)->toBeFalse();
    });

    it('converts decision JSON-RPC errors and preserves the original exception', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $original = new JsonRpcException(-32001, 'No usable model', [
            'kind' => 'noModel',
            'statusCode' => 503,
            'retryAfterMs' => 250,
            'violations' => [[
                'path' => 'questions',
                'rule' => 'maxQuestions',
                'actual' => 11,
                'limit' => 10,
            ]],
        ]);
        $client->shouldReceive('request')
            ->once()
            ->with('decisions.ask', Mockery::type('array'))
            ->andThrow($original);

        try {
            (new PendingServerDecisions($client))->ask([
                'context' => ['kind' => 'text', 'text' => 'Context'],
                'questions' => [],
            ]);
            test()->fail('Expected DecisionError to be thrown.');
        } catch (DecisionError $exception) {
            expect($exception->kind)->toBe(DecisionErrorKind::NoModel)
                ->and($exception->data->statusCode)->toBe(503)
                ->and($exception->data->violations[0]->rule)->toBe('maxQuestions')
                ->and($exception->code)->toBe(-32001)
                ->and($exception->getPrevious())->toBe($original);
        }
    });

    it('converts errors with unknown kinds and malformed optional data', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->andThrow(new JsonRpcException(-32002, 'Future decision error', [
                'kind' => 'futureDecisionError',
                'statusCode' => 'not-a-number',
                'retryAfterMs' => ['invalid'],
                'violations' => [
                    'invalid-entry',
                    ['path' => 42, 'rule' => 'invalid-path'],
                    ['path' => 'questions', 'rule' => 'futureRule', 'actual' => 'unknown'],
                ],
            ]));

        try {
            (new PendingServerDecisions($client))->ask([
                'context' => ['kind' => 'text', 'text' => 'Context'],
                'questions' => [],
            ]);
            test()->fail('Expected DecisionError to be thrown.');
        } catch (DecisionError $exception) {
            expect($exception->kind)->toBe('futureDecisionError')
                ->and($exception->data->toArray())->toBe([
                    'kind' => 'futureDecisionError',
                    'violations' => [[
                        'path' => 'questions',
                        'rule' => 'futureRule',
                    ]],
                ]);
        }
    });

    it('passes through JSON-RPC errors unless data has a string kind', function (mixed $data) {
        $client = Mockery::mock(JsonRpcClient::class);
        $original = new JsonRpcException(-32003, 'Unrelated JSON-RPC failure', $data);
        $client->shouldReceive('request')
            ->once()
            ->andThrow($original);

        try {
            (new PendingServerDecisions($client))->ask([
                'context' => ['kind' => 'text', 'text' => 'Context'],
                'questions' => [],
            ]);
            test()->fail('Expected JsonRpcException to be thrown.');
        } catch (JsonRpcException $exception) {
            expect($exception)->toBe($original);
        }
    })->with([
        'non-array data' => 'not-an-array',
        'missing kind' => [['statusCode' => 400]],
        'non-string kind' => [['kind' => 42]],
    ]);

    it('passes through non-JSON-RPC errors', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $original = new RuntimeException('Unexpected failure');
        $client->shouldReceive('request')
            ->once()
            ->andThrow($original);

        expect(fn () => (new PendingServerDecisions($client))->ask([
            'context' => ['kind' => 'text', 'text' => 'Context'],
            'questions' => [],
        ]))->toThrow(RuntimeException::class, 'Unexpected failure');
    });
});
