<?php

declare(strict_types=1);

use Revolution\Copilot\Client;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Process\ProcessManager;
use Revolution\Copilot\Protocol;
use Revolution\Copilot\Transport\StdioTransport;
use Revolution\Copilot\Types\Rpc\SessionHandoffConfirmRequest;
use Revolution\Copilot\Types\Rpc\SessionHandoffConfirmResult;
use Revolution\Copilot\Types\Rpc\SessionHandoffProgressRequest;

describe('session handoff callbacks', function () {
    it('validates the option and its callbacks', function () {
        expect(fn () => new Client(['sessionHandoff' => 'invalid']))->toThrow(InvalidArgumentException::class, 'sessionHandoff');
        expect(fn () => new Client(['session_handoff' => ['progress' => false]]))->toThrow(InvalidArgumentException::class, 'progress');
        expect(fn () => new Client(['sessionHandoff' => ['confirm' => null]]))->toThrow(InvalidArgumentException::class, 'confirm');
    });

    it('dispatches typed progress notifications and isolates failures', function () {
        $received = [];
        $result = startClientWithSessionHandoff(['session_handoff' => [
            'progress' => function (SessionHandoffProgressRequest $request) use (&$received): void {
                $received[] = $request->toArray();
                throw new RuntimeException('progress failed');
            },
        ]]);
        $payload = ['callbackId' => 'id', 'update' => ['step' => 'download', 'status' => 'running']];
        ($result['notification'])('sessionHandoff.progress', $payload);
        ($result['notification'])('sessionHandoff.progress', $payload);

        expect($received)->toBe([$payload, $payload])
            ->and($result['handlers'])->not->toHaveKey('sessionHandoff.confirm');

        $unconfigured = startClientWithSessionHandoff([]);
        ($unconfigured['notification'])('sessionHandoff.progress', $payload);
        expect($unconfigured['handlers'])->not->toHaveKey('sessionHandoff.confirm');
    });

    it('dispatches confirmation requests and validates results', function () {
        $received = null;
        $response = true;
        $result = startClientWithSessionHandoff(['sessionHandoff' => [
            'confirm' => function (SessionHandoffConfirmRequest $request) use (&$received, &$response): mixed {
                $received = $request->toArray();

                return $response;
            },
        ]]);
        $confirm = $result['handlers']['sessionHandoff.confirm'];
        $payload = ['callbackId' => 'id', 'localRepo' => 'local/repo', 'remoteRepo' => 'remote/repo'];

        expect($confirm($payload))->toBe(['confirmed' => true])->and($received)->toBe($payload);
        $response = new SessionHandoffConfirmResult(false);
        expect($confirm($payload))->toBe(['confirmed' => false]);
        $response = ['confirmed' => true, 'extra' => 'ignored'];
        expect($confirm($payload))->toBe(['confirmed' => true]);
        foreach ([null, [], ['confirmed' => 'yes'], 1] as $invalid) {
            $response = $invalid;
            expect(fn () => $confirm($payload))->toThrow(UnexpectedValueException::class);
        }
    });

    it('processes reentrant progress notifications in arrival order', function () {
        $events = [];
        $notification = null;
        $result = startClientWithSessionHandoff(['sessionHandoff' => [
            'progress' => function (SessionHandoffProgressRequest $request) use (&$events, &$notification): void {
                $events[] = 'start-'.$request->callbackId;
                if ($request->callbackId === 'first') {
                    $notification('sessionHandoff.progress', [
                        'callbackId' => 'second',
                        'update' => ['step' => 'copy', 'status' => 'running'],
                    ]);
                }
                $events[] = 'end-'.$request->callbackId;
            },
        ]]);
        $notification = $result['notification'];
        $notification('sessionHandoff.progress', [
            'callbackId' => 'first',
            'update' => ['step' => 'copy', 'status' => 'running'],
        ]);

        expect($events)->toBe(['start-first', 'end-first', 'start-second', 'end-second']);
    });

    it('round trips the callback payload types', function () {
        $progress = ['callbackId' => 'id', 'update' => ['step' => 'copy', 'status' => 'done', 'message' => 'ok']];
        $confirm = ['callbackId' => 'id', 'localRepo' => 'a/b', 'remoteRepo' => 'c/d'];
        expect(SessionHandoffProgressRequest::fromArray($progress)->toArray())->toBe($progress)
            ->and(SessionHandoffConfirmRequest::fromArray($confirm)->toArray())->toBe($confirm)
            ->and(SessionHandoffConfirmResult::fromArray(['confirmed' => false])->toArray())->toBe(['confirmed' => false]);
    });
});

function startClientWithSessionHandoff(array $options): array
{
    $handlers = [];
    $notification = null;
    $processManager = Mockery::mock(ProcessManager::class);
    $processManager->shouldReceive('start')->once();
    $processManager->shouldReceive('getStdioTransport')->once()->andReturn(Mockery::mock(StdioTransport::class));
    $rpc = Mockery::mock(JsonRpcClient::class);
    $rpc->shouldReceive('start')->once();
    $rpc->shouldReceive('setNotificationHandler')->once()->andReturnUsing(function (Closure $handler) use (&$notification): void {
        $notification = $handler;
    });
    $rpc->shouldReceive('setRequestHandler')->andReturnUsing(function (string $method, Closure $handler) use (&$handlers): void {
        $handlers[$method] = $handler;
    });
    $rpc->shouldReceive('request')->andReturnUsing(fn (string $method): array => $method === 'connect' ? ['protocolVersion' => Protocol::version()] : []);
    app()->bind(ProcessManager::class, fn () => $processManager);
    app()->bind(JsonRpcClient::class, fn () => $rpc);
    (new Client($options))->start();

    return ['handlers' => $handlers, 'notification' => $notification];
}
