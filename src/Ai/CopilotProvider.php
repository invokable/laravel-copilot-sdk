<?php

declare(strict_types=1);

namespace Revolution\Copilot\Ai;

use Illuminate\Contracts\Events\Dispatcher;
use Laravel\Ai\Contracts\Gateway\ClassificationGateway;
use Laravel\Ai\Contracts\Gateway\StepTextGateway;
use Laravel\Ai\Contracts\Providers\ClassificationProvider;
use Laravel\Ai\Contracts\Providers\TextProvider;
use Laravel\Ai\Providers\Concerns\Classifies;
use Laravel\Ai\Providers\Concerns\GeneratesText;
use Laravel\Ai\Providers\Concerns\HasClassificationGateway;
use Laravel\Ai\Providers\Concerns\HasTextGateway;
use Laravel\Ai\Providers\Concerns\StreamsText;
use Laravel\Ai\Providers\Provider;

/**
 * Laravel AI SDK Integration.
 */
class CopilotProvider extends Provider implements ClassificationProvider, TextProvider
{
    use Classifies;
    use GeneratesText;
    use HasClassificationGateway;
    use HasTextGateway;
    use StreamsText;

    public function __construct(
        protected array $config,
        protected Dispatcher $events,
    ) {}

    public function classificationGateway(): ClassificationGateway
    {
        return $this->classificationGateway ??= new CopilotClassificationGateway;
    }

    public function defaultClassificationModel(): string
    {
        return $this->config['models']['classification']['default'] ?? 'gpt-6-luna-decisions';
    }

    /**
     * Get the provider's text gateway.
     */
    public function textGateway(): StepTextGateway
    {
        return $this->textGateway ??= new CopilotGateway;
    }

    /**
     * Get the name of the default text model.
     */
    public function defaultTextModel(): string
    {
        return $this->config['models']['text']['default'] ?? 'auto';
    }

    /**
     * Get the name of the cheapest text model.
     */
    public function cheapestTextModel(): string
    {
        return $this->config['models']['text']['cheapest'] ?? 'gpt-6-luna';
    }

    /**
     * Get the name of the smartest text model.
     */
    public function smartestTextModel(): string
    {
        return $this->config['models']['text']['smartest'] ?? 'gpt-6.2-astra';
    }
}
