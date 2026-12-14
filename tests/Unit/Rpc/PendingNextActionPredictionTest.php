<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\NextActionInteractionAction;
use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingNextActionPrediction;
use Revolution\Copilot\Rpc\SessionRpc;
use Revolution\Copilot\Types\Rpc\NextActionPredictionReportInteractionRequest;
use Revolution\Copilot\Types\Rpc\NextActionPredictionReportSessionsRequest;
use Revolution\Copilot\Types\Rpc\NextActionPredictionSuggestResult;
use Revolution\Copilot\Types\Rpc\NextActionPredictionUpdateInputRequest;
use Revolution\Copilot\Types\Rpc\NextActionReportedSession;
use Revolution\Copilot\Types\Rpc\NextActionReportedTurn;

describe('Next Action Prediction RPC', function () {
    it('requests a suggestion for the scoped session', function (array $response) {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('session.nextActionPrediction.suggest', ['sessionId' => 'session-1'])
            ->andReturn($response);

        $result = (new SessionRpc($client, 'session-1'))->nextActionPrediction()->suggest();

        expect($result)->toBeInstanceOf(NextActionPredictionSuggestResult::class)
            ->and($result->suggestionId)->toBe($response['suggestionId'] ?? null)
            ->and($result->reason)->toBe($response['reason'] ?? null)
            ->and($result->toArray())->toBe($response);
    })->with([
        'suggestion' => [['suggestionId' => 'suggestion-1']],
        'no suggestion' => [['reason' => 'disabled']],
    ]);

    it('sends typed and array requests with the scoped session ID', function (string $operation, object $typed, array $params) {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->twice()
            ->with('session.nextActionPrediction.'.$operation, [...$params, 'sessionId' => 'session-1'])
            ->andReturn(null);

        $rpc = (new SessionRpc($client, 'session-1'))->nextActionPrediction();
        expect($rpc)->toBeInstanceOf(PendingNextActionPrediction::class);
        expect($rpc->{$operation}($typed))->toBeNull();
        expect($rpc->{$operation}([...$params, 'sessionId' => 'other']))->toBeNull();
    })->with([
        'interaction' => [
            'reportInteraction',
            new NextActionPredictionReportInteractionRequest('suggestion', NextActionInteractionAction::Dismissed, reason: 'not useful'),
            ['suggestionId' => 'suggestion', 'action' => 'dismissed', 'reason' => 'not useful'],
        ],
        'input' => [
            'updateInput',
            new NextActionPredictionUpdateInputRequest('composer', 2, text: '', length: 0, focused: false),
            ['inputId' => 'composer', 'version' => 2, 'text' => '', 'length' => 0, 'focused' => false],
        ],
        'sessions' => [
            'reportSessions',
            new NextActionPredictionReportSessionsRequest([
                new NextActionReportedSession('external', 'Title', 100, [
                    new NextActionReportedTurn(90, 'Hello', 'Hi'),
                ], repository: 'owner/repo', branch: 'main'),
            ]),
            ['sessions' => [[
                'id' => 'external', 'title' => 'Title', 'updatedAt' => 100,
                'turns' => [['at' => 90, 'userMessage' => 'Hello', 'assistantResponse' => 'Hi']],
                'repository' => 'owner/repo', 'branch' => 'main',
            ]]],
        ],
    ]);

    it('forwards the applied identifier without substituting it', function (string $field) {
        $params = ['suggestionId' => 'suggestion', 'action' => 'applied', $field => 'id-1'];
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()
            ->with('session.nextActionPrediction.reportInteraction', [...$params, 'sessionId' => 'session-1'])
            ->andReturn(null);

        (new SessionRpc($client, 'session-1'))->nextActionPrediction()->reportInteraction($params);
    })->with(['requestId', 'messageId']);

    it('propagates JSON-RPC errors for each operation', function (string $operation, array $params) {
        $exception = new JsonRpcException(-32602, 'Invalid params');
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')->once()->andThrow($exception);

        try {
            (new SessionRpc($client, 'session-1'))->nextActionPrediction()->{$operation}($params);
            test()->fail('Expected JSON-RPC exception');
        } catch (JsonRpcException $caught) {
            expect($caught)->toBe($exception);
        }
    })->with([
        ['reportInteraction', ['suggestionId' => 's', 'action' => 'shown']],
        ['updateInput', ['inputId' => 'i', 'version' => 1]],
        ['reportSessions', ['sessions' => []]],
    ]);
});
