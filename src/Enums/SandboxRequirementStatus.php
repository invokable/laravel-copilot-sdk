<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/** @experimental */
enum SandboxRequirementStatus: string
{
    case Ok = 'ok';
    case Missing = 'missing';
    case Outdated = 'outdated';
    case Blocked = 'blocked';
    case Unknown = 'unknown';
}
