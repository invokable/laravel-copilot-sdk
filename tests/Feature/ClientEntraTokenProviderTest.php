<?php

declare(strict_types=1);

use Revolt\EventLoop;
use Revolution\Copilot\Client;
use Revolution\Copilot\Contracts\Transport;
use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\JsonRpc\JsonRpcMessage;
use Revolution\Copilot\Process\ProcessManager;
use Revolution\Copilot\Protocol;
use Revolution\Copilot\Support\CancellationToken;
use Revolution\Copilot\Transport\StdioTransport;
use Revolution\Copilot\Types\EntraAuthConfig;
use Revolution\Copilot\Types\Rpc\EntraTokenAcquireRequest;
use Revolution\Copilot\Types\Rpc\EntraTokenAcquireResult;

describe('Client Entra token provider', function () {
    it('sends the registration and opt-in without the callback', function () {
        $provider = fn () => ['kind' => 'unavailable'];
        $result = startClientWithEntraProvider(new EntraAuthConfig('app', 'mats', 'oneauth', $provider));

        expect($result['params']['entra'])->toBe([
            'clientId' => 'app', 'matsAppName' => 'mats', 'oneAuthApplicationId' => 'oneauth',
        ])->and($result['params']['entraTokenProvider'])->toBeTrue()
            ->and($result['handler'])->toBeInstanceOf(Closure::class);
    });

    it('omits the opt-in and handler when no provider is configured', function () {
        $result = startClientWithEntraProvider(['clientId' => 'app']);

        expect($result['params'])->not->toHaveKey('entraTokenProvider')
            ->and($result['handler'])->toBeNull();
    });

    it('requires explicit runtime acknowledgement', function (mixed $ack) {
        expect(fn () => startClientWithEntraProvider(
            ['clientId' => 'app', 'tokenProvider' => fn () => ['kind' => 'unavailable']],
            $ack,
        ))->toThrow(RuntimeException::class, 'This runtime does not support host-owned Entra token providers.');
    })->with([null, false, 'true', 1]);

    it('passes identity and token requests and cancellation to the provider', function (array $request, array $response, bool $typed) {
        $received = null;
        $result = startClientWithEntraProvider([
            'clientId' => 'app',
            'tokenProvider' => function (EntraTokenAcquireRequest $request, CancellationToken $token) use (&$received, $response, $typed) {
                $received = [$request, $token];

                return $typed ? EntraTokenAcquireResult::fromArray($response) : $response;
            },
        ]);
        $token = new CancellationToken;

        expect(($result['handler'])(['request' => $request], $token))->toEqual($response)
            ->and($received[0]->toArray())->toBe($request)
            ->and($received[1])->toBe($token);
    })->with([
        [['kind' => 'identity', 'clientId' => 'app', 'reason' => 'signIn'], ['kind' => 'identity', 'accountId' => 'account', 'tenantId' => 'tenant', 'username' => 'user'], true],
        [['kind' => 'token', 'clientId' => 'app', 'reason' => 'renewal', 'accountId' => 'account', 'scopes' => ['scope'], 'audience' => 'resource', 'tenant' => 'tenant', 'skipCachedAccessToken' => false], ['kind' => 'token', 'accountId' => 'account', 'accessToken' => 'example'], false],
        [['kind' => 'identity', 'clientId' => 'app', 'reason' => 'renewal', 'accountId' => 'account'], ['kind' => 'cancelled'], true],
        [['kind' => 'identity', 'clientId' => 'app', 'reason' => 'forceInteractive'], ['kind' => 'unavailable'], true],
    ]);

    it('sanitizes exceptions and rejects null results', function (Closure $provider) {
        $result = startClientWithEntraProvider(['clientId' => 'app', 'tokenProvider' => $provider]);
        $request = ['request' => ['kind' => 'identity', 'clientId' => 'app', 'reason' => 'signIn']];

        expect(fn () => ($result['handler'])($request, new CancellationToken))
            ->toThrow(RuntimeException::class, 'Entra token provider failed');
    })->with([
        fn () => null,
        fn () => throw new RuntimeException('sensitive detail'),
        fn () => throw new JsonRpcException(-32001, 'sensitive detail'),
    ]);

    it('gives cancellation precedence over provider errors and results', function () {
        $result = startClientWithEntraProvider([
            'clientId' => 'app',
            'tokenProvider' => function (EntraTokenAcquireRequest $request, CancellationToken $token) {
                $token->cancel();
                throw new RuntimeException('sensitive detail');
            },
        ]);

        try {
            ($result['handler'])(['request' => ['kind' => 'identity', 'clientId' => 'app', 'reason' => 'signIn']], new CancellationToken);
            test()->fail('Expected cancellation');
        } catch (JsonRpcException $exception) {
            expect($exception->code)->toBe(-32800)
                ->and($exception->getMessage())->toContain('Entra token acquisition cancelled')
                ->not->toContain('sensitive detail');
        }
    });

    it('sends sanitized JSON-RPC errors on the wire', function (bool $cancelled) {
        $result = startClientWithEntraProvider([
            'clientId' => 'app',
            'tokenProvider' => function (EntraTokenAcquireRequest $request, CancellationToken $token) use ($cancelled) {
                if ($cancelled) {
                    $token->cancel();
                }

                throw new RuntimeException('sensitive detail');
            },
        ]);
        $onReceive = null;
        $sent = null;
        $transport = Mockery::mock(Transport::class);
        $transport->shouldReceive('onReceive')->once()->andReturnUsing(function (Closure $handler) use (&$onReceive): void {
            $onReceive = $handler;
        });
        $transport->shouldReceive('start')->once();
        $transport->shouldReceive('send')->once()->andReturnUsing(function (string $message) use (&$sent): void {
            $sent = $message;
        });
        $rpc = new JsonRpcClient($transport);
        $rpc->setRequestHandler('entraToken.getToken', $result['handler']);
        $rpc->start();
        $onReceive(JsonRpcMessage::request('request-id', 'entraToken.getToken', [
            'request' => ['kind' => 'identity', 'clientId' => 'app', 'reason' => 'signIn'],
        ])->toJson());

        $response = json_decode(substr($sent, strpos($sent, "\r\n\r\n") + 4), true);
        expect($response['error'])->toBe([
            'code' => $cancelled ? -32800 : -32603,
            'message' => $cancelled ? 'Entra token acquisition cancelled' : 'Entra token provider failed',
            'data' => null,
        ]);
    })->with([false, true]);

    it('signals a suspended provider when the request or connection ends', function (bool $closeConnection) {
        $observedCancellation = false;
        $result = startClientWithEntraProvider([
            'clientId' => 'app',
            'tokenProvider' => function (EntraTokenAcquireRequest $request, CancellationToken $token) use (&$observedCancellation) {
                $suspension = EventLoop::getSuspension();
                $token->onCancellationRequested(function () use ($token, $suspension, &$observedCancellation): void {
                    $observedCancellation = $token->isCancellationRequested();
                    $suspension->resume();
                });
                $suspension->suspend();

                return ['kind' => 'unavailable'];
            },
        ]);
        $onReceive = null;
        $sent = [];
        $transport = Mockery::mock(Transport::class);
        $transport->shouldReceive('onReceive')->once()->andReturnUsing(function (Closure $handler) use (&$onReceive): void {
            $onReceive = $handler;
        });
        $transport->shouldReceive('start')->once();
        $transport->shouldReceive('stop')->zeroOrMoreTimes();
        $transport->shouldReceive('send')->zeroOrMoreTimes()->andReturnUsing(function (string $message) use (&$sent): void {
            $sent[] = $message;
        });
        $rpc = new JsonRpcClient($transport);
        $rpc->setRequestHandler('entraToken.getToken', $result['handler']);
        $rpc->start();
        $onReceive(JsonRpcMessage::request('request-id', 'entraToken.getToken', [
            'request' => ['kind' => 'identity', 'clientId' => 'app', 'reason' => 'signIn'],
        ])->toJson());
        EventLoop::queue(function () use ($closeConnection, $rpc, &$onReceive): void {
            if ($closeConnection) {
                $rpc->stop();
            } else {
                $onReceive(JsonRpcMessage::notification('$/cancelRequest', ['id' => 'request-id'])->toJson());
            }
        });
        EventLoop::run();

        expect($observedCancellation)->toBeTrue();
        if ($closeConnection) {
            expect($sent)->toBeEmpty();
        } else {
            $response = json_decode(substr($sent[0], strpos($sent[0], "\r\n\r\n") + 4), true);
            expect($response['error']['code'])->toBe(-32800)
                ->and($response['error']['message'])->toBe('Entra token acquisition cancelled');
        }
    })->with([false, true]);
});

