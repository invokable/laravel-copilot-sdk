<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/** @experimental */
enum SandboxRequirementKind: string
{
    case Package = 'package';
    case Version = 'version';
    case Capability = 'capability';
    case Device = 'device';
}
