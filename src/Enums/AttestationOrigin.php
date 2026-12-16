<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/**
 * How the user established the host-observed action attested by an authority grant.
 *
 * @experimental This enum is part of an experimental API and may change or be removed.
 */
enum AttestationOrigin: string
{
    /** The user explicitly triggered a host UI action, such as confirming a picker or clicking a button. */
    case ExplicitUserUiAction = 'explicit_user_ui_action';

    /** The user enabled a host-managed workflow, such as an automated pull-request merge loop. */
    case UserEnabledWorkflow = 'user_enabled_workflow';

    /** The user has an active host or extension companion panel open in the session. */
    case OpenHostPanel = 'open_host_panel';
}
