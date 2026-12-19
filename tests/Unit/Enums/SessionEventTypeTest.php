<?php

declare(strict_types=1);

use Revolution\Copilot\Enums\SessionEventType;
use Revolution\Copilot\Types\SessionEvent;

describe('SessionEventType', function () {
    it('recognizes the additional session event types', function () {
        $types = [
            'session.autopilot_objective_changed' => SessionEventType::SESSION_AUTOPILOT_OBJECTIVE_CHANGED,
            'session.escalated' => SessionEventType::SESSION_ESCALATED,
            'session.escalation_reset' => SessionEventType::SESSION_ESCALATION_RESET,
            'session.feedback_nudge' => SessionEventType::SESSION_FEEDBACK_NUDGE,
            'session.fusion_feedback_requested' => SessionEventType::SESSION_FUSION_FEEDBACK_REQUESTED,
            'session.fusion_feedback_completed' => SessionEventType::SESSION_FUSION_FEEDBACK_COMPLETED,
            'session.fusion_feedback_detail_submitted' => SessionEventType::SESSION_FUSION_FEEDBACK_DETAIL_SUBMITTED,
            'session.journal_link' => SessionEventType::SESSION_JOURNAL_LINK,
            'session.permissions_changed' => SessionEventType::SESSION_PERMISSIONS_CHANGED,
            'session.sandbox_state_changed' => SessionEventType::SESSION_SANDBOX_STATE_CHANGED,
            'session.sensitivity_label_observation' => SessionEventType::SESSION_SENSITIVITY_LABEL_OBSERVATION,
            'session.service_tier_changed' => SessionEventType::SESSION_SERVICE_TIER_CHANGED,
            'assistant.service_tier_wait' => SessionEventType::ASSISTANT_SERVICE_TIER_WAIT,
            'hook.progress' => SessionEventType::HOOK_PROGRESS,
            'ide.add_file_reference' => SessionEventType::IDE_ADD_FILE_REFERENCE,
            'ide.connection_changed' => SessionEventType::IDE_CONNECTION_CHANGED,
            'ide.elicitation_complete' => SessionEventType::IDE_ELICITATION_COMPLETE,
            'ide.selection_changed' => SessionEventType::IDE_SELECTION_CHANGED,
            'mcp.oauth_recovery_completed' => SessionEventType::MCP_OAUTH_RECOVERY_COMPLETED,
            'next_action_prediction.changed' => SessionEventType::NEXT_ACTION_PREDICTION_CHANGED,
        ];

        foreach ($types as $value => $type) {
            expect($type->value)->toBe($value)
                ->and(SessionEventType::from($value))->toBe($type)
                ->and(SessionEvent::fromArray(['type' => $value])->type)->toBe($type);
        }
    });

    it('has auto tier and completion receipt events', function () {
        expect(SessionEventType::SESSION_AUTO_TIER_SWITCH_FAILED->value)->toBe('session.auto_tier_switch_failed')
            ->and(SessionEventType::SESSION_COMPLETION_RECEIPT->value)->toBe('session.completion_receipt')
            ->and(SessionEventType::SESSION_MCP_SERVER_REMOVED->value)->toBe('session.mcp_server_removed')
            ->and(SessionEventType::SESSION_MCP_SERVER_NEEDS_RECONNECT->value)->toBe('session.mcp_server_needs_reconnect')
            ->and(SessionEventType::ASSISTANT_FUSION_PHASE_ACTIVITY->value)->toBe('assistant.fusion_phase_activity');
    });

    it('has the Autopilot stopped event type', function () {
        expect(SessionEventType::SESSION_AUTOPILOT_STOPPED->value)->toBe('session.autopilot_stopped')
            ->and(SessionEventType::from('session.autopilot_stopped'))->toBe(SessionEventType::SESSION_AUTOPILOT_STOPPED);
    });

    it('has MCP OAuth event types', function () {
        expect(SessionEventType::MCP_OAUTH_REQUIRED->value)->toBe('mcp.oauth_required')
            ->and(SessionEventType::MCP_OAUTH_COMPLETED->value)->toBe('mcp.oauth_completed');
    });

    it('can create MCP OAuth types from string', function () {
        expect(SessionEventType::from('mcp.oauth_required'))->toBe(SessionEventType::MCP_OAUTH_REQUIRED)
            ->and(SessionEventType::from('mcp.oauth_completed'))->toBe(SessionEventType::MCP_OAUTH_COMPLETED);
    });

    it('has system message and notification types', function () {
        expect(SessionEventType::SYSTEM_MESSAGE->value)->toBe('system.message')
            ->and(SessionEventType::SYSTEM_NOTIFICATION->value)->toBe('system.notification');
    });

    it('can create system types from string', function () {
        expect(SessionEventType::from('system.message'))->toBe(SessionEventType::SYSTEM_MESSAGE)
            ->and(SessionEventType::from('system.notification'))->toBe(SessionEventType::SYSTEM_NOTIFICATION);
    });

    it('has the instruction update event type', function () {
        expect(SessionEventType::INSTRUCTION_UPDATE->value)->toBe('instruction.update')
            ->and(SessionEventType::from('instruction.update'))->toBe(SessionEventType::INSTRUCTION_UPDATE);
    });

    it('has custom agents updated event type', function () {
        expect(SessionEventType::SESSION_CUSTOM_AGENTS_UPDATED->value)->toBe('session.custom_agents_updated');
    });

    it('can create custom agents updated from string', function () {
        expect(SessionEventType::from('session.custom_agents_updated'))->toBe(SessionEventType::SESSION_CUSTOM_AGENTS_UPDATED);
    });

    it('has loaded event types for extensions, MCP servers, and skills', function () {
        expect(SessionEventType::SESSION_EXTENSIONS_LOADED->value)->toBe('session.extensions_loaded')
            ->and(SessionEventType::SESSION_MCP_SERVERS_LOADED->value)->toBe('session.mcp_servers_loaded')
            ->and(SessionEventType::SESSION_MCP_SERVER_STATUS_CHANGED->value)->toBe('session.mcp_server_status_changed')
            ->and(SessionEventType::SESSION_MCP_SERVER_TOOLS_LOADED->value)->toBe('session.mcp_server_tools_loaded')
            ->and(SessionEventType::SESSION_SKILLS_LOADED->value)->toBe('session.skills_loaded');
    });

    it('can create loaded event types from string', function () {
        expect(SessionEventType::from('session.extensions_loaded'))->toBe(SessionEventType::SESSION_EXTENSIONS_LOADED)
            ->and(SessionEventType::from('session.mcp_servers_loaded'))->toBe(SessionEventType::SESSION_MCP_SERVERS_LOADED)
            ->and(SessionEventType::from('session.mcp_server_status_changed'))->toBe(SessionEventType::SESSION_MCP_SERVER_STATUS_CHANGED)
            ->and(SessionEventType::from('session.mcp_server_tools_loaded'))->toBe(SessionEventType::SESSION_MCP_SERVER_TOOLS_LOADED)
            ->and(SessionEventType::from('session.skills_loaded'))->toBe(SessionEventType::SESSION_SKILLS_LOADED);
    });

    it('has capabilities changed event type', function () {
        expect(SessionEventType::CAPABILITIES_CHANGED->value)->toBe('capabilities.changed');
    });

    it('can create capabilities changed from string', function () {
        expect(SessionEventType::from('capabilities.changed'))->toBe(SessionEventType::CAPABILITIES_CHANGED);
    });

    it('has sampling event types', function () {
        expect(SessionEventType::SAMPLING_REQUESTED->value)->toBe('sampling.requested')
            ->and(SessionEventType::SAMPLING_COMPLETED->value)->toBe('sampling.completed');
    });

    it('can create sampling event types from string', function () {
        expect(SessionEventType::from('sampling.requested'))->toBe(SessionEventType::SAMPLING_REQUESTED)
            ->and(SessionEventType::from('sampling.completed'))->toBe(SessionEventType::SAMPLING_COMPLETED);
    });

    it('has remote steerable changed event type', function () {
        expect(SessionEventType::SESSION_REMOTE_STEERABLE_CHANGED->value)->toBe('session.remote_steerable_changed');
    });

    it('can create remote steerable changed from string', function () {
        expect(SessionEventType::from('session.remote_steerable_changed'))->toBe(SessionEventType::SESSION_REMOTE_STEERABLE_CHANGED);
    });

    it('has auto mode switch event types', function () {
        expect(SessionEventType::AUTO_MODE_SWITCH_REQUESTED->value)->toBe('auto_mode_switch.requested')
            ->and(SessionEventType::AUTO_MODE_SWITCH_COMPLETED->value)->toBe('auto_mode_switch.completed');
    });

    it('can create auto mode switch event types from string', function () {
        expect(SessionEventType::from('auto_mode_switch.requested'))->toBe(SessionEventType::AUTO_MODE_SWITCH_REQUESTED)
            ->and(SessionEventType::from('auto_mode_switch.completed'))->toBe(SessionEventType::AUTO_MODE_SWITCH_COMPLETED);
    });

    it('can create auto mode recovery event types from string', function () {
        expect(SessionEventType::from('auto_mode_recovery_consent.requested'))->toBe(SessionEventType::AUTO_MODE_RECOVERY_CONSENT_REQUESTED)
            ->and(SessionEventType::from('auto_mode_recovery_consent.completed'))->toBe(SessionEventType::AUTO_MODE_RECOVERY_CONSENT_COMPLETED)
            ->and(SessionEventType::from('auto_mode_recovery.outcome'))->toBe(SessionEventType::AUTO_MODE_RECOVERY_OUTCOME);
    });

    it('has session limits changed event type', function () {
        expect(SessionEventType::SESSION_SESSION_LIMITS_CHANGED->value)->toBe('session.session_limits_changed');
    });

    it('can create session limits changed from string', function () {
        expect(SessionEventType::from('session.session_limits_changed'))->toBe(SessionEventType::SESSION_SESSION_LIMITS_CHANGED);
    });

    it('has usage checkpoint event type', function () {
        expect(SessionEventType::SESSION_USAGE_CHECKPOINT->value)->toBe('session.usage_checkpoint');
    });

    it('can create usage checkpoint from string', function () {
        expect(SessionEventType::from('session.usage_checkpoint'))->toBe(SessionEventType::SESSION_USAGE_CHECKPOINT);
    });

    it('has session limits exhausted event types', function () {
        expect(SessionEventType::SESSION_LIMITS_EXHAUSTED_REQUESTED->value)->toBe('session_limits_exhausted.requested')
            ->and(SessionEventType::SESSION_LIMITS_EXHAUSTED_COMPLETED->value)->toBe('session_limits_exhausted.completed');
    });

    it('can create session limits exhausted event types from string', function () {
        expect(SessionEventType::from('session_limits_exhausted.requested'))->toBe(SessionEventType::SESSION_LIMITS_EXHAUSTED_REQUESTED)
            ->and(SessionEventType::from('session_limits_exhausted.completed'))->toBe(SessionEventType::SESSION_LIMITS_EXHAUSTED_COMPLETED);
    });

    it('has assistant message start event type', function () {
        expect(SessionEventType::ASSISTANT_MESSAGE_START->value)->toBe('assistant.message_start');
    });

    it('can create assistant message start from string', function () {
        expect(SessionEventType::from('assistant.message_start'))->toBe(SessionEventType::ASSISTANT_MESSAGE_START);
    });

    it('has schedule event types', function () {
        expect(SessionEventType::SESSION_SCHEDULE_CREATED->value)->toBe('session.schedule_created')
            ->and(SessionEventType::SESSION_SCHEDULE_CANCELLED->value)->toBe('session.schedule_cancelled');
    });

    it('can create schedule event types from string', function () {
        expect(SessionEventType::from('session.schedule_created'))->toBe(SessionEventType::SESSION_SCHEDULE_CREATED)
            ->and(SessionEventType::from('session.schedule_cancelled'))->toBe(SessionEventType::SESSION_SCHEDULE_CANCELLED);
    });

    it('has canvas closed event type', function () {
        expect(SessionEventType::SESSION_CANVAS_CLOSED->value)->toBe('session.canvas.closed');
    });

    it('can create canvas closed event type from string', function () {
        expect(SessionEventType::from('session.canvas.closed'))->toBe(SessionEventType::SESSION_CANVAS_CLOSED);
    });

    it('has todos changed and binary asset event types', function () {
        expect(SessionEventType::SESSION_TODOS_CHANGED->value)->toBe('session.todos_changed')
            ->and(SessionEventType::SESSION_BINARY_ASSET->value)->toBe('session.binary_asset');
    });

    it('can create todos changed and binary asset from string', function () {
        expect(SessionEventType::from('session.todos_changed'))->toBe(SessionEventType::SESSION_TODOS_CHANGED)
            ->and(SessionEventType::from('session.binary_asset'))->toBe(SessionEventType::SESSION_BINARY_ASSET);
    });

    it('has assistant server tool progress event type', function () {
        expect(SessionEventType::ASSISTANT_SERVER_TOOL_PROGRESS->value)->toBe('assistant.server_tool_progress');
    });

    it('can create assistant server tool progress from string', function () {
        expect(SessionEventType::from('assistant.server_tool_progress'))->toBe(SessionEventType::ASSISTANT_SERVER_TOOL_PROGRESS);
    });

    it('has managed settings resolved event type', function () {
        expect(SessionEventType::MANAGED_SETTINGS_RESOLVED->value)->toBe('session.managed_settings_resolved');
    });

    it('can create managed settings resolved from string', function () {
        expect(SessionEventType::from('session.managed_settings_resolved'))->toBe(SessionEventType::MANAGED_SETTINGS_RESOLVED);
    });

    it('has managed settings enforced event type', function () {
        expect(SessionEventType::MANAGED_SETTINGS_ENFORCED->value)->toBe('session.managed_settings_enforced');
    });

    it('can create managed settings enforced from string', function () {
        expect(SessionEventType::from('session.managed_settings_enforced'))->toBe(SessionEventType::MANAGED_SETTINGS_ENFORCED);
    });

    it('has tool search activated event type', function () {
        expect(SessionEventType::TOOL_SEARCH_ACTIVATED->value)->toBe('tool_search.activated');
    });

    it('has live shell output and recorded human response event types', function () {
        expect(SessionEventType::TOOL_SHELL_OUTPUT->value)->toBe('tool.shell_output')
            ->and(SessionEventType::HUMAN_RESPONSE_RECORDED->value)->toBe('human_response.recorded')
            ->and(SessionEventType::from('tool.shell_output'))->toBe(SessionEventType::TOOL_SHELL_OUTPUT)
            ->and(SessionEventType::from('human_response.recorded'))->toBe(SessionEventType::HUMAN_RESPONSE_RECORDED);
    });

    it('can create tool search activated from string', function () {
        expect(SessionEventType::from('tool_search.activated'))->toBe(SessionEventType::TOOL_SEARCH_ACTIVATED);
    });

    it('has ui ephemeral query event type', function () {
        expect(SessionEventType::UI_EPHEMERAL_QUERY->value)->toBe('ui.ephemeral_query');
    });

    it('can create ui ephemeral query from string', function () {
        expect(SessionEventType::from('ui.ephemeral_query'))->toBe(SessionEventType::UI_EPHEMERAL_QUERY);
    });

    it('has HydraFusion event types', function () {
        expect(SessionEventType::SESSION_FUSION_ROUTE_STARTED->value)->toBe('session.fusion_route_started')
            ->and(SessionEventType::SESSION_FUSION_ROUTE_FAILED->value)->toBe('session.fusion_route_failed')
            ->and(SessionEventType::SESSION_FUSION_RESOLVED->value)->toBe('session.fusion_resolved')
            ->and(SessionEventType::SESSION_FUSION_COMPLETED->value)->toBe('session.fusion_completed')
            ->and(SessionEventType::ASSISTANT_FUSION_PHASE_STARTED->value)->toBe('assistant.fusion_phase_started')
            ->and(SessionEventType::ASSISTANT_FUSION_PHASE_COMPLETED->value)->toBe('assistant.fusion_phase_completed')
            ->and(SessionEventType::ASSISTANT_FUSION_PHASE_FAILED->value)->toBe('assistant.fusion_phase_failed');
    });

    it('has the subagent configured event type', function () {
        expect(SessionEventType::SUBAGENT_CONFIGURED->value)->toBe('subagent.configured')
            ->and(SessionEventType::from('subagent.configured'))->toBe(SessionEventType::SUBAGENT_CONFIGURED);
    });

    it('has mode notice delivered event type', function () {
        expect(SessionEventType::SESSION_MODE_NOTICE_DELIVERED->value)->toBe('session.mode_notice_delivered')
            ->and(SessionEventType::from('session.mode_notice_delivered'))->toBe(SessionEventType::SESSION_MODE_NOTICE_DELIVERED);
    });

    it('has message-backed permission authorization event types', function () {
        expect(SessionEventType::PERMISSION_CARRIED_FORWARD->value)->toBe('permission.carriedForward')
            ->and(SessionEventType::PERMISSION_MESSAGE_AUTHORIZATION->value)->toBe('permission.messageAuthorization')
            ->and(SessionEventType::PERMISSION_MESSAGE_AUTHORIZATION_READ->value)->toBe('permission.messageAuthorizationRead')
            ->and(SessionEventType::PERMISSION_MESSAGE_AUTHORIZATION_DEGRADED->value)->toBe('permission.messageAuthorizationDegraded');
    });

    it('can create message-backed permission authorization types from string', function () {
        expect(SessionEventType::from('permission.carriedForward'))->toBe(SessionEventType::PERMISSION_CARRIED_FORWARD)
            ->and(SessionEventType::from('permission.messageAuthorization'))->toBe(SessionEventType::PERMISSION_MESSAGE_AUTHORIZATION)
            ->and(SessionEventType::from('permission.messageAuthorizationRead'))->toBe(SessionEventType::PERMISSION_MESSAGE_AUTHORIZATION_READ)
            ->and(SessionEventType::from('permission.messageAuthorizationDegraded'))->toBe(SessionEventType::PERMISSION_MESSAGE_AUTHORIZATION_DEGRADED);
    });

    it('has contextual permission event types', function () {
        expect(SessionEventType::PERMISSION_ASSENT_DETECTED->value)->toBe('permission.assentDetected')
            ->and(SessionEventType::PERMISSION_CONTEXTUAL_AUTHORIZATION->value)->toBe('permission.contextualAuthorization');
    });

    it('can create contextual permission event types from string', function () {
        expect(SessionEventType::from('permission.assentDetected'))->toBe(SessionEventType::PERMISSION_ASSENT_DETECTED)
            ->and(SessionEventType::from('permission.contextualAuthorization'))->toBe(SessionEventType::PERMISSION_CONTEXTUAL_AUTHORIZATION);
    });

    it('has the compaction summarized event type', function () {
        expect(SessionEventType::SESSION_COMPACTION_SUMMARIZED->value)->toBe('session.compaction_summarized');
    });

    it('can create compaction summarized from string', function () {
        expect(SessionEventType::from('session.compaction_summarized'))->toBe(SessionEventType::SESSION_COMPACTION_SUMMARIZED);
    });
});

describe('SessionEventType auto mode and MCP list changed events', function () {
    it('has auto_mode_resolved event', function () {
        expect(SessionEventType::AUTO_MODE_RESOLVED->value)->toBe('session.auto_mode_resolved');
    });

    it('has mcp list changed events', function () {
        expect(SessionEventType::MCP_TOOLS_LIST_CHANGED->value)->toBe('mcp.tools.list_changed')
            ->and(SessionEventType::MCP_RESOURCES_LIST_CHANGED->value)->toBe('mcp.resources.list_changed')
            ->and(SessionEventType::MCP_PROMPTS_LIST_CHANGED->value)->toBe('mcp.prompts.list_changed');
    });
});
