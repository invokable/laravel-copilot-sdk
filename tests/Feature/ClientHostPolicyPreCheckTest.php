<?php

declare(strict_types=1);

use Revolution\Copilot\Client;
use Revolution\Copilot\Enums\HostPolicyPreCheckDecision;
use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Process\ProcessManager;
use Revolution\Copilot\Protocol;
use Revolution\Copilot\Support\CancellationToken;
use Revolution\Copilot\Support\PermissionHandler;
use Revolution\Copilot\Transport\StdioTransport;
use Revolution\Copilot\Types\HostPolicyPreCheckOptions;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\Rpc\HostPolicyPreCheckRequest;
use Revolution\Copilot\Types\Rpc\HostPolicyPreCheckResult;
use Revolution\Copilot\Types\SessionConfig;

function hostPolicyTestClient(array &$handlers, array &$requests, array|Throwable $capabilities, ?Closure $duringRequest = null): Client
{
    $process = Mockery::mock(ProcessManager::class);
    $process->shouldReceive('start')->once();
    $process->shouldReceive('getStdioTransport')->andReturn(Mockery::mock(StdioTransport::class));
    $process->shouldReceive('stop')->zeroOrMoreTimes();

    $rpc = Mockery::mock(JsonRpcClient::class);
    $rpc->shouldReceive('start')->once();
    $rpc->shouldReceive('stop')->zeroOrMoreTimes();
    $rpc->shouldReceive('setNotificationHandler')->once();
    $rpc->shouldReceive('setRequestHandler')->andReturnUsing(
        function (string $method, Closure $handler) use (&$handlers): void {
            $handlers[$method] = $handler;
        },
    );
    $rpc->shouldReceive('request')->andReturnUsing(
        function (string $method, array $params) use (&$requests, $capabilities, $duringRequest): array {
            $requests[$method][] = $params;

            if ($duringRequest !== null) {
                $duringRequest($method, $params);
            }

            if ($method === 'session.permissions.getCapabilities') {
                if ($capabilities instanceof Throwable) {
                    throw $capabilities;
                }

                return $capabilities + ['assistedApproval' => false, 'bypassPermissions' => false];
            }

            return match ($method) {
                'connect' => ['version' => '', 'protocolVersion' => Protocol::version()],
                'session.create', 'session.resume' => ['sessionId' => $params['sessionId']],
                'session.permissions.configure' => ['success' => true],
                'session.detach' => ['success' => true],
                default => [],
            };
        },
    );
    app()->bind(ProcessManager::class, fn () => $process);
    app()->bind(JsonRpcClient::class, fn () => $rpc);

    return tap(new Client)->start();
}

