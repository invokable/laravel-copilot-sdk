<?php

declare(strict_types=1);

namespace Revolution\Copilot\Support;

use Revolution\Copilot\Concerns\Session\HasSessionFs;
use Revolution\Copilot\Contracts\SessionFsProvider;

class SessionFsHandler
{
    use HasSessionFs;

    public function __construct(SessionFsProvider|array $provider)
    {
        $this->registerSessionFsProvider($provider);
    }
}
