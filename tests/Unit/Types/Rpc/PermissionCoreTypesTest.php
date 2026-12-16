<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\PermissionDecisionKind;
use Revolution\Copilot\Enums\PermissionsConfigureAdditionalContentExclusionPolicyScope;
use Revolution\Copilot\Enums\PermissionsModifyRulesScope;
use Revolution\Copilot\Types\Rpc\AssistedApprovalAssessment;
use Revolution\Copilot\Types\Rpc\AssistedApprovalAssessmentCompleted;
use Revolution\Copilot\Types\Rpc\PendingPermissionRequest;
use Revolution\Copilot\Types\Rpc\PendingPermissionRequestList;
use Revolution\Copilot\Types\Rpc\PermissionPromptShownNotification;
use Revolution\Copilot\Types\Rpc\PermissionsConfigureResult;
use Revolution\Copilot\Types\Rpc\PermissionsModifyRulesResult;
use Revolution\Copilot\Types\Rpc\PermissionsNotifyPromptShownResult;
use Revolution\Copilot\Types\Rpc\PermissionsPathsAddResult;
use Revolution\Copilot\Types\Rpc\PermissionsPathsListRequest;
use Revolution\Copilot\Types\Rpc\PermissionsPathsUpdatePrimaryResult;
use Revolution\Copilot\Types\Rpc\PermissionsPendingRequestsRequest;
use Revolution\Copilot\Types\Rpc\PermissionsSetRequiredRequest;
use Revolution\Copilot\Types\Rpc\PermissionsSetRequiredResult;
use Revolution\Copilot\Types\Rpc\PermissionsUrlsSetUnrestrictedModeResult;
use Revolution\Copilot\Types\Rpc\SessionPermissionsNotifyPendingPromptShownRequest;

describe('permission core enums', function () {
    it('exposes permission decision kinds', function () {
        expect(PermissionDecisionKind::APPROVE_ONCE->value)->toBe('approve-once')
            ->and(PermissionDecisionKind::DENIED_BY_PERMISSION_REQUEST_HOOK->value)->toBe('denied-by-permission-request-hook');
    });

    it('exposes permission rule scopes', function () {
        expect(PermissionsModifyRulesScope::SESSION->value)->toBe('session')
            ->and(PermissionsModifyRulesScope::LOCATION->value)->toBe('location');
    });

    it('exposes content exclusion scopes', function () {
        expect(PermissionsConfigureAdditionalContentExclusionPolicyScope::ALL->value)->toBe('all')
            ->and(PermissionsConfigureAdditionalContentExclusionPolicyScope::REPO->value)->toBe('repo');
    });
});

