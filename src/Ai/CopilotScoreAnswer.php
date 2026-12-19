<?php

declare(strict_types=1);

namespace Revolution\Copilot\Ai;

use Laravel\Ai\Responses\Data\ScoreAnswer;

class CopilotScoreAnswer extends ScoreAnswer
{
    public function level(): int
    {
        return $this->probabilities === []
            ? (int) round($this->score)
            : (int) array_search(max($this->probabilities), array_values($this->probabilities), true);
    }
}
