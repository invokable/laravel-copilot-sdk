<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/**
 * @experimental This type is part of an experimental API and may change or be removed.
 */
enum TargetProvider: string
{
    case GitHub = 'github';
    case AzureDevOps = 'azure_devops';
    case Other = 'other';
}
