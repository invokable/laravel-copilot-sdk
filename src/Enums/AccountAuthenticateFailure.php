<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

enum AccountAuthenticateFailure: string
{
    case InteractionRequired = 'interaction-required';
    case Cancelled = 'cancelled';
    case StorageDeclined = 'storage-declined';
    case TenantDenied = 'tenant-denied';
    case GitHubVerificationUnavailable = 'github-verification-unavailable';
    case Unavailable = 'unavailable';
    case Other = 'other';
}
