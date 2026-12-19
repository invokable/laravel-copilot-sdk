<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\SendMessageLifetime;
use Revolution\Copilot\Enums\SendMessagePosition;
use Revolution\Copilot\Enums\SendMessageRole;

/**
 * A single message to append to the session as part of a `session.sendMessages` turn.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class SendMessageItem implements Arrayable
{
    /**
     * @param  string  $prompt  The user message or host instruction text
     * @param  string|null  $displayPrompt  If provided, this is shown in the timeline instead of `prompt`
     * @param  array|null  $attachments  Optional attachments to include with this message
     * @param  string|null  $requiredTool  If set, the request will fail if the named tool is not available
     * @param  SendMessageRole|string|null  $role  Message role; defaults to user
     * @param  SendMessageLifetime|string|null  $lifetime  Message lifetime; defaults to session
     * @param  SendMessagePosition|string|null  $position  Placement of a system or developer host instruction
     */
    public function __construct(
        public string $prompt,
        public ?string $displayPrompt = null,
        public ?array $attachments = null,
        public ?string $requiredTool = null,
        public SendMessageRole|string|null $role = null,
        public SendMessageLifetime|string|null $lifetime = null,
        public SendMessagePosition|string|null $position = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $role = isset($data['role']) ? Arr::string($data, 'role') : null;
        $lifetime = isset($data['lifetime']) ? Arr::string($data, 'lifetime') : null;
        $position = isset($data['position']) ? Arr::string($data, 'position') : null;

        return new self(
            prompt: Arr::string($data, 'prompt'),
            displayPrompt: isset($data['displayPrompt']) ? Arr::string($data, 'displayPrompt') : null,
            attachments: $data['attachments'] ?? null,
            requiredTool: isset($data['requiredTool']) ? Arr::string($data, 'requiredTool') : null,
            role: $role === null ? null : (SendMessageRole::tryFrom($role) ?? $role),
            lifetime: $lifetime === null ? null : (SendMessageLifetime::tryFrom($lifetime) ?? $lifetime),
            position: $position === null ? null : (SendMessagePosition::tryFrom($position) ?? $position),
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'prompt' => $this->prompt,
            'displayPrompt' => $this->displayPrompt,
            'attachments' => $this->attachments,
            'requiredTool' => $this->requiredTool,
            'role' => $this->role instanceof SendMessageRole ? $this->role->value : $this->role,
            'lifetime' => $this->lifetime instanceof SendMessageLifetime ? $this->lifetime->value : $this->lifetime,
            'position' => $this->position instanceof SendMessagePosition ? $this->position->value : $this->position,
        ], fn ($v) => $v !== null);
    }
}
