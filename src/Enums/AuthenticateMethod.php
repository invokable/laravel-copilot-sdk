<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

enum AuthenticateMethod: string
{
    case Web = 'web';
    case DeviceCode = 'device-code';
}
