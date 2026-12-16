<?php

declare(strict_types=1);

use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Testing\CopilotFake;
use Revolution\Copilot\Testing\ResponseSequence;

describe('CopilotFake', function () {
    it('repeats a default empty response when configured with null', function () {
        $fake = (new CopilotFake)->fake(null);

        expect($fake->run('First')?->content())->toBe('')
            ->and($fake->run('Second')?->content())->toBe('');
    });

    it('normalizes event and string responses into repeatable sequences', function () {
        $event = ResponseSequence::responseFromContent('Event');
        $fake = (new CopilotFake)->fake(['*' => $event]);

        expect($fake->run('First'))->toBe($event)
            ->and($fake->run('Second'))->toBe($event);

        $fake->fake(['*' => 'String']);

        expect($fake->run('Third')?->content())->toBe('String')
            ->and($fake->run('Fourth')?->content())->toBe('String');
    });

    it('preserves sequence exhaustion and clears configured responses', function () {
        $fake = (new CopilotFake)->fake([
            '*' => (new ResponseSequence)->push(ResponseSequence::responseFromContent('Once')),
        ]);

        expect($fake->run('First')?->content())->toBe('Once')
            ->and($fake->run('Second'))->toBeNull();

        $fake->fake('Replacement')->fake(false);

        expect($fake->run('After clearing'))->toBeNull();
    });

    it('streams responses and records prompts after consumption', function () {
        $fake = (new CopilotFake)->fake('Streamed');
        $stream = $fake->stream(fn (CopilotSession $session) => $session->sendAndStream('Hello', source: 'test'));

        expect($fake->recorded)->toBe([]);

        $responses = iterator_to_array($stream);

        expect($responses)->toHaveCount(1)
            ->and($responses[0]->content())->toBe('Streamed')
            ->and($fake->recorded)->toBe([[
                'prompt' => 'Hello',
                'attachments' => null,
                'mode' => null,
                'agentMode' => null,
                'source' => 'test',
            ]]);
    });

    it('creates sessions with unique identifiers and shared response sequence', function () {
        $fake = (new CopilotFake)->fake([
            '*' => (new ResponseSequence)
                ->push(ResponseSequence::responseFromContent('First'))
                ->push(ResponseSequence::responseFromContent('Second')),
        ]);
        $first = $fake->createSession();
        $second = $fake->createSession();

        expect($first->id())->toBe('fake-session-1')
            ->and($second->id())->toBe('fake-session-2')
            ->and($first->sendAndWait('One')?->content())->toBe('First')
            ->and($second->sendAndWait('Two')?->content())->toBe('Second');
    });

    it('matches wildcard patterns with optional case sensitivity', function () {
        $fake = new CopilotFake;

        expect($fake->matchesPattern('Hello World', 'hello *'))->toBeTrue()
            ->and($fake->matchesPattern('Hello World', 'hello *', false))->toBeFalse()
            ->and($fake->matchesPattern('Goodbye', 'hello *'))->toBeFalse();
    });
});
