<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Information about a plugin.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class PluginInfo implements Arrayable
{
    /**
     * @param  string  $name  Plugin name
     * @param  string  $marketplace  Marketplace the plugin came from
     * @param  bool  $enabled  Whether the plugin is currently enabled
     * @param  ?string  $version  Installed version
     * @param  ?string  $displayName  Optional display name from the plugin manifest. The runtime host reads this value; clients must not read the plugin's local files.
     */
    public function __construct(
        public string $name,
        public string $marketplace,
        public bool $enabled,
        public ?string $version = null,
        public ?string $displayName = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: Arr::string($data, 'name'),
            marketplace: Arr::string($data, 'marketplace'),
            enabled: Arr::boolean($data, 'enabled'),
            version: $data['version'] ?? null,
            displayName: $data['displayName'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'marketplace' => $this->marketplace,
            'enabled' => $this->enabled,
            'version' => $this->version,
            'displayName' => $this->displayName,
        ], fn ($v) => $v !== null);
    }
}
