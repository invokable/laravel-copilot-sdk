<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/**
 * Session event types from Copilot CLI.
 */
enum SessionEventType: string
{
    // Session lifecycle
    case SESSION_START = 'session.start';
    case SESSION_RESUME = 'session.resume';
    case SESSION_ERROR = 'session.error';
    case SESSION_IDLE = 'session.idle';
    case SESSION_AUTOPILOT_STOPPED = 'session.autopilot_stopped';
    case SESSION_AUTOPILOT_OBJECTIVE_CHANGED = 'session.autopilot_objective_changed';
    case SESSION_ESCALATED = 'session.escalated';
    case SESSION_ESCALATION_RESET = 'session.escalation_reset';
    case SESSION_FEEDBACK_NUDGE = 'session.feedback_nudge';
    case SESSION_FUSION_FEEDBACK_REQUESTED = 'session.fusion_feedback_requested';
    case SESSION_FUSION_FEEDBACK_COMPLETED = 'session.fusion_feedback_completed';
    case SESSION_FUSION_FEEDBACK_DETAIL_SUBMITTED = 'session.fusion_feedback_detail_submitted';
    case SESSION_JOURNAL_LINK = 'session.journal_link';
    case SESSION_PERMISSIONS_CHANGED = 'session.permissions_changed';
    case SESSION_SANDBOX_STATE_CHANGED = 'session.sandbox_state_changed';
    case SESSION_SENSITIVITY_LABEL_OBSERVATION = 'session.sensitivity_label_observation';
    case SESSION_SERVICE_TIER_CHANGED = 'session.service_tier_changed';
    case SESSION_TITLE_CHANGED = 'session.title_changed';
    case SESSION_INDEXED_SEARCH = 'session.indexed_search';
    case SESSION_MODEL_DESELECTED = 'session.model_deselected';
    case SESSION_PERMISSION_RECOVERY = 'session.permission_recovery';
    case SESSION_SCHEDULE_CREATED = 'session.schedule_created';
    case SESSION_SCHEDULE_CANCELLED = 'session.schedule_cancelled';
    case SESSION_SCHEDULE_REARMED = 'session.schedule_rearmed';
    case SESSION_INFO = 'session.info';
    case SESSION_WARNING = 'session.warning';
    case SESSION_MODEL_CHANGE = 'session.model_change';
    case SESSION_MODE_CHANGED = 'session.mode_changed';
    case SESSION_MODE_NOTICE_DELIVERED = 'session.mode_notice_delivered';
    case SESSION_SESSION_LIMITS_CHANGED = 'session.session_limits_changed';
    case SESSION_PLAN_CHANGED = 'session.plan_changed';
    case SESSION_WORKSPACE_FILE_CHANGED = 'session.workspace_file_changed';
    case SESSION_HANDOFF = 'session.handoff';
    case SESSION_TRUNCATION = 'session.truncation';
    case SESSION_SNAPSHOT_REWIND = 'session.snapshot_rewind';
    case SESSION_SHUTDOWN = 'session.shutdown';
    case SESSION_USAGE_CHECKPOINT = 'session.usage_checkpoint';
    case SESSION_USAGE_INFO = 'session.usage_info';
    case SESSION_BACKGROUND_TASKS_CHANGED = 'session.background_tasks_changed';
    case SESSION_COMPACTION_START = 'session.compaction_start';
    case SESSION_COMPACTION_SUMMARIZED = 'session.compaction_summarized';
    case SESSION_COMPACTION_COMPLETE = 'session.compaction_complete';
    case SESSION_CONTEXT_CHANGED = 'session.context_changed';
    case SESSION_CONTEXT_CLEARED = 'session.context_cleared';
    case SESSION_QUOTA_OBSERVATION = 'session.quota_observation';
    case SESSION_MANAGED_PLUGIN_PROGRESS = 'session.managed_plugin_progress';
    case SESSION_CUSTOM_AGENTS_UPDATED = 'session.custom_agents_updated';
    case SESSION_EXTENSIONS_LOADED = 'session.extensions_loaded';
    case SESSION_MCP_SERVERS_LOADED = 'session.mcp_servers_loaded';
    case SESSION_MCP_SERVER_STATUS_CHANGED = 'session.mcp_server_status_changed';
    case SESSION_MCP_SERVER_TOOLS_LOADED = 'session.mcp_server_tools_loaded';
    case SESSION_SKILLS_LOADED = 'session.skills_loaded';
    case SESSION_TASK_COMPLETE = 'session.task_complete';
    case SESSION_REMOTE_STEERABLE_CHANGED = 'session.remote_steerable_changed';
    case SESSION_TOOLS_UPDATED = 'session.tools_updated';
    case SESSION_FUSION_ROUTE_STARTED = 'session.fusion_route_started';
    case SESSION_FUSION_ROUTE_FAILED = 'session.fusion_route_failed';
    case SESSION_FUSION_RESOLVED = 'session.fusion_resolved';
    case SESSION_FUSION_COMPLETED = 'session.fusion_completed';
    case SESSION_CANVAS_OPENED = 'session.canvas.opened';
    case SESSION_CANVAS_REGISTRY_CHANGED = 'session.canvas.registry_changed';
    case SESSION_CANVAS_CLOSED = 'session.canvas.closed';
    case SESSION_CANVAS_UNAVAILABLE = 'session.canvas.unavailable';
    case SESSION_CANVAS_RECORDED = 'session.canvas.recorded';
    case SESSION_CANVAS_REMOVED = 'session.canvas.removed';
    case SESSION_EXTENSIONS_ATTACHMENTS_PUSHED = 'session.extensions.attachments_pushed';
    case SESSION_TODOS_CHANGED = 'session.todos_changed';
    case SESSION_BINARY_ASSET = 'session.binary_asset';
    case SESSION_AUTO_TIER_SWITCH_FAILED = 'session.auto_tier_switch_failed';
    case SESSION_AUTO_TIER_RECOMMENDATION = 'session.auto_tier_recommendation';
    case SESSION_COMPLETION_RECEIPT = 'session.completion_receipt';
    case SESSION_MCP_SERVER_REMOVED = 'session.mcp_server_removed';
    case SESSION_MCP_SERVER_NEEDS_RECONNECT = 'session.mcp_server_needs_reconnect';