describe('pending permission request core types', function () {
    it('round trips each assisted approval assessment', function (array $assessment) {
        expect(AssistedApprovalAssessment::fromArray($assessment)->toArray())->toEqual($assessment);
    })->with([
        'unavailable' => [['status' => 'unavailable']],
        'not run with unknown reason' => [['status' => 'not-run', 'reason' => 'future-reason']],
        'excluded with unknown reason' => [['status' => 'excluded', 'reason' => 'future-reason']],
        'completed with rationale' => [['status' => 'completed', 'recommendation' => 'approve', 'rationale' => 'Read only']],
        'completed with empty rationale' => [['status' => 'completed', 'recommendation' => 'approve', 'rationale' => '']],
        'completed without rationale' => [['status' => 'completed', 'recommendation' => 'requireApproval']],
        'failed with message' => [['status' => 'failed', 'reason' => 'future-reason', 'message' => 'Details']],
        'failed with empty message' => [['status' => 'failed', 'reason' => 'timeout', 'message' => '']],
        'failed without message' => [['status' => 'failed', 'reason' => 'timeout']],
    ]);

    it('round trips optional metadata on reconstructed requests', function () {
        $data = [
            'requestId' => 'req-1',
            'request' => ['kind' => 'shell'],
            'assistedApprovalAssessment' => ['status' => 'completed', 'recommendation' => 'approve'],
            'commandSummary' => '',
            'recoveryEpisodeId' => 'episode-1',
        ];

        $request = PendingPermissionRequest::fromArray($data);

        expect($request->assistedApprovalAssessment)->toBeInstanceOf(AssistedApprovalAssessmentCompleted::class)
            ->and($request->toArray())->toEqual($data);
    });

    it('omits absent optional metadata and preserves positional constructor compatibility', function () {
        $data = ['requestId' => 'req-1', 'request' => []];

        expect(PendingPermissionRequest::fromArray($data)->toArray())->toBe($data)
            ->and(PendingPermissionRequest::fromArray([
                ...$data,
                'assistedApprovalAssessment' => null,
                'commandSummary' => null,
                'recoveryEpisodeId' => null,
            ])->toArray())->toBe($data)
            ->and((new PendingPermissionRequest('req-1', []))->toArray())->toBe($data);
    });

    it('maps pending permission request list from and to array', function () {
        $list = PendingPermissionRequestList::fromArray([
            'items' => [
                [
                    'requestId' => 'req-1',
                    'request' => ['kind' => 'tool', 'message' => 'Allow tool use?'],
                ],
            ],
        ]);

        expect($list->items)->toHaveCount(1)
            ->and($list->items[0])->toBeInstanceOf(PendingPermissionRequest::class)
            ->and($list->items[0]->requestId)->toBe('req-1')
            ->and($list->toArray())->toBe([
                'items' => [[
                    'requestId' => 'req-1',
                    'request' => ['kind' => 'tool', 'message' => 'Allow tool use?'],
                ]],
            ]);
    });

    it('maps permission prompt shown payload', function () {
        $notification = PermissionPromptShownNotification::fromArray(['message' => 'Tool permission requested']);

        expect($notification->message)->toBe('Tool permission requested')
            ->and($notification->toArray())->toBe(['message' => 'Tool permission requested']);
    });

    it('round trips a pending permission prompt shown request', function () {
        $request = SessionPermissionsNotifyPendingPromptShownRequest::fromArray(['requestId' => 'req-1']);

        expect($request->requestId)->toBe('req-1')
            ->and($request->toArray())->toBe(['requestId' => 'req-1']);
    });
});

describe('permission common request/result types', function () {
    it('maps empty request payloads', function () {
        expect(PermissionsPendingRequestsRequest::fromArray([])->toArray())->toBe([])
            ->and(PermissionsPathsListRequest::fromArray([])->toArray())->toBe([]);
    });

    it('maps permissions set required request', function () {
        $request = PermissionsSetRequiredRequest::fromArray(['required' => true]);

        expect($request->required)->toBeTrue()
            ->and($request->toArray())->toBe(['required' => true]);
    });

    it('round trips the optional granted directory in path permission results', function (array $data, ?string $directory) {
        $result = PermissionsPathsAddResult::fromArray($data);

        expect($result->directoryGranted)->toBe($directory)
            ->and($result->toArray())->toBe($data);
    })->with([
        'with directory' => [['success' => true, 'directoryGranted' => '/resolved/path'], '/resolved/path'],
        'without directory' => [['success' => false], null],
        'empty directory' => [['success' => true, 'directoryGranted' => ''], ''],
    ]);

    it('maps success-only permission responses', function () {
        expect(PermissionsConfigureResult::fromArray(['success' => true])->toArray())->toBe(['success' => true])
            ->and(PermissionsModifyRulesResult::fromArray(['success' => true])->toArray())->toBe(['success' => true])
            ->and(PermissionsNotifyPromptShownResult::fromArray(['success' => true])->toArray())->toBe(['success' => true])
            ->and(PermissionsPathsAddResult::fromArray(['success' => true])->toArray())->toBe(['success' => true])
            ->and(PermissionsPathsUpdatePrimaryResult::fromArray(['success' => true])->toArray())->toBe(['success' => true])
            ->and(PermissionsSetRequiredResult::fromArray(['success' => true])->toArray())->toBe(['success' => true])
            ->and(PermissionsUrlsSetUnrestrictedModeResult::fromArray(['success' => true])->toArray())->toBe(['success' => true]);
    });
});
