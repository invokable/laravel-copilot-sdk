<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Parameters for adding detail to an accepted negative Copilot Fusion rating.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class SessionUiSubmitFusionFeedbackDetailRequest implements Arrayable
{
    public function __construct(
        public string $requestId,
        public string $detail,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            requestId: Arr::string($data, 'requestId'),
            detail: Arr::string($data, 'detail'),
        );
    }

    public function toArray(): array
    {
        return [
            'requestId' => $this->requestId,
            'detail' => $this->detail,
        ];
    }
}
