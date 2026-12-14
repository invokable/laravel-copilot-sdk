<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\NextActionInteractionAction;
use Revolution\Copilot\Types\Rpc\NextActionPredictionOptions;
use Revolution\Copilot\Types\Rpc\NextActionPredictionReportInteractionRequest;
use Revolution\Copilot\Types\Rpc\NextActionPredictionReportSessionsRequest;
use Revolution\Copilot\Types\Rpc\NextActionPredictionUpdateInputRequest;
use Revolution\Copilot\Types\Rpc\NextActionReportedSession;
use Revolution\Copilot\Types\Rpc\NextActionReportedTurn;

describe('Next Action Prediction types', function () {
    it('round trips known and unknown interaction actions', function (string $action) {
        $data = ['suggestionId' => 's', 'action' => $action, 'requestId' => 'r', 'reason' => ''];
        $request = NextActionPredictionReportInteractionRequest::fromArray($data);

        expect($request->action)->toBe(NextActionInteractionAction::tryFrom($action) ?? $action)
            ->and($request->toArray())->toBe($data);
    })->with(['shown', 'accepted', 'dismissed', 'applied', 'future-action']);

    it('round trips input fields including false and zero', function () {
        $data = [
            'inputId' => 'answer', 'version' => 0, 'requestId' => 'r', 'questionId' => 'q',
            'text' => '', 'length' => 0, 'focused' => false,
        ];
        expect(NextActionPredictionUpdateInputRequest::fromArray($data)->toArray())->toBe($data)
            ->and((new NextActionPredictionUpdateInputRequest('input', 1))->toArray())->toBe(['inputId' => 'input', 'version' => 1]);
    });

    it('round trips nested sessions and supports mixed DTOs and arrays', function () {
        $turn = ['at' => 0, 'userMessage' => 'hello'];
        $session = ['id' => 's', 'title' => '', 'updatedAt' => 0, 'turns' => [$turn]];
        $request = NextActionPredictionReportSessionsRequest::fromArray(['sessions' => [$session]]);
        expect($request->sessions[0])->toBeInstanceOf(NextActionReportedSession::class)
            ->and($request->sessions[0]->turns[0])->toBeInstanceOf(NextActionReportedTurn::class)
            ->and($request->toArray())->toBe(['sessions' => [$session]])
            ->and((new NextActionPredictionReportSessionsRequest([$session]))->toArray())->toBe(['sessions' => [$session]])
            ->and(NextActionPredictionReportSessionsRequest::fromArray(['sessions' => []])->toArray())->toBe(['sessions' => []]);
    });

    it('round trips options and omits only null values', function () {
        $data = ['enabled' => false, 'workIq' => true, 'answerQuestions' => false, 'applySteers' => true];
        expect(NextActionPredictionOptions::fromArray($data)->toArray())->toBe($data)
            ->and((new NextActionPredictionOptions(false, true, false, true))->toArray())->toBe($data)
            ->and((new NextActionPredictionOptions)->toArray())->toBe([]);
    });

    it('round trips automatic suggestion options including false', function () {
        $data = [
            'suggestReplies' => false,
            'suggestSteers' => true,
            'suggestRedrafts' => false,
            'suggestAnswers' => true,
            'suggestPlanReviews' => false,
        ];
        $options = NextActionPredictionOptions::fromArray($data);

        expect($options->suggestReplies)->toBeFalse()
            ->and($options->suggestSteers)->toBeTrue()
            ->and($options->suggestRedrafts)->toBeFalse()
            ->and($options->suggestAnswers)->toBeTrue()
            ->and($options->suggestPlanReviews)->toBeFalse()
            ->and($options->toArray())->toBe($data)
            ->and(NextActionPredictionOptions::fromArray([])->toArray())->toBe([]);
    });
});