describe('host policy pre-check', function () {
    it('configures and routes callbacks for created and resumed sessions', function (bool $typed) {
        $handlers = $requests = [];
        $client = hostPolicyTestClient($handlers, $requests, ['hostPolicyPreCheck' => true]);
        $seen = [];
        $callback = function (HostPolicyPreCheckRequest $request, array $options) use (&$seen): HostPolicyPreCheckResult {
            $seen[] = [$request->sessionId, $options['signal']];

            return new HostPolicyPreCheckResult(
                decision: $request->sessionId === 'created' ? HostPolicyPreCheckDecision::Approve : HostPolicyPreCheckDecision::Defer,
                policyRevision: $request->policyRevision,
            );
        };
        $options = new HostPolicyPreCheckOptions(policyRevision: 7, onRequest: $callback);
        $permission = PermissionHandler::approveAll();
        $client->createSession($typed
            ? new SessionConfig(sessionId: 'created', onPermissionRequest: $permission, hostPolicyPreCheck: $options)
            : ['sessionId' => 'created', 'onPermissionRequest' => $permission, 'hostPolicyPreCheck' => $options->toArray()]);
        $client->resumeSession('resumed', $typed
            ? new ResumeSessionConfig(onPermissionRequest: $permission, hostPolicyPreCheck: $options)
            : ['onPermissionRequest' => $permission, 'hostPolicyPreCheck' => $options->toArray()]);

        expect($requests['session.permissions.getCapabilities'])->toBe([
            ['sessionId' => 'created'], ['sessionId' => 'resumed'],
        ])->and($requests['session.permissions.configure'])->toBe([
            ['hostPolicyPreCheck' => ['enabled' => true, 'policyRevision' => 7], 'sessionId' => 'created'],
            ['hostPolicyPreCheck' => ['enabled' => true, 'policyRevision' => 7], 'sessionId' => 'resumed'],
        ])->and($requests['session.create'][0])->not->toHaveKey('hostPolicyPreCheck')
            ->and($requests['session.resume'][0])->not->toHaveKey('hostPolicyPreCheck');

        $token = new CancellationToken;
        foreach (['created' => 'approve', 'resumed' => 'defer'] as $id => $decision) {
            $response = $handlers['hostPolicy.preCheck']([
                'sessionId' => $id,
                'requestId' => 'request-1',
                'permissionRequest' => ['kind' => 'read'],
                'promptRequest' => ['kind' => 'read'],
                'policyRevision' => 7,
            ], $token);
            expect($response)->toBe(['decision' => $decision, 'policyRevision' => 7]);
        }
        expect($seen)->toBe([['created', $token], ['resumed', $token]]);
    })->with([true, false]);

    it('skips configuration when the capability is unavailable', function (array|Throwable $capabilities) {
        $handlers = $requests = [];
        $client = hostPolicyTestClient($handlers, $requests, $capabilities);
        $options = ['policyRevision' => 1, 'onRequest' => fn () => ['decision' => 'defer', 'policyRevision' => 1]];
        $permission = PermissionHandler::approveAll();
        $client->createSession(['sessionId' => 'created', 'onPermissionRequest' => $permission, 'hostPolicyPreCheck' => $options]);
        $client->resumeSession('resumed', ['onPermissionRequest' => $permission, 'hostPolicyPreCheck' => $options]);

        expect($requests['session.permissions.getCapabilities'])->toHaveCount(2)
            ->and($requests)->not->toHaveKey('session.permissions.configure');
    })->with([[[]], [['hostPolicyPreCheck' => false]], [new JsonRpcException(-32601, 'Method not found')]]);

    it('does not request capabilities when no pre-check is configured', function () {
        $handlers = $requests = [];
        $client = hostPolicyTestClient($handlers, $requests, []);
        $client->createSession(['sessionId' => 'created', 'onPermissionRequest' => PermissionHandler::approveAll()]);
        $client->resumeSession('resumed', ['onPermissionRequest' => PermissionHandler::approveAll()]);

        expect($requests)->not->toHaveKey('session.permissions.getCapabilities');
    });

    it('fails for missing owners or handlers and propagates cancellation', function () {
        $handlers = $requests = [];
        $client = hostPolicyTestClient($handlers, $requests, []);
        $client->createSession(['sessionId' => 'created', 'onPermissionRequest' => PermissionHandler::approveAll()]);
        $params = ['sessionId' => 'missing', 'requestId' => 'r', 'permissionRequest' => [], 'promptRequest' => [], 'policyRevision' => 1];
        expect(fn () => $handlers['hostPolicy.preCheck']($params, new CancellationToken))->toThrow(RuntimeException::class, 'Session not found');
        $params['sessionId'] = 'created';
        expect(fn () => $handlers['hostPolicy.preCheck']($params, new CancellationToken))->toThrow(RuntimeException::class, 'Host policy pre-check owner is unavailable');

        $client->resumeSession('resumed', [
            'onPermissionRequest' => PermissionHandler::approveAll(),
            'hostPolicyPreCheck' => ['policyRevision' => 1, 'onRequest' => function ($request, $options): array {
                $options['signal']->cancel();

                return ['decision' => 'approve', 'policyRevision' => 1];
            }],
        ]);
        $params['sessionId'] = 'resumed';
        expect(fn () => $handlers['hostPolicy.preCheck']($params, new CancellationToken))
            ->toThrow(JsonRpcException::class, 'cancelled');
    });

    it('cancels an in-flight pre-check when its session disconnects', function () {
        $handlers = $requests = [];
        $client = hostPolicyTestClient($handlers, $requests, []);
        $session = $client->createSession([
            'sessionId' => 'created',
            'onPermissionRequest' => PermissionHandler::approveAll(),
            'hostPolicyPreCheck' => ['policyRevision' => 1, 'onRequest' => function ($request, $options): array {
                Fiber::suspend($options['signal']);

                return ['decision' => 'approve', 'policyRevision' => 1];
            }],
        ]);
        $token = new CancellationToken;
        $fiber = new Fiber(fn () => $handlers['hostPolicy.preCheck']([
            'sessionId' => 'created', 'requestId' => 'r', 'permissionRequest' => [],
            'promptRequest' => [], 'policyRevision' => 1,
        ], $token));

        expect($fiber->start())->toBe($token);
        $session->disconnect();
        expect($token->isCancellationRequested())->toBeTrue()
            ->and(fn () => $fiber->resume())->toThrow(JsonRpcException::class, 'cancelled');
    });

    it('does not swallow other capability errors', function () {
        $handlers = $requests = [];
        $client = hostPolicyTestClient($handlers, $requests, new JsonRpcException(-32603, 'Runtime error'));

        expect(fn () => $client->createSession([
            'sessionId' => 'created',
            'onPermissionRequest' => PermissionHandler::approveAll(),
            'hostPolicyPreCheck' => ['policyRevision' => 1, 'onRequest' => fn () => []],
        ]))->toThrow(JsonRpcException::class, 'Runtime error');
    });

    it('routes old and new revisions to their owners while resuming', function () {
        $handlers = $requests = $duringResume = [];
        $invoke = function (int $revision) use (&$handlers): array {
            return $handlers['hostPolicy.preCheck']([
                'sessionId' => 'resident', 'requestId' => 'r',
                'permissionRequest' => [], 'promptRequest' => [], 'policyRevision' => $revision,
            ], new CancellationToken);
        };
        $client = hostPolicyTestClient($handlers, $requests, ['hostPolicyPreCheck' => true],
            function (string $method, array $params) use (&$duringResume, $invoke): void {
                if ($method === 'session.resume' || ($method === 'session.permissions.configure' && $params['hostPolicyPreCheck']['policyRevision'] === 2)) {
                    $duringResume[] = [$invoke(1), $invoke(2)];
                }
            },
        );
        $permission = PermissionHandler::approveAll();
        $client->createSession([
            'sessionId' => 'resident',
            'onPermissionRequest' => $permission,
            'hostPolicyPreCheck' => ['policyRevision' => 1, 'onRequest' => fn () => ['decision' => 'approve', 'policyRevision' => 1]],
        ]);
        $client->resumeSession('resident', [
            'onPermissionRequest' => $permission,
            'hostPolicyPreCheck' => ['policyRevision' => 2, 'onRequest' => fn () => ['decision' => 'defer', 'policyRevision' => 2]],
        ]);

        $pair = [['decision' => 'approve', 'policyRevision' => 1], ['decision' => 'defer', 'policyRevision' => 2]];
        expect($duringResume)->toBe([$pair, $pair])
            ->and($invoke(1))->toBe(['decision' => 'defer', 'policyRevision' => 2]);
    });

    it('retains the resident handler during a resume without a replacement', function () {
        $handlers = $requests = [];
        $duringResume = null;
        $params = ['sessionId' => 'resident', 'requestId' => 'r', 'permissionRequest' => [], 'promptRequest' => [], 'policyRevision' => 1];
        $client = hostPolicyTestClient($handlers, $requests, [],
            function (string $method) use (&$handlers, &$duringResume, $params): void {
                if ($method === 'session.resume') {
                    $duringResume = $handlers['hostPolicy.preCheck']($params, new CancellationToken);
                }
            },
        );
        $permission = PermissionHandler::approveAll();
        $client->createSession([
            'sessionId' => 'resident', 'onPermissionRequest' => $permission,
            'hostPolicyPreCheck' => ['policyRevision' => 1, 'onRequest' => fn () => ['decision' => 'approve', 'policyRevision' => 1]],
        ]);
        $client->resumeSession('resident', ['onPermissionRequest' => $permission]);

        expect($duringResume)->toBe(['decision' => 'approve', 'policyRevision' => 1])
            ->and(fn () => $handlers['hostPolicy.preCheck']($params, new CancellationToken))
            ->toThrow(RuntimeException::class, 'Host policy pre-check owner is unavailable');
    });
});
