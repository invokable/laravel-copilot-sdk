<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

enum AccountAuthenticateStepKind: string
{
    case OpenUrl = 'open-url';
    case DeviceCode = 'device-code';
    case PlaintextConsentRequired = 'plaintext-consent-required';
    case Completed = 'completed';
    case Failed = 'failed';
}
