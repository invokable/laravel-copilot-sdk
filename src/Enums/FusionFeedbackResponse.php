<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/**
 * User's rating of the Copilot Fusion experience.
 *
 * @experimental This enum is part of an experimental API and may change or be removed.
 */
enum FusionFeedbackResponse: string
{
    case Positive = 'positive';
    case Negative = 'negative';
}