    // Capabilities
    case CAPABILITIES_CHANGED = 'capabilities.changed';

    // User messages
    case USER_MESSAGE = 'user.message';
    case PENDING_MESSAGES_MODIFIED = 'pending_messages.modified';

    // Assistant events
    case ASSISTANT_TURN_START = 'assistant.turn_start';
    case ASSISTANT_IDLE = 'assistant.idle';
    case ASSISTANT_INTENT = 'assistant.intent';
    case ASSISTANT_FUSION_PHASE_STARTED = 'assistant.fusion_phase_started';
    case ASSISTANT_FUSION_PHASE_COMPLETED = 'assistant.fusion_phase_completed';
    case ASSISTANT_FUSION_PHASE_FAILED = 'assistant.fusion_phase_failed';
    case ASSISTANT_SERVER_TOOL_PROGRESS = 'assistant.server_tool_progress';
    case ASSISTANT_REASONING = 'assistant.reasoning';
    case ASSISTANT_REASONING_DELTA = 'assistant.reasoning_delta';
    case ASSISTANT_TOOL_CALL_DELTA = 'assistant.tool_call_delta';
    case ASSISTANT_STREAMING_DELTA = 'assistant.streaming_delta';
    case ASSISTANT_MESSAGE = 'assistant.message';
    case ASSISTANT_MESSAGE_START = 'assistant.message_start';
    case ASSISTANT_MESSAGE_DELTA = 'assistant.message_delta';
    case ASSISTANT_TURN_END = 'assistant.turn_end';
    case ASSISTANT_USAGE = 'assistant.usage';
    case ASSISTANT_SERVICE_TIER_WAIT = 'assistant.service_tier_wait';
    case ASSISTANT_FUSION_PHASE_ACTIVITY = 'assistant.fusion_phase_activity';

    // Abort
    case ABORT = 'abort';

    // Tool events
    case TOOL_USER_REQUESTED = 'tool.user_requested';
    case TOOL_EXECUTION_START = 'tool.execution_start';
    case TOOL_EXECUTION_PARTIAL_RESULT = 'tool.execution_partial_result';
    case TOOL_SHELL_OUTPUT = 'tool.shell_output';
    case TOOL_EXECUTION_PROGRESS = 'tool.execution_progress';
    case TOOL_EXECUTION_COMPLETE = 'tool.execution_complete';
    case TOOL_SEARCH_ACTIVATED = 'tool_search.activated';

    // External tool events (protocol v3+, broadcast via session events)
    case EXTERNAL_TOOL_REQUESTED = 'external_tool.requested';
    case EXTERNAL_TOOL_COMPLETED = 'external_tool.completed';

    // Command events (protocol v3+)
    case COMMAND_EXECUTE = 'command.execute';
    case COMMAND_QUEUED = 'command.queued';
    case COMMAND_COMPLETED = 'command.completed';
    case AUTO_MODE_SWITCH_REQUESTED = 'auto_mode_switch.requested';
    case AUTO_MODE_SWITCH_COMPLETED = 'auto_mode_switch.completed';
    case AUTO_MODE_RECOVERY_CONSENT_REQUESTED = 'auto_mode_recovery_consent.requested';
    case AUTO_MODE_RECOVERY_CONSENT_COMPLETED = 'auto_mode_recovery_consent.completed';
    case AUTO_MODE_RECOVERY_OUTCOME = 'auto_mode_recovery.outcome';
    case SESSION_LIMITS_EXHAUSTED_REQUESTED = 'session_limits_exhausted.requested';
    case SESSION_LIMITS_EXHAUSTED_COMPLETED = 'session_limits_exhausted.completed';
    case AUTO_MODE_RESOLVED = 'session.auto_mode_resolved';
    case MANAGED_SETTINGS_RESOLVED = 'session.managed_settings_resolved';
    case MANAGED_SETTINGS_ENFORCED = 'session.managed_settings_enforced';
    case COMMANDS_CHANGED = 'commands.changed';

