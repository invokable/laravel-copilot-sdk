<?php

declare(strict_types=1);

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Enums\ServiceTier;
use Revolution\Copilot\Types\Rpc\ModelSetServiceTierRequest;
use Revolution\Copilot\Types\Rpc\ModelSetServiceTierResult;
use Revolution\Copilot\Types\Rpc\ServiceTierOptions;

describe('ServiceTierOptions', function () {
    it('round trips known and unknown tiers and optional numeric timeouts', function (array $data, ServiceTier|string $tier) {
        $options = ServiceTierOptions::fromArray($data);

        expect($options)->toBeInstanceOf(Arrayable::class)
            ->and($options->tier)->toBe($tier)
            ->and($options->toArray())->toBe($data);
    })->with([
        [['tier' => 'default'], ServiceTier::DEFAULT],
        [['tier' => 'flex', 'timeoutSeconds' => 0], ServiceTier::FLEX],
        [['tier' => 'flex', 'timeoutSeconds' => 2.5], ServiceTier::FLEX],
        [['tier' => 'future-tier'], 'future-tier'],
    ]);

    it('requires a tier', function () {
        ServiceTierOptions::fromArray([]);
    })->throws(InvalidArgumentException::class);
});

describe('ModelSetServiceTier request and result', function () {
    it('round trips nested options', function (string $class) {
        $data = ['serviceTier' => ['tier' => 'future-tier', 'timeoutSeconds' => 30]];
        $object = $class::fromArray($data);

        expect($object)->toBeInstanceOf(Arrayable::class)
            ->and($object->serviceTier)->toBeInstanceOf(ServiceTierOptions::class)
            ->and($object->toArray())->toBe($data);
    })->with([ModelSetServiceTierRequest::class, ModelSetServiceTierResult::class]);

    it('requires service tier options', function (string $class, array $data) {
        $class::fromArray($data);
    })->with([
        [ModelSetServiceTierRequest::class, []],
        [ModelSetServiceTierResult::class, []],
        [ModelSetServiceTierRequest::class, ['serviceTier' => []]],
        [ModelSetServiceTierResult::class, ['serviceTier' => []]],
    ])->throws(InvalidArgumentException::class);
});
