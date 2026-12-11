<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

enum AuthenticateInteraction: string
{
    case SilentOnly = 'silentOnly';
    case SilentThenInteractive = 'silentThenInteractive';
    case ForceInteractive = 'forceInteractive';
}