    // Exit plan mode events (protocol v3+)
    case EXIT_PLAN_MODE_REQUESTED = 'exit_plan_mode.requested';
    case EXIT_PLAN_MODE_COMPLETED = 'exit_plan_mode.completed';

    // Dynamic workflow events (official SDK 1.0.90+)
    case WORKFLOW_RUN_UPDATED = 'workflow.run_updated';
    case WORKFLOW_RUN_STARTED = 'workflow.run_started';
    case WORKFLOW_RUN_SETTLED = 'workflow.run_settled';

    // Permission events
    case PERMISSION_REQUESTED = 'permission.requested';
    case PERMISSION_COMPLETED = 'permission.completed';
    case PERMISSION_CARRIED_FORWARD = 'permission.carriedForward';
    case PERMISSION_MESSAGE_AUTHORIZATION = 'permission.messageAuthorization';
    case PERMISSION_MESSAGE_AUTHORIZATION_READ = 'permission.messageAuthorizationRead';
    case PERMISSION_MESSAGE_AUTHORIZATION_DEGRADED = 'permission.messageAuthorizationDegraded';
    case PERMISSION_ASSENT_DETECTED = 'permission.assentDetected';
    case PERMISSION_CONTEXTUAL_AUTHORIZATION = 'permission.contextualAuthorization';

    // User input events
    case USER_INPUT_REQUESTED = 'user_input.requested';
    case USER_INPUT_COMPLETED = 'user_input.completed';

    // Elicitation events
    case ELICITATION_REQUESTED = 'elicitation.requested';
    case ELICITATION_COMPLETED = 'elicitation.completed';
    case HUMAN_RESPONSE_RECORDED = 'human_response.recorded';

    // Sampling events (MCP server sampling requests)
    case SAMPLING_REQUESTED = 'sampling.requested';
    case SAMPLING_COMPLETED = 'sampling.completed';

    // MCP OAuth events
    case MCP_OAUTH_REQUIRED = 'mcp.oauth_required';
    case MCP_OAUTH_COMPLETED = 'mcp.oauth_completed';
    case MCP_OAUTH_RECOVERY_COMPLETED = 'mcp.oauth_recovery_completed';

    // MCP headers events
    case MCP_HEADERS_REFRESH_REQUIRED = 'mcp.headers_refresh_required';
    case MCP_HEADERS_REFRESH_COMPLETED = 'mcp.headers_refresh_completed';

    // MCP App events
    case MCP_APP_TOOL_CALL_COMPLETE = 'mcp_app.tool_call_complete';

    // MCP list change events
    case MCP_TOOLS_LIST_CHANGED = 'mcp.tools.list_changed';
    case MCP_RESOURCES_LIST_CHANGED = 'mcp.resources.list_changed';
    case MCP_PROMPTS_LIST_CHANGED = 'mcp.prompts.list_changed';

    // Custom notification events
    case SESSION_CUSTOM_NOTIFICATION = 'session.custom_notification';

    // Skill events
    case SKILL_INVOKED = 'skill.invoked';

    // UI events
    case UI_EPHEMERAL_QUERY = 'ui.ephemeral_query';

    // Subagent events
    case SUBAGENT_STARTED = 'subagent.started';
    case SUBAGENT_CONFIGURED = 'subagent.configured';
    case SUBAGENT_COMPLETED = 'subagent.completed';
    case SUBAGENT_FAILED = 'subagent.failed';
    case SUBAGENT_SELECTED = 'subagent.selected';
    case SUBAGENT_DESELECTED = 'subagent.deselected';

    // Hook events
    case HOOK_START = 'hook.start';
    case HOOK_PROGRESS = 'hook.progress';
    case HOOK_END = 'hook.end';

    // IDE events
    case IDE_ADD_FILE_REFERENCE = 'ide.add_file_reference';
    case IDE_CONNECTION_CHANGED = 'ide.connection_changed';
    case IDE_ELICITATION_COMPLETE = 'ide.elicitation_complete';
    case IDE_SELECTION_CHANGED = 'ide.selection_changed';

    // Next action prediction events
    case NEXT_ACTION_PREDICTION_CHANGED = 'next_action_prediction.changed';

    case INSTRUCTION_UPDATE = 'instruction.update';

    // System message
    case SYSTEM_MESSAGE = 'system.message';

    // System notification (agent/shell completion notifications)
    case SYSTEM_NOTIFICATION = 'system.notification';

    // Model events
    case MODEL_CALL_FAILURE = 'model.call_failure';
    case MODEL_CALL_FINISHED = 'model.call_finished';
}
