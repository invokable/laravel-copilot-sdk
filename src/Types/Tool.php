<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types;

use Closure;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Tool definition.
 */
readonly class Tool implements Arrayable
{
    /**
     * @param  string  $name  Tool name
     * @param  ?string  $description  Tool description
     * @param  ?array  $parameters  Tool parameter schema
     * @param  ?Closure  $handler  Tool handler function. When omitted, the tool is declaration-only and
     *                             must be resolved by the consumer via pending external tool request RPCs.
     * @param  bool  $overridesBuiltInTool  Whether this tool overrides a built-in tool with the same name
     * @param  bool  $skipPermission  Whether to skip permission prompt for this tool
     * @param  ?string  $defer  Controls whether the tool may be deferred (loaded lazily via tool search) rather than always pre-loaded. When `"auto"`, the tool can be deferred and surfaced through tool search. When `"never"`, the tool is always pre-loaded. Optional; defaults to `"auto"`.
     * @param  ?array  $metadata  Opaque, host-defined metadata associated with the tool definition. Keys are namespaced and are not part of the stable public API.
     * @param  bool  $isTerminal  Whether a successful call ends the current agent turn.
     * @param  ToolNamespace|array|null  $namespace  Experimental grouping for model tool discovery.
     * @param  ?string  $title  Optional display title for the tool.
     * @param  bool  $idempotent  Whether the tool has no side effects.
     * @param  bool  $onlyOverridesBuiltInTool  Only replace a matching built-in tool.
     * @param  ?string  $exposure  Agent exposure: "automatic" or "explicit".
     * @param  ToolTargetBinding|array|null  $targetBinding  Experimental host-bound target declaration.
     */
    public function __construct(
        public string $name,
        public ?string $description,
        public ?array $parameters,
        public ?Closure $handler = null,
        public bool $overridesBuiltInTool = false,
        public bool $skipPermission = false,
        public ?string $defer = 'auto',
        public ?array $metadata = null,
        public bool $isTerminal = false,
        public ToolNamespace|array|null $namespace = null,
        public ?string $title = null,
        public bool $idempotent = false,
        public bool $onlyOverridesBuiltInTool = false,
        public ?string $exposure = null,
        public ToolTargetBinding|array|null $targetBinding = null,
    ) {}

    /**
     * Define a new tool.
     */
    public static function define(
        string $name,
        ?string $description,
        ?array $parameters,
        ?Closure $handler = null,
        bool $overridesBuiltInTool = false,
        bool $skipPermission = false,
        ?string $defer = 'auto',
        ?array $metadata = null,
        bool $isTerminal = false,
        ToolNamespace|array|null $namespace = null,
        ?string $title = null,
        bool $idempotent = false,
        bool $onlyOverridesBuiltInTool = false,
        ?string $exposure = null,
        ToolTargetBinding|array|null $targetBinding = null,
    ): array {
        return new self(
            name: $name,
            description: $description,
            parameters: $parameters,
            handler: $handler,
            overridesBuiltInTool: $overridesBuiltInTool,
            skipPermission: $skipPermission,
            defer: $defer,
            metadata: $metadata,
            isTerminal: $isTerminal,
            namespace: $namespace,
            title: $title,
            idempotent: $idempotent,
            onlyOverridesBuiltInTool: $onlyOverridesBuiltInTool,
            exposure: $exposure,
            targetBinding: $targetBinding,
        )->toArray();
    }

    /**
     * Create from array.
     *
     * @param  array{name: string, description?: string, parameters?: array, handler?: callable, overridesBuiltInTool?: bool, skipPermission?: bool, defer?: string, metadata?: array, isTerminal?: bool, namespace?: ToolNamespace|array, title?: string, idempotent?: bool, onlyOverridesBuiltInTool?: bool, exposure?: string, targetBinding?: ToolTargetBinding|array}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: Arr::string($data, 'name'),
            description: $data['description'] ?? null,
            parameters: $data['parameters'] ?? null,
            handler: $data['handler'] ?? null,
            overridesBuiltInTool: Arr::boolean($data, 'overridesBuiltInTool', false),
            skipPermission: Arr::boolean($data, 'skipPermission', false),
            defer: $data['defer'] ?? 'auto',
            metadata: $data['metadata'] ?? null,
            isTerminal: Arr::boolean($data, 'isTerminal', false),
            namespace: isset($data['namespace'])
                ? ($data['namespace'] instanceof ToolNamespace ? $data['namespace'] : ToolNamespace::fromArray($data['namespace']))
                : null,
            title: $data['title'] ?? null,
            idempotent: Arr::boolean($data, 'idempotent', false),
            onlyOverridesBuiltInTool: Arr::boolean($data, 'onlyOverridesBuiltInTool', false),
            exposure: $data['exposure'] ?? null,
            targetBinding: isset($data['targetBinding'])
                ? ($data['targetBinding'] instanceof ToolTargetBinding ? $data['targetBinding'] : ToolTargetBinding::fromArray($data['targetBinding']))
                : null,
        );
    }

    /**
     * Convert to array.
     *
     * @return array{name: string, description: string|null, parameters: array|null, handler: Closure|null, overridesBuiltInTool?: bool, skipPermission?: bool, defer?: string, metadata?: array, isTerminal?: bool, namespace?: array, title?: string, idempotent?: bool, onlyOverridesBuiltInTool?: bool, exposure?: string, targetBinding?: array}
     */
    public function toArray(): array
    {
        $array = [
            'name' => $this->name,
            'description' => $this->description,
            'parameters' => $this->parameters,
            'handler' => $this->handler,
        ];

        if ($this->overridesBuiltInTool) {
            $array['overridesBuiltInTool'] = true;
        }

        if ($this->skipPermission) {
            $array['skipPermission'] = true;
        }

        if ($this->defer !== null) {
            $array['defer'] = $this->defer;
        }

        if ($this->metadata !== null) {
            $array['metadata'] = $this->metadata;
        }

        if ($this->isTerminal) {
            $array['isTerminal'] = true;
        }

        if ($this->namespace !== null) {
            $array['namespace'] = $this->namespace instanceof ToolNamespace
                ? $this->namespace->toArray()
                : $this->namespace;
        }

        if ($this->title !== null) {
            $array['title'] = $this->title;
        }

        if ($this->idempotent) {
            $array['idempotent'] = true;
        }

        if ($this->onlyOverridesBuiltInTool) {
            $array['onlyOverridesBuiltInTool'] = true;
        }

        if ($this->exposure !== null) {
            $array['exposure'] = $this->exposure;
        }

        if ($this->targetBinding !== null) {
            $array['targetBinding'] = $this->targetBinding instanceof ToolTargetBinding
                ? $this->targetBinding->toArray()
                : $this->targetBinding;
        }

        return $array;
    }
}
