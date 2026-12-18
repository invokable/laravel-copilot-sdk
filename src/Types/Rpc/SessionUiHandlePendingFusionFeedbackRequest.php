<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\FusionFeedbackResponse;

/**
 * Parameters for responding to a pending Copilot Fusion feedback request.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class SessionUiHandlePendingFusionFeedbackRequest implements Arrayable
{
    public function __construct(
        public string $requestId,
        public FusionFeedbackResponse|string $response,
        public ?string $detail = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $response = Arr::string($data, 'response');

        return new self(
            requestId: Arr::string($data, 'requestId'),
            response: FusionFeedbackResponse::tryFrom($response) ?? $response,
            detail: isset($data['detail']) ? Arr::string($data, 'detail') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'requestId' => $this->requestId,
            'response' => $this->response instanceof FusionFeedbackResponse
                ? $this->response->value
                : $this->response,
            'detail' => $this->detail,
        ], fn ($value): bool => $value !== null);
    }
}
