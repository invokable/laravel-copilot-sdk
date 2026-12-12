<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Select extension discovery sources without enabling extensions or activating plugins.
 */
readonly class ExtensionSources implements Arrayable
{
    /**
     * @param  ?bool  $user  Include personal extensions; false excludes automatic discovery.
     * @param  ?bool  $project  Include project extensions; false excludes automatic discovery.
     * @param  ?bool  $plugins  Permit extensions from otherwise-active plugins.
     * @param  ?bool  $session  Permit session-owned extensions.
     */
    public function __construct(
        public ?bool $user = null,
        public ?bool $project = null,
        public ?bool $plugins = null,
        public ?bool $session = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            user: $data['user'] ?? null,
            project: $data['project'] ?? null,
            plugins: $data['plugins'] ?? null,
            session: $data['session'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'user' => $this->user,
            'project' => $this->project,
            'plugins' => $this->plugins,
            'session' => $this->session,
        ], fn ($value) => $value !== null);
    }
}
