<?php

declare(strict_types=1);

namespace Revolution\Copilot\Ai;

use InvalidArgumentException;
use Laravel\Ai\Classification\Boolean;
use Laravel\Ai\Classification\Choice;
use Laravel\Ai\Classification\Score;
use Laravel\Ai\Contracts\Gateway\ClassificationGateway;
use Laravel\Ai\Contracts\Providers\ClassificationProvider;
use Laravel\Ai\Contracts\Question;
use Laravel\Ai\Responses\ClassificationResponse;
use Laravel\Ai\Responses\Data\BooleanAnswer;
use Laravel\Ai\Responses\Data\ChoiceAnswer;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\ScoreAnswer;
use Laravel\Ai\Responses\Data\TextUsage;
use LogicException;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Types\Rpc\DecisionContext;
use Revolution\Copilot\Types\Rpc\DecisionLevel;
use Revolution\Copilot\Types\Rpc\DecisionOption;
use Revolution\Copilot\Types\Rpc\DecisionQuestion;
use Revolution\Copilot\Types\Rpc\DecisionsAskRequest;

/**
 * Laravel AI SDK classification integration.
 *
 * @experimental
 */
class CopilotClassificationGateway implements ClassificationGateway
{
    public function classify(
        ClassificationProvider $provider,
        string $model,
        string|array $state,
        array $questions,
        int $timeout = 30,
        array $providerOptions = [],
        array $attachments = [],
    ): ClassificationResponse {
        if ($attachments !== []) {
            throw new LogicException('Copilot does not support classification attachments.');
        }

        $result = Copilot::client()->rpc()->decisions()->ask(new DecisionsAskRequest(
            context: is_string($state)
                ? new DecisionContext(kind: 'text', text: $state)
                : new DecisionContext(kind: 'json', value: $state),
            questions: array_map($this->mapQuestion(...), array_keys($questions), $questions),
            selectionId: $providerOptions['selectionId'] ?? null,
            gitHubToken: $providerOptions['gitHubToken'] ?? null,
            model: $model,
            timeoutMs: $timeout * 1000,
            purpose: $providerOptions['purpose'] ?? null,
        ));

        $answers = [];
        foreach ($result->answers as $answer) {
            $mapped = match ($answer->kind) {
                'boolean' => new BooleanAnswer($answer->probability),
                'choice' => new ChoiceAnswer(
                    $answer->value,
                    array_column(array_map(fn ($item) => $item->toArray(), $answer->probabilities), 'probability', 'value'),
                    $answer->confidence,
                ),
                'score' => new ScoreAnswer(
                    $answer->score,
                    array_column(array_map(fn ($item) => $item->toArray(), $answer->probabilities), 'probability', 'label'),
                    ($questions[$answer->name] ?? null) instanceof Score ? $questions[$answer->name]->levels : [],
                    $answer->confidence,
                ),
                default => null,
            };

            if ($mapped !== null) {
                $answers[$answer->name] = $mapped;
            }
        }

        return new ClassificationResponse(
            $answers,
            new TextUsage(
                inputTokens: $result->usage?->inputTokens ?? 0,
                outputTokens: $result->usage?->outputTokens ?? 0,
                cacheReadInputTokens: $result->usage?->cachedInputTokens,
                cacheWriteInputTokens: $result->usage?->cacheWriteTokens,
                reasoningTokens: $result->usage?->reasoningTokens,
            ),
            new Meta($provider->name(), $result->model),
        );
    }

    protected function mapQuestion(string $name, Question $question): DecisionQuestion
    {
        return match (true) {
            $question instanceof Boolean => new DecisionQuestion(
                kind: 'boolean',
                name: $name,
                instructions: $this->toText($question->instructions),
                whenTrue: isset($question->criteria['true']) ? $this->toText($question->criteria['true']) : null,
                whenFalse: isset($question->criteria['false']) ? $this->toText($question->criteria['false']) : null,
            ),
            $question instanceof Choice => new DecisionQuestion(
                kind: 'choice',
                name: $name,
                instructions: $this->toText($question->instructions),
                options: array_map(
                    fn (string $value, $description) => new DecisionOption($value, $description === null ? null : $this->toText($description)),
                    array_keys($question->options),
                    $question->options,
                ),
            ),
            $question instanceof Score => new DecisionQuestion(
                kind: 'score',
                name: $name,
                instructions: $this->toText($question->instructions),
                levels: array_map($this->mapLevel(...), $question->levels),
            ),
            default => throw new InvalidArgumentException('Unsupported classification question: '.$question::class),
        };
    }

    protected function mapLevel(string|array $level): DecisionLevel
    {
        if (is_string($level) || ! is_string($level['label'] ?? null)) {
            return new DecisionLevel($this->toText($level));
        }

        return new DecisionLevel(
            $level['label'],
            isset($level['description']) ? $this->toText($level['description']) : null,
        );
    }

    protected function toText(string|array $value): string
    {
        return is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
