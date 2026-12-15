<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\TargetProvider;
use Revolution\Copilot\Types\Rpc\AuthenticatedAuthorityGrant;
use Revolution\Copilot\Types\Rpc\AuthenticatedAuthorityUpdate;
use Revolution\Copilot\Types\Rpc\BoundTargets;
use Revolution\Copilot\Types\Rpc\BoundTargetsUpdate;
use Revolution\Copilot\Types\Rpc\PermissionsConfigureAssistedApprovalContext;
use Revolution\Copilot\Types\Rpc\PermissionsConfigureParams;
use Revolution\Copilot\Types\Rpc\PullRequestTarget;
use Revolution\Copilot\Types\Rpc\RepositoryTarget;

describe('Assisted permissions types', function () {
    it('round trips context including a null clear', function (mixed $value) {
        $data = ['source' => 'host', 'value' => $value];

        expect(PermissionsConfigureAssistedApprovalContext::fromArray($data)->toArray())->toBe($data);
    })->with([[null], [['ticket' => '123']], [false]]);

    it('round trips authority grants and revocations', function () {
        $grant = [
            'source' => 'host',
            'grantId' => 'grant-1',
            'expiresAt' => '2030-01-01T00:00:00Z',
            'statements' => ['Review changes'],
            'scope' => ['repository' => 'owner/repo'],
        ];
        $withMessages = [...$grant, 'userMessages' => []];
        $update = ['revision' => 1, 'source' => 'host', 'grant' => $withMessages];
        $revoke = ['revision' => 2, 'source' => 'host', 'grant' => null];

        expect(AuthenticatedAuthorityGrant::fromArray($grant)->toArray())->toBe($grant)
            ->and(AuthenticatedAuthorityGrant::fromArray($withMessages)->toArray())->toBe($withMessages)
            ->and(AuthenticatedAuthorityUpdate::fromArray($update)->toArray())->toBe($update)
            ->and(AuthenticatedAuthorityUpdate::fromArray($revoke)->toArray())->toBe($revoke)
            ->and((new AuthenticatedAuthorityGrant('host', 'g', 'expiry', [], null))->toArray()['scope'])->toBeNull();
    });

    it('round trips target types and optional fields', function (TargetProvider $provider) {
        $repository = ['provider' => $provider->value, 'host' => 'example.com', 'fullName' => 'owner/repo'];
        $pullRequest = ['repository' => $repository, 'number' => 42];
        $targets = ['pullRequest' => $pullRequest];
        $withUrls = [
            'repository' => [...$repository, 'url' => 'https://example.com/owner/repo'],
            'number' => 42,
            'url' => 'https://example.com/owner/repo/pull/42',
        ];

        expect(RepositoryTarget::fromArray($repository)->provider)->toBe($provider)
            ->and(RepositoryTarget::fromArray($repository)->toArray())->toBe($repository)
            ->and(PullRequestTarget::fromArray($pullRequest)->toArray())->toBe($pullRequest)
            ->and(PullRequestTarget::fromArray($withUrls)->toArray())->toBe($withUrls)
            ->and(BoundTargets::fromArray($targets)->toArray())->toBe($targets)
            ->and(BoundTargets::fromArray([])->toArray())->toBe([])
            ->and(BoundTargetsUpdate::fromArray(['targets' => $targets])->toArray())->toBe(['targets' => $targets])
            ->and(BoundTargetsUpdate::fromArray(['targets' => null])->toArray())->toBe(['targets' => null]);
    })->with(TargetProvider::cases());

    it('round trips configure options, typed values, arrays, and clears', function () {
        $data = [
            'assistedApprovalInstructions' => '',
            'assistedApprovalContext' => ['source' => 'host', 'value' => null],
            'authenticatedAuthority' => ['revision' => 2, 'source' => 'host', 'grant' => null],
            'hostPolicyPermissionHandler' => false,
            'boundTargets' => ['targets' => null],
        ];
        $typed = new PermissionsConfigureParams(
            assistedApprovalInstructions: '',
            assistedApprovalContext: new PermissionsConfigureAssistedApprovalContext('host', null),
            authenticatedAuthority: new AuthenticatedAuthorityUpdate(2, 'host', null),
            hostPolicyPermissionHandler: false,
            boundTargets: new BoundTargetsUpdate(null),
        );

        expect((new PermissionsConfigureParams)->toArray())->toBe([])
            ->and(PermissionsConfigureParams::fromArray($data)->toArray())->toBe($data)
            ->and($typed->toArray())->toBe($data)
            ->and((new PermissionsConfigureParams(...$data))->toArray())->toBe($data)
            ->and(PermissionsConfigureParams::fromArray([
                'assistedApprovalContext' => $typed->assistedApprovalContext,
                'authenticatedAuthority' => $typed->authenticatedAuthority,
                'boundTargets' => $typed->boundTargets,
            ])->toArray())->toBe([
                'assistedApprovalContext' => $data['assistedApprovalContext'],
                'authenticatedAuthority' => $data['authenticatedAuthority'],
                'boundTargets' => $data['boundTargets'],
            ]);
    });

    it('serializes nested typed configuration values', function () {
        $grant = new AuthenticatedAuthorityGrant('host', 'g', 'expiry', ['Review'], ['repo' => 'owner/repo'], ['Please review']);
        $repository = new RepositoryTarget(TargetProvider::Github, 'github.com', 'owner/repo', 'https://github.com/owner/repo');
        $pullRequest = new PullRequestTarget($repository, 42, 'https://github.com/owner/repo/pull/42');
        $params = new PermissionsConfigureParams(
            assistedApprovalInstructions: 'Review carefully',
            assistedApprovalContext: new PermissionsConfigureAssistedApprovalContext('host', ['ticket' => '123']),
            authenticatedAuthority: new AuthenticatedAuthorityUpdate(1, 'host', $grant),
            hostPolicyPermissionHandler: true,
            boundTargets: new BoundTargetsUpdate(new BoundTargets($pullRequest)),
        );

        expect($params->toArray())->toBe([
            'assistedApprovalInstructions' => 'Review carefully',
            'assistedApprovalContext' => ['source' => 'host', 'value' => ['ticket' => '123']],
            'authenticatedAuthority' => ['revision' => 1, 'source' => 'host', 'grant' => [
                'source' => 'host', 'grantId' => 'g', 'expiresAt' => 'expiry', 'statements' => ['Review'],
                'scope' => ['repo' => 'owner/repo'], 'userMessages' => ['Please review'],
            ]],
            'hostPolicyPermissionHandler' => true,
            'boundTargets' => ['targets' => ['pullRequest' => [
                'repository' => ['provider' => 'github', 'host' => 'github.com', 'fullName' => 'owner/repo', 'url' => 'https://github.com/owner/repo'],
                'number' => 42,
                'url' => 'https://github.com/owner/repo/pull/42',
            ]]],
        ]);
    });
});