function startClientWithEntraProvider(EntraAuthConfig|array $entra, mixed $ack = true): array
{
    $handler = null;
    $params = [];
    $provider = $entra instanceof EntraAuthConfig ? $entra->tokenProvider : ($entra['tokenProvider'] ?? null);
    $process = Mockery::mock(ProcessManager::class);
    $process->shouldReceive('start')->once();
    $process->shouldReceive('getStdioTransport')->once()->andReturn(Mockery::mock(StdioTransport::class));
    $process->shouldReceive('stop')->zeroOrMoreTimes();
    $rpc = Mockery::mock(JsonRpcClient::class);
    $rpc->shouldReceive('start')->once();
    $rpc->shouldReceive('stop')->zeroOrMoreTimes();
    $rpc->shouldReceive('setNotificationHandler')->once();
    $rpc->shouldReceive('setRequestHandler')->times(35 + (int) ($provider !== null))
        ->andReturnUsing(function (string $method, Closure $callback) use (&$handler): void {
            if ($method === 'entraToken.getToken') {
                $handler = $callback;
            }
        });
    $rpc->shouldReceive('request')->andReturnUsing(function (string $method, array $arguments) use (&$params, $ack): array {
        if ($method === 'connect') {
            $params = $arguments;

            return ['protocolVersion' => Protocol::version(), 'entraTokenProvider' => $ack];
        }

        return [];
    });
    app()->bind(ProcessManager::class, fn () => $process);
    app()->bind(JsonRpcClient::class, fn () => $rpc);
    (new Client(['entra' => $entra]))->start();

    return ['handler' => $handler, 'params' => $params];
}
