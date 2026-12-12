<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Types\HostPolicyPreCheckOptions;

readonly class HostPolicyPreCheckRequest implements Arrayable
{
    public function __construct(
        public string $sessionId,
        public string $requestId,
        public mixed $permissionRequest,
        public mixed $promptRequest,
        public int $policyRevision,
        public ?string $agentMode = null,
    ) {
        HostPolicyPreCheckOptions::validatePolicyRevision($policyRevision);
    }

    public static function fromArray(array $data): self
    {
        if (! array_key_exists('permissionRequest', $data) || ! array_key_exists('promptRequest', $data)) {
            throw new \InvalidArgumentException('permissionRequest and promptRequest are required.');
        }

        return new self(
            sessionId: Arr::string($data, 'sessionId'),
            requestId: Arr::string($data, 'requestId'),
            permissionRequest: $data['permissionRequest'],
            promptRequest: $data['promptRequest'],
            policyRevision: Arr::integer($data, 'policyRevision'),
            agentMode: $data['agentMode'] ?? null,
        );
    }

    public function toArray(): array
    {
        $data = [
            'sessionId' => $this->sessionId,
            'requestId' => $this->requestId,
            'permissionRequest' => $this->permissionRequest,
            'promptRequest' => $this->promptRequest,
            'policyRevision' => $this->policyRevision,
        ];

        if ($this->agentMode !== null) {
            $data['agentMode'] = $this->agentMode;
        }

        return $data;
    }
}
