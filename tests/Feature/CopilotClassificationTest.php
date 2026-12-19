<?php

declare(strict_types=1);

use Laravel\Ai\Classification;
use Laravel\Ai\Classification\Boolean;
use Laravel\Ai\Classification\Choice;
use Laravel\Ai\Classification\Score;
use Laravel\Ai\Contracts\Gateway\ClassificationGateway;
use Laravel\Ai\Responses\Data\BooleanAnswer;
use Laravel\Ai\Responses\Data\ChoiceAnswer;
use Laravel\Ai\Responses\Data\ScoreAnswer;
use Revolution\Copilot\Ai\CopilotClassificationGateway;
use Revolution\Copilot\Ai\CopilotProvider;
use Revolution\Copilot\Ai\CopilotScoreAnswer;
use Revolution\Copilot\Contracts\CopilotClient;
use Revolution\Copilot\Exceptions\DecisionError;
use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\ServerRpc;

describe('Copilot classification', function () {
    it('classifies through Laravel and maps decision requests and responses', function () {
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')->once()->with('decisions.ask', [
            'selectionId' => 'account',
            'gitHubToken' => 'example-token',
            'model' => 'gpt-6-luna-decisions',
            'context' => ['kind' => 'json', 'value' => ['status' => 500]],
            'questions' => [
                [
                    'kind' => 'boolean',
                    'name' => 'urgent',
                    'instructions' => '{"question":"緊急?"}',
                    'whenTrue' => '{"meaning":"today"}',
                    'whenFalse' => 'later',
                ],
                [
                    'kind' => 'choice',
                    'name' => 'owner',
                    'instructions' => 'Choose owner',
                    'options' => [
                        ['value' => 'platform'],
                        ['value' => 'product', 'description' => '{"team":"product"}'],
                    ],
                ],
                [
                    'kind' => 'score',
                    'name' => 'severity',
                    'instructions' => 'Assess severity',
                    'levels' => [
                        ['label' => 'low'],
                        ['label' => 'high', 'description' => 'Critical'],
                    ],
                ],
            ],
            'timeoutMs' => 12000,
            'purpose' => 'triage',
        ])->andReturn([
            'model' => 'actual-model',
            'answers' => [
                ['kind' => 'boolean', 'name' => 'urgent', 'probability' => 0.9],
                [
                    'kind' => 'choice', 'name' => 'owner', 'value' => 'platform',
                    'tied' => false, 'confidence' => 0.7,
                    'probabilities' => [
                        ['value' => 'platform', 'probability' => 0.7],
                        ['value' => 'product', 'probability' => 0.3],
                    ],
                ],
                [
                    'kind' => 'score', 'name' => 'severity', 'score' => 0.8, 'level' => 'high',
                    'tied' => false, 'confidence' => 0.8,
                    'probabilities' => [
                        ['label' => 'low', 'probability' => 0.2],
                        ['label' => 'high', 'probability' => 0.8],
                    ],
                ],
                ['kind' => 'refused', 'name' => 'refused'],
            ],
            'usage' => ['inputTokens' => 10, 'outputTokens' => 4, 'cachedInputTokens' => 2],
            'latencyMs' => 123,
        ]);
        $client = Mockery::mock(CopilotClient::class);
        $client->shouldReceive('rpc')->once()->andReturn(new ServerRpc($rpc));
        Copilot::shouldReceive('client')->once()->andReturn($client);

        $levels = ['low', ['label' => 'high', 'description' => 'Critical']];
        $response = Classification::of(['status' => 500])
            ->questions([
                'urgent' => new Boolean(['question' => '緊急?'], ['true' => ['meaning' => 'today'], 'false' => 'later']),
                'owner' => new Choice('Choose owner', ['platform' => null, 'product' => ['team' => 'product']]),
                'severity' => new Score('Assess severity', $levels),
            ])
            ->timeout(12)
            ->withProviderOptions(['selectionId' => 'account', 'gitHubToken' => 'example-token', 'purpose' => 'triage'])
            ->classify(provider: 'copilot');

        expect($response->answers)->toHaveCount(3)
            ->and($response['urgent'])->toBeInstanceOf(BooleanAnswer::class)
            ->and($response['urgent']->probability)->toBe(0.9)
            ->and($response['owner'])->toBeInstanceOf(ChoiceAnswer::class)
            ->and($response['owner']->choice)->toBe('platform')
            ->and($response['owner']->probabilities)->toBe(['platform' => 0.7, 'product' => 0.3])
            ->and($response['owner']->confidence)->toBe(0.7)
            ->and($response['severity'])->toBeInstanceOf(ScoreAnswer::class)
            ->and($response['severity']->score)->toBe(0.8)
            ->and($response['severity']->probabilities)->toBe(['low' => 0.2, 'high' => 0.8])
            ->and($response['severity']->legend)->toBe($levels)
            ->and($response['severity']->confidence)->toBe(0.8)
            ->and($response['severity']->level())->toBe(1)
            ->and($response['severity']->label())->toBe($levels[1])
            ->and($response->usage->inputTokens)->toBe(10)
            ->and($response->usage->outputTokens)->toBe(4)
            ->and($response->usage->cacheReadInputTokens)->toBe(2)
            ->and($response->meta->provider)->toBe('copilot')
            ->and($response->meta->model)->toBe('actual-model');
    });

    it('uses text context and zero usage when usage is absent', function () {
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')->once()->with('decisions.ask', [
            'model' => 'custom',
            'context' => ['kind' => 'text', 'text' => 'Context'],
            'questions' => [['kind' => 'boolean', 'name' => 'ok', 'instructions' => 'OK?']],
            'timeoutMs' => 30000,
        ])->andReturn(['model' => 'custom', 'answers' => [], 'latencyMs' => 1]);
        $client = Mockery::mock(CopilotClient::class);
        $client->shouldReceive('rpc')->once()->andReturn(new ServerRpc($rpc));
        Copilot::shouldReceive('client')->once()->andReturn($client);

        $provider = new CopilotProvider(['name' => 'copilot'], app('events'));
        $response = $provider->classify('Context', ['ok' => new Boolean('OK?')], model: 'custom');

        expect($response->usage->inputTokens)->toBe(0)
            ->and($response->usage->outputTokens)->toBe(0);
    });

    it('uses the first level on ties and falls back to the score without probabilities', function () {
        $tied = new CopilotScoreAnswer(0.5, ['low' => 0.5, 'high' => 0.5], ['low', 'high']);
        $empty = new CopilotScoreAnswer(0.8, [], ['low', 'high']);

        expect($tied->level())->toBe(0)
            ->and($tied->label())->toBe('low')
            ->and($empty->level())->toBe(1)
            ->and($empty->label())->toBe('high');
    });

    it('supports configurable defaults and replaceable gateways', function () {
        $provider = new CopilotProvider(['name' => 'copilot'], app('events'));
        $configured = new CopilotProvider([
            'name' => 'copilot',
            'models' => ['classification' => ['default' => 'custom']],
        ], app('events'));
        $gateway = Mockery::mock(ClassificationGateway::class);

        expect($provider->defaultClassificationModel())->toBe('gpt-6-luna-decisions')
            ->and($configured->defaultClassificationModel())->toBe('custom')
            ->and($provider->classificationGateway())->toBeInstanceOf(CopilotClassificationGateway::class)
            ->and($provider->useClassificationGateway($gateway)->classificationGateway())->toBe($gateway);
    });

    it('rejects attachments before contacting the CLI', function () {
        $provider = new CopilotProvider(['name' => 'copilot'], app('events'));

        expect(fn () => $provider->classify('Context', ['ok' => new Boolean('OK?')], attachments: ['image']))
            ->toThrow(LogicException::class, 'does not support classification attachments');
    });

    it('propagates decision errors from the RPC', function () {
        $rpc = Mockery::mock(JsonRpcClient::class);
        $rpc->shouldReceive('request')->once()->andThrow(new JsonRpcException(-32001, 'Invalid request', [
            'kind' => 'invalidRequest',
            'violations' => [['path' => 'questions', 'rule' => 'maxQuestions', 'actual' => 33, 'limit' => 32]],
        ]));
        $client = Mockery::mock(CopilotClient::class);
        $client->shouldReceive('rpc')->once()->andReturn(new ServerRpc($rpc));
        Copilot::shouldReceive('client')->once()->andReturn($client);

        $provider = new CopilotProvider(['name' => 'copilot'], app('events'));
        try {
            $provider->classify('Context', ['ok' => new Boolean('OK?')]);
            test()->fail('Expected DecisionError to be thrown.');
        } catch (DecisionError $exception) {
            expect($exception->data->violations[0]->rule)->toBe('maxQuestions');
        }
    });
});
