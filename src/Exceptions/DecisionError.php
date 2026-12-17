<?php

declare(strict_types=1);

namespace Revolution\Copilot\Exceptions;

use Revolution\Copilot\Enums\DecisionErrorKind;
use Revolution\Copilot\Types\Rpc\DecisionErrorData;
use Throwable;

/**
 * A decisions.ask request failed.
 *
 * @property-read DecisionErrorData $data
 *
 * @experimental
 */
class DecisionError extends JsonRpcException
{
    public readonly DecisionErrorKind|string $kind;

    public function __construct(
        int|string $code,
        string $message,
        DecisionErrorData $data,
        ?Throwable $previous = null,
    ) {
        $this->kind = $data->kind;

        parent::__construct($code, $message, $data, $previous);
    }
}
