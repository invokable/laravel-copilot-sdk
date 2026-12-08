<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/** @experimental */
enum NextActionInteractionAction: string
{
    case Shown = 'shown';
    case Accepted = 'accepted';
    case Dismissed = 'dismissed';
    case Applied = 'applied';
}
