<?php

declare(strict_types=1);

use Revolution\Copilot\JsonRpc\JsonRpcClient;
use Revolution\Copilot\Rpc\PendingServerInstructions;
use Revolution\Copilot\Types\Rpc\InstructionDiscoveryPathList;
use Revolution\Copilot\Types\Rpc\InstructionsGetDiscoveryPathsRequest;
use Revolution\Copilot\Types\Rpc\ServerInstructionSourceList;

describe('PendingServerInstructions', function () {
    it('calls instructions.discover and returns ServerInstructionSourceList', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('instructions.discover', Mockery::type('array'))
            ->andReturn(['sources' => []]);

        $pending = new PendingServerInstructions($client);
        $result = $pending->discover();

        expect($result)->toBeInstanceOf(ServerInstructionSourceList::class);
    });

    it('calls instructions.getDiscoveryPaths and returns InstructionDiscoveryPathList', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with(
                'instructions.getDiscoveryPaths',
                Mockery::type('array'),
            )
            ->andReturn(['paths' => []]);

        $pending = new PendingServerInstructions($client);
        $result = $pending->getDiscoveryPaths();

        expect($result)->toBeInstanceOf(InstructionDiscoveryPathList::class);
    });

    it('accepts InstructionsGetDiscoveryPathsRequest object', function () {
        $client = Mockery::mock(JsonRpcClient::class);
        $client->shouldReceive('request')
            ->once()
            ->with('instructions.getDiscoveryPaths', Mockery::type('array'))
            ->andReturn(['paths' => []]);

        $pending = new PendingServerInstructions($client);
        $req = new InstructionsGetDiscoveryPathsRequest(excludeHostInstructions: true);
        $result = $pending->getDiscoveryPaths($req);

        expect($result)->toBeInstanceOf(InstructionDiscoveryPathList::class);
    });
});
