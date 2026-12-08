<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class SandboxInstallPlan implements Arrayable
{
    /**
     * @param  string[]  $packages
     * @param  string[]  $argv
     */
    public function __construct(
        public string $packageManager,
        public array $packages,
        public array $argv,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            packageManager: Arr::string($data, 'packageManager', ''),
            packages: Arr::array($data, 'packages', []),
            argv: Arr::array($data, 'argv', []),
        );
    }

    public function toArray(): array
    {
        return ['packageManager' => $this->packageManager, 'packages' => $this->packages, 'argv' => $this->argv];
    }
}
