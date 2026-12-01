<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

enum TaskBlockerReason: string
{
    case PermissionRequired = 'permission_required';
    case RepeatedAttempt = 'repeated_attempt';
    case AttemptsExhausted = 'attempts_exhausted';
    case PermissionApproved = 'permission_approved';
    case PermissionDenied = 'permission_denied';
    case ResponderUnavailable = 'responder_unavailable';
    case EquivalentAlternativeSucceeded = 'equivalent_alternative_succeeded';
    case PermissionRecoveryRunLimit = 'permission_recovery_run_limit';
}
