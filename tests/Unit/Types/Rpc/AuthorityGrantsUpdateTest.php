<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\AttestationOrigin;
use Revolution\Copilot\Enums\ProtocolExternalToolBoundTarget;
use Revolution\Copilot\Types\Rpc\AuthorityGrant;
use Revolution\Copilot\Types\Rpc\AuthorityGrantsUpdate;
use Revolution\Copilot\Types\Rpc\ExactArgValue;
use Revolution\Copilot\Types\Rpc\GrantCaveats;
use Revolution\Copilot\Types\Rpc\GrantEffect;
use Revolution\Copilot\Types\Rpc\GrantMatcher;

describe('AuthorityGrantsUpdate', function () {
    it('round trips every matcher and effect variant', function () {
        $data = [
            'revision' => 4,
            'grants' => [
                [
                    'grantId' => 'tool-grant',
                    'matcher' => [
                        'kind' => 'tool_args',
                        'toolName' => 'create_pull_request',
                        'exactArgs' => [
                            'repository' => ['kind' => 'string', 'value' => 'owner/repo'],
                            'draft' => ['kind' => 'bool', 'value' => true],
                            'number' => ['kind' => 'integer', 'value' => 42],
                        ],
                    ],
                    'caveats' => [
                        'expiresAt' => '2030-01-01T00:00:00Z',
                        'turnId' => 'turn-1',
                        'invalidateOnSteering' => false,
                        'maxUses' => 2,
                    ],
                    'effect' => ['kind' => 'allow'],
                ],
                [
                    'grantId' => 'target-grant',
                    'matcher' => [
                        'kind' => 'bound_target',
                        'targetKind' => 'pullRequest',
                        'toolNames' => ['update_pull_request'],
                    ],
                    'caveats' => ['expiresAt' => '2030-01-01T00:00:00Z'],
                    'effect' => [
                        'kind' => 'attest',
                        'origin' => 'explicit_user_ui_action',
                        'actionLabel' => 'User selected a pull request',
                        'scopeData' => ['repository' => 'owner/repo'],
                    ],
                ],
                [
                    'grantId' => 'canvas-grant',
                    'matcher' => [
                        'kind' => 'resource_handle',
                        'providerId' => 'extension-id',
                        'resourceId' => 'canvas-id',
                        'instanceId' => 'instance-id',
                        'actions' => ['approve'],
                    ],
                    'caveats' => ['expiresAt' => '2030-01-01T00:00:00Z'],
                    'effect' => ['kind' => 'allow'],
                ],
                [
                    'grantId' => 'shell-grant',
                    'matcher' => [
                        'kind' => 'shell_programs',
                        'programs' => ['git', 'gh'],
                    ],
                    'caveats' => ['expiresAt' => '2030-01-01T00:00:00Z'],
                    'effect' => ['kind' => 'allow'],
                ],
            ],
        ];

        $update = AuthorityGrantsUpdate::fromArray($data);

        expect($update->toArray())->toBe($data)
            ->and($update->grants[0])->toBeInstanceOf(AuthorityGrant::class)
            ->and($update->grants[0]->matcher)->toBeInstanceOf(GrantMatcher::class)
            ->and($update->grants[0]->matcher->exactArgs['number'])->toBeInstanceOf(ExactArgValue::class)
            ->and($update->grants[0]->caveats)->toBeInstanceOf(GrantCaveats::class)
            ->and($update->grants[1]->matcher->targetKind)->toBe(ProtocolExternalToolBoundTarget::PullRequest)
            ->and($update->grants[1]->effect->origin)->toBe(AttestationOrigin::ExplicitUserUiAction);
    });

    it('keeps unknown kinds and enum values round trippable', function () {
        $data = [
            'kind' => 'future_matcher',
            'targetKind' => 'future_target',
        ];

        $matcher = GrantMatcher::fromArray($data);

        expect($matcher->kind)->toBe('future_matcher')
            ->and($matcher->toArray())->toBe($data)
            ->and(GrantEffect::fromArray([
                'kind' => 'attest',
                'origin' => 'future_origin',
                'actionLabel' => 'A future action',
            ])->toArray())->toBe([
                'kind' => 'attest',
                'origin' => 'future_origin',
                'actionLabel' => 'A future action',
            ]);
    });

    it('keeps empty grants as an empty list', function () {
        $update = new AuthorityGrantsUpdate(revision: 5, grants: []);

        expect($update->toArray())->toBe(['revision' => 5, 'grants' => []]);
    });
});
