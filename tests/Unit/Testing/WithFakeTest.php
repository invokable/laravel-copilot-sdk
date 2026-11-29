<?php

declare(strict_types=1);

use Revolution\Copilot\CopilotManager;
use Revolution\Copilot\Testing\ResponseSequence;
use Revolution\Copilot\Types\SessionEvent;

describe('CopilotManager fake helpers', function () {
    it('sets and clears fake responses', function () {
        $manager = new CopilotManager;

        expect($manager->isFake())->toBeFalse();

        $manager->fake('Hello');

        expect($manager->isFake())->toBeTrue()
            ->and($manager->run('Hi')?->data['content'])->toBe('Hello');

        $manager->fake(false);

        expect($manager->isFake())->toBeFalse();
    });

    it('configures stray request prevention and allowed method patterns', function () {
        $manager = new CopilotManager;

        expect($manager->preventingStrayRequests())->toBeFalse()
            ->and($manager->isAllowedMethod('anything'))->toBeTrue();

        $manager->preventStrayRequests(['ping', 'status.*']);

        expect($manager->preventingStrayRequests())->toBeTrue()
            ->and($manager->isAllowedMethod('ping'))->toBeTrue()
            ->and($manager->isAllowedMethod('status.get'))->toBeTrue()
            ->and($manager->isAllowedMethod('connect'))->toBeFalse();

        $manager->preventStrayRequests(false);

        expect($manager->preventingStrayRequests())->toBeFalse()
            ->and($manager->isAllowedMethod('connect'))->toBeTrue();
    });

    it('creates response and response sequence helpers', function () {
        $manager = new CopilotManager;

        expect($manager->response('Hello'))->toBeInstanceOf(SessionEvent::class)
            ->and($manager->sequence())->toBeInstanceOf(ResponseSequence::class);
    });

    it('asserts and returns recorded prompts', function () {
        $manager = new CopilotManager;
        $manager->fake('response');
        $manager->run('What is 1 + 1?');
        $manager->run('Summarize this');

        expect($manager->assertPrompt('What is *'))->toBe($manager)
            ->and($manager->assertNotPrompt('Goodbye'))->toBe($manager)
            ->and($manager->assertPromptCount(2))->toBe($manager)
            ->and($manager->recorded())->toHaveCount(2);
    });

    it('asserts when no prompt was sent', function () {
        $manager = new CopilotManager;
        $manager->fake('response');

        expect($manager->assertNothingSent())->toBe($manager)
            ->and($manager->recorded())->toBe([]);
    });
});
