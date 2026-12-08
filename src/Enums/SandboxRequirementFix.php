<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/** @experimental */
enum SandboxRequirementFix: string
{
    case Install = 'install';
    case Manual = 'manual';
    case None = 'none';
}
