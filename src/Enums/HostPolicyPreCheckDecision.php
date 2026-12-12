<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

enum HostPolicyPreCheckDecision: string
{
    case Approve = 'approve';
    case Defer = 'defer';
}
