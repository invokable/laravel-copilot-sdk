<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

enum SessionLifecycleMode: string
{
    case Interactive = 'interactive';
    case PerTurn = 'per-turn';
}
