<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types;

use Closure;
use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Contracts\SessionFsProvider;
use Revolution\Copilot\Contracts\SkillProvider;
use Revolution\Copilot\Enums\AskUserVariant;
use Revolution\Copilot\Enums\PermissionMode;
use Revolution\Copilot\Enums\ReasoningEffort;
use Revolution\Copilot\Enums\SessionLifecycleMode;
use Revolution\Copilot\Enums\Verbosity;
use Revolution\Copilot\Enums\WorkingDirectoryTrust;
use Revolution\Copilot\Support\CanvasHandler;
use Revolution\Copilot\Support\ToolSet;
use Revolution\Copilot\Types\Rpc\AutopilotOptions;
use Revolution\Copilot\Types\Rpc\ManagedMcpServerConfig;
use Revolution\Copilot\Types\Rpc\ModelCapabilitiesOverride;
use Revolution\Copilot\Types\Rpc\SandboxConfig;
use Revolution\Copilot\Types\Rpc\ServiceTierOptions;
use Revolution\Copilot\Types\Rpc\SessionLimitsConfig;
use SensitiveParameter;

/**
 * Configuration for creating a session.
 */
readonly class SessionConfig implements Arrayable
{
    /**
     * @param  ?string  $sessionId  Optional custom session ID. If not provided, server will generate one.
     * @param  ?string[]  $allowedModels  Exact model IDs allowed by the host. Omission preserves runtime policy.
     * @param  ?string  $clientName  Client name to identify the application using the SDK.
     *                               Included in the User-Agent header for API requests.
     * @param  ?string  $model  Model to use for this session
     * @param  ReasoningEffort|string|null  $reasoningEffort  Reasoning effort level for models that support it.
     *                                                        Only valid for models where capabilities.supports.reasoningEffort is true.
     *                                                        Use client.listModels() to check supported values for each model.
     *                                                        Accepts either ReasoningEffort enum or string value.
     * @param  ?string  $reasoningSummary  Reasoning summary mode for models that support configurable reasoning summaries.
     *                                     Use "none" to suppress summary output regardless of whether reasoning is enabled.
     * @param  ?string  $contextTier  Context window tier ("default" or "long_context"). Use "long_context" to pin
     *                                the session to the long-context tier when supported.
     * @param  ?bool  $enableExperimentalMode  Controls whether the session enables experimental features.
     *                                         Defaults to false in empty mode; otherwise the runtime decides when unset.
     * @param  ModelCapabilitiesOverride|array|null  $modelCapabilities  Per-property overrides for model capabilities, deep-merged over runtime defaults.
     * @param  ?string  $configDir  Override the default configuration directory location.
     *                              When specified, the session will use this directory for storing config and state.
     *                              Deprecated: use $configDirectory instead.
     * @param  ?string  $configDirectory  Override the default configuration directory location.
     *                                    When specified, the session will use this directory for storing config and state.
     * @param  ?bool  $enableConfigDiscovery  When true, automatically discovers MCP server configurations
     *                                        (e.g. `.mcp.json`, `.vscode/mcp.json`) and skill directories from the
     *                                        working directory and merges them with any explicitly provided
     *                                        `mcpServers` and `skillDirectories`, with explicit values taking
     *                                        precedence on name collision. Custom instruction files are always
     *                                        loaded regardless of this setting.
     * @param  ?array  $tools  Tools exposed to the CLI server
     * @param  ?array  $commands  Slash commands registered for this session.
     *                            When the CLI has a TUI, each command appears as `/name` for the user to invoke.
     *                            Each entry should have 'name', 'handler', and optionally 'description'.
     * @param  SystemMessageConfig|array|null  $systemMessage  System message configuration. Controls how the system prompt is constructed.
     * @param  ToolSearchConfig|array|null  $toolSearch  Override for the runtime's built-in tool-search behavior.
     * @param  array|ToolSet|null  $availableTools  Source-qualified tool filters to allow. When specified, only these tools will be available.
     *                                              Examples: `builtin:*`, `builtin:bash`, `mcp:*`, `mcp:github-read_issue`, `custom:*`.
     * @param  array|ToolSet|null  $excludedTools  Source-qualified tool filters to disable. When both lists are set,
     *                                             excludedTools wins (`toolFilterPrecedence: "excluded"`).
     * @param  ProviderConfig|array|null  $provider  Custom provider configuration (BYOK - Bring Your Own Key).
     *                                               When specified, uses the provided API endpoint instead of the Copilot API.
     * @param  CapiSessionOptions|array|null  $capi  Provider-scoped options for the built-in Copilot API (CAPI), such as
     *                                               opting out of the WebSocket Responses transport. See {@see CapiSessionOptions}.
     * @param  NamedProviderConfig[]|null  $providers  Named BYOK provider connections (transport + credentials).
     *                                                 Unlike the singular provider — which makes the entire session BYOK — named
     *                                                 providers are additive and coexist with Copilot API auth. Combining
     *                                                 providers/models with provider is rejected.
     *
     *                                                 @experimental
     *
     * @param  ProviderModelConfig[]|null  $models  BYOK model definitions added to the session's selectable model list,
     *                                              each referencing a providers[].name.
     *
     *                                              @experimental
     *
     * @param  ServiceTierOptions|array|null  $serviceTier  Experimental service tier for model requests.
     * @param  ?string  $defaultProvider  Named BYOK connection for unqualified selections.
     * @param  bool  $clearDefaultProvider  Send an explicit null defaultProvider to clear it.
     * @param  ?Closure  $onPermissionRequest  Handler for permission requests from the server.
     *                                         When provided, the server will call this handler to request permission for operations.
     * @param  ?Closure  $onUserInputRequest  Handler for user input requests from the agent.
     *                                        When provided, enables the ask_user tool allowing the agent to ask questions.
     * @param  ?Closure  $onElicitationRequest  Handler for elicitation requests from the agent.
     *                                          When provided, the server calls back to this client for form-based UI dialogs.
     *                                          Also enables the `elicitation` capability on the session.
     * @param  ?Closure  $onExitPlanModeRequest  Handler for exit-plan-mode requests from the agent.
     *                                           When provided, enables `exitPlanMode.request` callbacks.
     * @param  ?Closure  $onAutoModeSwitchRequest  Handler for auto-mode-switch requests from the agent.
     *                                             When provided, enables `autoModeSwitch.request` callbacks.
     * @param  ?Closure  $onShellAuthenticationRequest  Handler for prompts from shell commands run by the agent.
     *                                                  When provided, enables `shellAuthentication.request` callbacks.
     * @param  AskUserVariant|string|null  $askUserVariant  Variant of the built-in ask_user tool.
     * @param  ?bool  $enableSessionTelemetry  Enables or disables internal session telemetry.
     *                                         When false, disables session telemetry. When omitted or true,
     *                                         telemetry is enabled for GitHub-authenticated sessions.
     *                                         When a custom provider (BYOK) is configured, session telemetry
     *                                         is always disabled regardless of this setting.
     * @param  ?bool  $enableGitHubTelemetryForwarding  Opts this session into GitHub telemetry forwarding.
     *                                                  When true, the runtime forwards `gitHubTelemetry.event` notifications
     *                                                  to this connection so the host can receive and handle telemetry events.
     *
     *                                                   @experimental
     *
     * @param  SessionHooks|array|null  $hooks  Hook handlers for intercepting session lifecycle events.
     *                                          When provided, enables hooks callback allowing custom logic at various points.
     * @param  ?string  $workingDirectory  Working directory for the session. Tool operations will be relative to this directory.
     * @param  WorkingDirectoryTrust|string|null  $trustWorkingDirectory  Trust scope for the working directory. The "user" scope persists for later sessions; omission leaves trust unchanged.
     * @param  TrustedRoot[]|null  $trustedRoots  Explicit local directory roots trusted for this session only.
     * @param  ?array  $additionalDirectories  Additional directories the agent may access beyond the working directory.
     *                                         Relative paths are resolved against the session's working directory.
     *                                         Re-supply these directories when resuming a session.
     * @param  ?bool  $streaming  Enable streaming of assistant message and reasoning chunks.
     *                            When true, ephemeral assistant.message_delta and assistant.reasoning_delta
     *                            events are sent as the response is generated.
     * @param  ?bool  $includeSubAgentStreamingEvents  Include sub-agent streaming events in the event stream.
     *                                                 When true, streaming delta events from sub-agents (e.g., assistant.message_delta,
     *                                                 assistant.reasoning_delta, assistant.streaming_delta with agentId set)
     *                                                 are forwarded to this connection. When false, only non-streaming sub-agent
     *                                                 events and subagent.* lifecycle events are forwarded; streaming deltas from
     *                                                 sub-agents are suppressed. Defaults to true.
     * @param  ?array  $mcpServers  MCP server configurations for the session. Keys are server names, values are server configurations.
     * @param  ?array  $customAgents  Custom agent configurations for the session. Declarative hook actions are kept
     *                                on the agent definition and remain separate from session-level callback hooks.
     * @param  ?array  $defaultAgent  Configuration for the default agent (the built-in agent that handles
     *                                turns when no custom agent is selected). Use `excludedTools` to hide
     *                                specific tools from the default agent while keeping them available to
     *                                custom sub-agents. Example: `['excludedTools' => ['tool_name']]`
     * @param  ?string  $agent  Name of the custom agent to activate when the session starts.
     *                          Must match the `name` of one of the agents in `customAgents`.
     *                          Equivalent to calling `session.rpc.agent.select({ name })` after creation.
     * @param  ?array<string>  $skillDirectories  Explicit discovery-only skill roots. They do not grant general filesystem access and are available without `enableConfigDiscovery`.
     *                                            Relative paths resolve once against the effective `workingDirectory`; null/omission preserves other contributions, while `[]` clears only explicit SDK roots.
     * @param  ?array<string>  $agentDirectories  Explicit discovery-only agent roots. They do not grant general filesystem access and are available without `enableConfigDiscovery`.
     *                                            Relative paths resolve once against the effective `workingDirectory`; null/omission preserves other contributions, while `[]` clears only explicit SDK roots.
     * @param  ?array<string>  $hookDirectories  Explicit discovery-only file-hook roots. They do not grant general filesystem access and are available without `enableConfigDiscovery` or `enableFileHooks`.
     *                                           Relative paths resolve once against the effective `workingDirectory`; null/omission preserves other contributions, while `[]` clears only explicit SDK roots.
     * @param  ?array  $pluginDirectories  Local filesystem paths to Open Plugins-format directories to load for this session.
     * @param  ?array<string>  $instructionDirectories  Explicit discovery-only instruction roots. They do not grant general filesystem access and are available without `enableConfigDiscovery`.
     *                                                  Relative paths resolve once against the effective `workingDirectory`; null/omission preserves other contributions, while `[]` clears only explicit SDK roots.
     * @param  ?array  $disabledSkills  List of skill names to disable
     * @param  ?bool  $skipCustomInstructions  When true, custom instruction files are not loaded.
     * @param  ?bool  $customAgentsLocalOnly  When true, only local custom agents are considered.
     * @param  ?bool  $suppressCustomAgentPrompt  When true, the selected custom agent's prompt is not injected into the user message (skill context is still injected). Used by automation triggers where the agent prompt is already in the problem statement.
     * @param  ?bool  $coauthorEnabled  Enables co-author integration for this session.
     * @param  ?bool  $manageScheduleEnabled  Enables schedule management tools for this session.
     * @param  InfiniteSessionConfig|array|null  $infiniteSessions  Infinite session configuration for persistent workspaces and automatic compaction.
     *                                                              When enabled (default), sessions automatically manage context limits and persist state.
     *                                                              Set to `new InfiniteSessionConfig(enabled: false)` to disable.
     * @param  MemoryConfiguration|array|null  $memory  Memory configuration for the session. When omitted, the runtime default applies.
     * @param  ?string  $gitHubToken  GitHub token for per-session authentication.
     *                                When provided, the runtime resolves this token into a full GitHub identity
     *                                (login, Copilot plan, endpoints) and stores it on the session.
     *                                This enables multitenancy — different sessions can have different GitHub identities.
     * @param  CloudSessionOptions|array|null  $cloud  Creates a remote session in the cloud instead of a local session.
     *                                                 The optional repository is associated with the cloud session.
     * @param  ?array  $canvases  Declarative metadata for canvases contributed by this session participant.
     *                            Experimental: this is part of an experimental API and may change or be removed.
     * @param  CanvasHandler|null  $canvasHandler  Handles provider-side canvas open, close, and action requests.
     *                                             Handler methods stay in-process and are never sent to the CLI.
     *                                             Experimental: this is part of an experimental API and may change or be removed.
     * @param  ?bool  $requestCanvasRenderer  Renderer-side opt-in: when true, the runtime surfaces canvas agent tools
     *                                        to the model for this connection. Default off so SDK callers that cannot
     *                                        display canvases stay clean.
     *                                        Experimental: this is part of an experimental API and may change or be removed.
     * @param  ?bool  $requestExtensions  Extension surface opt-in: when true, the runtime wires extension management
     *                                    tools onto the session for this connection. Default off so callers that do
     *                                    not expose extensions stay clean.
     *                                    Experimental: this is part of an experimental API and may change or be removed.
     * @param  ?bool  $requireRepositoryTrust  Require repository trust before loading repository-authorized extensions.
     * @param  list<string>|null  $disabledExtensions  Source-qualified extension IDs to disable for this session only. Not persisted; re-supply on cold resume, and [] clears the session-only override.
     * @param  ExtensionSources|array|null  $extensionSources  Select extension discovery sources without enabling extensions.
     * @param  list<string>|null  $extensionPaths  Host-supplied standalone extension entry module paths.
     * @param  ExtensionInfo|array|null  $extensionInfo  Stable extension identity for canvas providers on this connection.
     *                                                   When set, the runtime uses `${source}:${name}` as the agent-facing
     *                                                   extension id.
     *                                                   Experimental: this is part of an experimental API and may change or be removed.
     * @param  ?Closure  $onEvent  Optional event handler registered on the session before the session.create RPC is issued.
     *                             This guarantees that early events emitted by the CLI during session creation (e.g. session.start)
     *                             are delivered to the handler.
     *                             Equivalent to calling `$session->on($handler)` immediately after creation, but executes
     *                             earlier in the lifecycle so no events are missed.
     * @param  LargeToolOutputConfig|array|null  $largeOutput  Configuration for handling large tool outputs.
     *                                                         When a tool produces output exceeding the configured size, the output is
     *                                                         written to a temp file and a reference is returned to the model.
     * @param  ?string  $extensionSdkPath  Optional override path to a `copilot-sdk/` folder to inject into extension subprocesses.
     * @param  ?bool  $enableMcpApps  Enable MCP Apps (SEP-1865) UI passthrough on this session. Experimental.
     * @param  GitHubMcpToolConfig|array|null  $githubMcpToolConfig  Configuration for the built-in GitHub MCP server.
     * @param  ?string  $mcpOAuthTokenStorage  Controls how MCP OAuth tokens are stored ("persistent" or "in-memory").
     * @param  ?bool  $skipEmbeddingRetrieval  When true, skips embedding-based retrieval for this session.
     * @param  ?string  $embeddingCacheStorage  Controls how the embedding cache is stored ("persistent" or "in-memory").
     * @param  ?int  $maxImagesRetained  @experimental Maximum images retained in memory and sent to the model, including user attachments and image tool results; oldest images are replaced by text notes when exceeded. Applies when resuming from the journal. Must be at least 1; omitted means unlimited for a new session and preserves an existing limit on resume.
     * @param  ?string  $organizationCustomInstructions  Organization-level custom instructions to include in the system prompt.
     * @param  ?bool  $enableOnDemandInstructionDiscovery  When true, enables on-demand discovery of instruction files.
     * @param  ?bool  $enableFileHooks  When true, enables repository-origin file hooks. Does not control explicit `hookDirectories` or callback hooks.
     * @param  ?bool  $enableHostGitOperations  When true, enables git operations on the host filesystem.
     * @param  ?bool  $enableSessionStore  When true, enables the cross-session store for search and retrieval.
     * @param  ?bool  $enableSkills  When true, enables skill loading.
     * @param  ?string  $displayPrompt  If provided, shown in the timeline instead of `prompt`.
     * @param  ?array  $excludedBuiltinAgents  Names of built-in agents to exclude from the session. Excluded built-in
     *                                         agents are hidden from discovery and cannot be selected or invoked unless
     *                                         a custom agent with the same name is configured.
     * @param  ?array  $includedBuiltinAgents  Built-in subagent names to include in this session. When specified, only
     *                                         these built-ins are available, subject to runtime availability and exclusions.
     *                                         Custom agents with the same name remain available.
     * @param  ?bool  $enableCitations  Experimental: enable native model citations, normalized onto the `assistant.message` event.
     * @param  SessionLimitsConfig|array|null  $sessionLimits  Limits applied to this session's current accounting window.
     *
     *                                                         @experimental
     *
     * @param  ?array  $featureFlags  Feature-flag values resolved by the host for this session. Re-supply them when resuming after a runtime restart.
     * @param  CopilotExpAssignmentResponse|array|null  $expAssignments  ExP assignment data injected by a trusted integrator. Feeds into the same feature-flag
     *                                                                   path as CLI-fetched assignments. Applies to both session creation and resume.
     * @param  Verbosity|string|null  $verbosity  Initial output verbosity level for supported models.
     * @param  ?bool  $enableManagedSettings  When true, the runtime self-fetches enterprise managed settings at session
     *                                        bootstrap. Requires `$gitHubToken` to be set.
     * @param  CanvasProviderIdentity|array|null  $canvasProvider  Stable identity for a host/SDK connection that supplies
     *                                                             built-in canvases. When set, the runtime uses `id` verbatim
     *                                                             as the agent-facing canvas extension id.
     * @param  ?bool  $enableFileChangeTracking  Opt in to capturing file changes for session rewind and cumulative diffs.
     * @param  ?array  $disabledMcpServers  Exact MCP server names to disable for this session.
     * @param  ManagedSettings|array|null  $managedSettings  Host-injected enterprise managed permissions for this session.
     * @param  ?array  $includedBuiltinSkills  Built-in skill names to include in this session.
     * @param  ?Closure  $gitHubTokenProvider  Callback used to acquire short-lived GitHub credentials for this session.
     * @param  ?string  $authClientIdMetadataUrl  OAuth Client ID Metadata Document URL identifying the host for MCP
     *                                            authorization. When unset, no host identity is supplied.
     * @param  array<string, ManagedMcpServerConfig|array>|null  $managedMcpServers  Non-secret host-managed HTTP MCP servers keyed by stable managed identity.
     * @param  ?bool  $refreshCustomInstructions  Whether to invalidate cached custom-instruction discovery before constructing the session.
     * @param  ?array  $diagnostics  Per-source diagnostic capture levels. Debug and trace diagnostics can include sensitive MCP payloads.
     * @param  SandboxConfig|array|null  $sandbox  Sandbox policy for this session.
     * @param  ?bool  $enforceManagedModelDefaults  When true, conflicts with non-overridable managed model controls are rejected.
     * @param  ImageGenerationConfig|array|null  $imageGeneration  Image generation opt-in. Re-supply after runtime restart.
     * @param  ?Closure  $onMcpAuthRequest  Handler for host-provided OAuth tokens requested by MCP servers.
     * @param  ?Closure  $createSessionFsProvider  Factory `fn (CopilotSession $session): SessionFsProvider` invoked for each created or resumed session.
     *                                             Required when the client `sessionFs` option is set; it is called before the runtime request so
     *                                             the provider can serve `sessionFs.*` callbacks for that session.
     * @param  ?string  $name  Optional local-session name. It must be non-empty, have no leading or trailing whitespace, be at most 100 UTF-16 code units, and contain no control characters or double quotes. Naming a session makes it persistent immediately; cloud sessions reject it.
     * @param  ?bool  $interactiveUser  Declares that a human drives this session's conversation. Enables user-message analysis telemetry while excluding automated messages.
     *                                  Defaults to false for SDK sessions; ignored for cloud sessions and when resuming an active session.
     * @param  AutopilotOptions|array|null  $autopilot  Automatic continuation policy. Re-supply after runtime restart.
     * @param  ?array  $excludedManagedSettings  Managed setting paths to exclude from runtime-fetched policy. Does not affect host-injected `$managedSettings`.
     * @param  ?bool  $allowMultipleToolCalls  Whether the model may request multiple tool calls per response. Defaults to true. False is a provider hint, not an execution guarantee.
     * @param  PermissionMode|string|null  $permissionMode  Permission mode for the session. Omission leaves the runtime default unchanged. Not supported for cloud sessions.
     * @param  ?bool  $autoModeRecovery  Enables runtime recovery of eligible active requests; requires an auto-mode-switch handler.
     * @param  ProgrammaticToolCallingConfig|array|null  $programmaticToolCalling  Opt in to programmatic tool calling. Re-supply after runtime restart.
     * @param  ?int  $maxToolTurns  Maximum logical model turns per request; zero prevents primary model calls.
     * @param  ?bool  $enableHostHooks  Enable user and plugin hooks. Defaults to true.
     * @param  SessionLifecycleMode|string|null  $sessionLifecycleMode  Local session-end hook timing; re-supply on cold resume.
     * @param  ?bool  $fusionFeedback  Opt in to Copilot Fusion feedback. Re-supply when resuming.
     * @param  ?bool  $includeAdditionalDirectoryInstructions  Load always-on instructions from additional directories. Defaults to false; unsupported with Session FS.
     * @param  ?bool  $parkOnAutopilotBlock  @experimental Park at most one exhausted or managed-ask root permission recovery episode per attachment. Defaults to false; only applies to local sessions with an onPermissionRequest handler. This option is ephemeral, so specify it again on each create or resume.
     *
     * @phpstan-param  (Closure(McpAuthRequest, array{sessionId: string}): McpAuthToken|McpAuthResult|array|null)|null  $onMcpAuthRequest
     */
    public function __construct(
        public ?string $sessionId = null,
        public ?string $clientName = null,
        public ?string $model = null,
        public ReasoningEffort|string|null $reasoningEffort = null,
        public ?string $reasoningSummary = null,
        public ?string $contextTier = null,
        public ModelCapabilitiesOverride|array|null $modelCapabilities = null,
        public ?string $configDir = null,
        public ?string $configDirectory = null,
        public ?bool $enableConfigDiscovery = null,
        public ?array $tools = null,
        public ?array $commands = null,
        public SystemMessageConfig|array|null $systemMessage = null,
        public ToolSearchConfig|array|null $toolSearch = null,
        public array|ToolSet|null $availableTools = null,
        public array|ToolSet|null $excludedTools = null,
        public ProviderConfig|array|null $provider = null,
        public CapiSessionOptions|array|null $capi = null,
        public ?array $providers = null,
        public ?array $models = null,
        public ?Closure $onPermissionRequest = null,
        public ?Closure $onUserInputRequest = null,
        public ?Closure $onElicitationRequest = null,
        public ?Closure $onExitPlanModeRequest = null,
        public ?Closure $onAutoModeSwitchRequest = null,
        public ?bool $enableSessionTelemetry = null,
        public ?bool $enableGitHubTelemetryForwarding = null,
        public SessionHooks|array|null $hooks = null,
        public ?string $workingDirectory = null,
        public ?bool $streaming = null,
        public ?bool $includeSubAgentStreamingEvents = null,
        public ?array $mcpServers = null,
        public ?array $customAgents = null,
        public ?array $defaultAgent = null,
        public ?string $agent = null,
        public ?array $skillDirectories = null,
        public ?array $pluginDirectories = null,
        public ?array $instructionDirectories = null,
        public ?array $disabledSkills = null,
        public InfiniteSessionConfig|array|null $infiniteSessions = null,
        public MemoryConfiguration|array|null $memory = null,
        public ?string $gitHubToken = null,
        public CloudSessionOptions|array|null $cloud = null,
        public ?array $canvases = null,
        public ?CanvasHandler $canvasHandler = null,
        public ?bool $requestCanvasRenderer = null,
        public ?bool $requestExtensions = null,
        public ExtensionSources|array|null $extensionSources = null,
        public ?array $extensionPaths = null,
        public ExtensionInfo|array|null $extensionInfo = null,
        public ?Closure $onEvent = null,
        public ?bool $skipCustomInstructions = null,
        public ?bool $customAgentsLocalOnly = null,
        public ?bool $suppressCustomAgentPrompt = null,
        public ?bool $coauthorEnabled = null,
        public ?bool $manageScheduleEnabled = null,
        public LargeToolOutputConfig|array|null $largeOutput = null,
        public ?string $extensionSdkPath = null,
        public ?bool $enableMcpApps = null,
        public GitHubMcpToolConfig|array|null $githubMcpToolConfig = null,
        public ?string $mcpOAuthTokenStorage = null,
        public ?bool $skipEmbeddingRetrieval = null,
        public ?string $embeddingCacheStorage = null,
        public ?string $organizationCustomInstructions = null,
        public ?bool $enableOnDemandInstructionDiscovery = null,
        public ?bool $enableFileHooks = null,
        public ?bool $enableHostGitOperations = null,
        public ?bool $enableSessionStore = null,
        public ?bool $enableSkills = null,
        public ?string $displayPrompt = null,
        public ?bool $enableCitations = null,
        public ?array $excludedBuiltinAgents = null,
        public ?array $includedBuiltinAgents = null,
        public SessionLimitsConfig|array|null $sessionLimits = null,
        public ?array $featureFlags = null,
        public CopilotExpAssignmentResponse|array|null $expAssignments = null,
        public Verbosity|string|null $verbosity = null,
        public ?bool $enableManagedSettings = null,
        public CanvasProviderIdentity|array|null $canvasProvider = null,
        public ?bool $enableExperimentalMode = null,
        public ?array $additionalDirectories = null,
        public ?bool $enableFileChangeTracking = null,
        public ?array $disabledMcpServers = null,
        public ManagedSettings|array|null $managedSettings = null,
        public ?array $includedBuiltinSkills = null,
        public ?Closure $gitHubTokenProvider = null,
        public AskUserVariant|string|null $askUserVariant = null,
        public ?string $authClientIdMetadataUrl = null,
        public ?array $managedMcpServers = null,
        public ?bool $refreshCustomInstructions = null,
        public ?array $diagnostics = null,
        public SandboxConfig|array|null $sandbox = null,
        public ?array $allowedModels = null,
        public SkillProvider|array|null $skillProvider = null,
        public SessionFsProvider|array|null $sessionFsProvider = null,
        public ?bool $enforceManagedModelDefaults = null,
        public ImageGenerationConfig|array|null $imageGeneration = null,
        public ?Closure $onMcpAuthRequest = null,
        public ?string $name = null,
        public ?array $agentDirectories = null,
        public ?array $hookDirectories = null,
        public ?Closure $createSessionFsProvider = null,
        public ?bool $interactiveUser = null,
        public WorkingDirectoryTrust|string|null $trustWorkingDirectory = null,
        public SandboxConfig|array|null $sandboxConfig = null,
        public AutopilotOptions|array|null $autopilot = null,
        public ?array $excludedManagedSettings = null,
        public ?bool $allowMultipleToolCalls = null,
        public PermissionMode|string|null $permissionMode = null,
        public ?bool $autoModeRecovery = null,
        public ?Closure $onShellAuthenticationRequest = null,
        public ProgrammaticToolCallingConfig|array|null $programmaticToolCalling = null,
        public ?int $maxToolTurns = null,
        public ServiceTierOptions|array|null $serviceTier = null,
        public ?string $defaultProvider = null,
        public bool $clearDefaultProvider = false,
        public ?bool $enableHostHooks = null,
        public SessionLifecycleMode|string|null $sessionLifecycleMode = null,
        public ?bool $requireRepositoryTrust = null,
        public HostPolicyPreCheckOptions|array|null $hostPolicyPreCheck = null,
        public ?int $maxImagesRetained = null,
        public ?bool $fusionFeedback = null,
        public ?bool $includeAdditionalDirectoryInstructions = null,
        public ?bool $parkOnAutopilotBlock = null,
        public ?array $disabledExtensions = null,
        public ?array $trustedRoots = null,
    ) {
        if ($maxToolTurns !== null && ($maxToolTurns < 0 || $maxToolTurns > 4294967295)) {
            throw new \InvalidArgumentException('maxToolTurns must be an unsigned 32-bit integer.');
        }

        if (is_array($hostPolicyPreCheck)) {
            HostPolicyPreCheckOptions::fromArray($hostPolicyPreCheck);
        }
    }

    /**
     * Create from array data.
     */
    public static function fromArray(#[SensitiveParameter] array $data): self
    {
        $systemMessage = null;
        if (isset($data['systemMessage'])) {
            $systemMessage = $data['systemMessage'] instanceof SystemMessageConfig
                ? $data['systemMessage']
                : SystemMessageConfig::fromArray($data['systemMessage']);
        }

        $toolSearch = null;
        if (isset($data['toolSearch'])) {
            $toolSearch = $data['toolSearch'] instanceof ToolSearchConfig
                ? $data['toolSearch']
                : ToolSearchConfig::fromArray($data['toolSearch']);
        }

        $provider = null;
        if (isset($data['provider'])) {
            $provider = $data['provider'] instanceof ProviderConfig
                ? $data['provider']
                : ProviderConfig::fromArray($data['provider']);
        }

        $capi = null;
        if (isset($data['capi'])) {
            $capi = $data['capi'] instanceof CapiSessionOptions
                ? $data['capi']
                : CapiSessionOptions::fromArray($data['capi']);
        }

        $infiniteSessions = null;
        if (isset($data['infiniteSessions'])) {
            $infiniteSessions = $data['infiniteSessions'] instanceof InfiniteSessionConfig
                ? $data['infiniteSessions']
                : InfiniteSessionConfig::fromArray($data['infiniteSessions']);
        }

        $memory = null;
        if (isset($data['memory'])) {
            $memory = $data['memory'] instanceof MemoryConfiguration
                ? $data['memory']
                : MemoryConfiguration::fromArray($data['memory']);
        }

        $hooks = null;
        if (isset($data['hooks'])) {
            $hooks = $data['hooks'] instanceof SessionHooks
                ? $data['hooks']
                : SessionHooks::fromArray($data['hooks']);
        }

        $modelCapabilities = null;
        if (isset($data['modelCapabilities'])) {
            $modelCapabilities = $data['modelCapabilities'] instanceof ModelCapabilitiesOverride
                ? $data['modelCapabilities']
                : ModelCapabilitiesOverride::fromArray($data['modelCapabilities']);
        }

        $cloud = null;
        if (isset($data['cloud'])) {
            $cloud = $data['cloud'] instanceof CloudSessionOptions
                ? $data['cloud']
                : CloudSessionOptions::fromArray($data['cloud']);
        }

        $extensionInfo = null;
        if (isset($data['extensionInfo'])) {
            $extensionInfo = $data['extensionInfo'] instanceof ExtensionInfo
                ? $data['extensionInfo']
                : ExtensionInfo::fromArray($data['extensionInfo']);
        }

        $extensionSources = null;
        if (isset($data['extensionSources'])) {
            $extensionSources = $data['extensionSources'] instanceof ExtensionSources
                ? $data['extensionSources']
                : ExtensionSources::fromArray($data['extensionSources']);
        }

        $largeOutput = null;
        if (isset($data['largeOutput'])) {
            $largeOutput = $data['largeOutput'] instanceof LargeToolOutputConfig
                ? $data['largeOutput']
                : LargeToolOutputConfig::fromArray($data['largeOutput']);
        }

        $sessionLimits = null;
        if (isset($data['sessionLimits'])) {
            $sessionLimits = $data['sessionLimits'] instanceof SessionLimitsConfig
                ? $data['sessionLimits']
                : SessionLimitsConfig::fromArray($data['sessionLimits']);
        }

        $autopilot = null;
        if (isset($data['autopilot'])) {
            $autopilot = $data['autopilot'] instanceof AutopilotOptions
                ? $data['autopilot']
                : AutopilotOptions::fromArray($data['autopilot']);
        }

        return new self(
            sessionId: $data['sessionId'] ?? null,
            clientName: $data['clientName'] ?? null,
            model: $data['model'] ?? null,
            reasoningEffort: $data['reasoningEffort'] ?? null,
            reasoningSummary: $data['reasoningSummary'] ?? null,
            contextTier: $data['contextTier'] ?? null,
            enableExperimentalMode: $data['enableExperimentalMode'] ?? null,
            modelCapabilities: $modelCapabilities,
            configDir: $data['configDir'] ?? null,
            configDirectory: $data['configDirectory'] ?? null,
            enableConfigDiscovery: $data['enableConfigDiscovery'] ?? null,
            tools: $data['tools'] ?? null,
            commands: $data['commands'] ?? null,
            systemMessage: $systemMessage,
            toolSearch: $toolSearch,
            availableTools: $data['availableTools'] ?? null,
            excludedTools: $data['excludedTools'] ?? null,
            provider: $provider,
            capi: $capi,
            providers: $data['providers'] ?? null,
            models: $data['models'] ?? null,
            serviceTier: isset($data['serviceTier'])
                ? ($data['serviceTier'] instanceof ServiceTierOptions ? $data['serviceTier'] : ServiceTierOptions::fromArray($data['serviceTier']))
                : null,
            defaultProvider: $data['defaultProvider'] ?? null,
            clearDefaultProvider: array_key_exists('defaultProvider', $data) && $data['defaultProvider'] === null,
            onPermissionRequest: $data['onPermissionRequest'] ?? null,
            hostPolicyPreCheck: isset($data['hostPolicyPreCheck'])
                ? ($data['hostPolicyPreCheck'] instanceof HostPolicyPreCheckOptions
                    ? $data['hostPolicyPreCheck']
                    : HostPolicyPreCheckOptions::fromArray($data['hostPolicyPreCheck']))
                : null,
            onUserInputRequest: $data['onUserInputRequest'] ?? null,
            onShellAuthenticationRequest: $data['onShellAuthenticationRequest'] ?? null,
            onElicitationRequest: $data['onElicitationRequest'] ?? null,
            onExitPlanModeRequest: $data['onExitPlanModeRequest'] ?? $data['onExitPlanMode'] ?? null,
            onAutoModeSwitchRequest: $data['onAutoModeSwitchRequest'] ?? $data['onAutoModeSwitch'] ?? null,
            onMcpAuthRequest: $data['onMcpAuthRequest'] ?? $data['on_mcp_auth_request'] ?? null,
            createSessionFsProvider: $data['createSessionFsProvider'] ?? $data['create_session_fs_provider'] ?? null,
            enableSessionTelemetry: $data['enableSessionTelemetry'] ?? null,
            enableGitHubTelemetryForwarding: $data['enableGitHubTelemetryForwarding'] ?? null,
            hooks: $hooks,
            workingDirectory: $data['workingDirectory'] ?? null,
            additionalDirectories: $data['additionalDirectories'] ?? null,
            streaming: $data['streaming'] ?? null,
            includeSubAgentStreamingEvents: $data['includeSubAgentStreamingEvents'] ?? null,
            mcpServers: $data['mcpServers'] ?? null,
            customAgents: $data['customAgents'] ?? null,
            defaultAgent: $data['defaultAgent'] ?? null,
            agent: $data['agent'] ?? null,
            skillDirectories: $data['skillDirectories'] ?? null,
            agentDirectories: $data['agentDirectories'] ?? null,
            hookDirectories: $data['hookDirectories'] ?? null,
            pluginDirectories: $data['pluginDirectories'] ?? null,
            instructionDirectories: $data['instructionDirectories'] ?? null,
            disabledSkills: $data['disabledSkills'] ?? null,
            skipCustomInstructions: $data['skipCustomInstructions'] ?? null,
            customAgentsLocalOnly: $data['customAgentsLocalOnly'] ?? null,
            suppressCustomAgentPrompt: $data['suppressCustomAgentPrompt'] ?? null,
            coauthorEnabled: $data['coauthorEnabled'] ?? null,
            manageScheduleEnabled: $data['manageScheduleEnabled'] ?? null,
            infiniteSessions: $infiniteSessions,
            memory: $memory,
            gitHubToken: $data['gitHubToken'] ?? null,
            cloud: $cloud,
            canvases: $data['canvases'] ?? null,
            canvasHandler: $data['canvasHandler'] ?? null,
            requestCanvasRenderer: $data['requestCanvasRenderer'] ?? null,
            requestExtensions: $data['requestExtensions'] ?? null,
            requireRepositoryTrust: $data['requireRepositoryTrust'] ?? null,
            disabledExtensions: $data['disabledExtensions'] ?? null,
            extensionSources: $extensionSources,
            extensionPaths: $data['extensionPaths'] ?? null,
            extensionInfo: $extensionInfo,
            onEvent: $data['onEvent'] ?? null,
            largeOutput: $largeOutput,
            extensionSdkPath: $data['extensionSdkPath'] ?? null,
            enableMcpApps: $data['enableMcpApps'] ?? null,
            githubMcpToolConfig: isset($data['githubMcpToolConfig'])
                ? ($data['githubMcpToolConfig'] instanceof GitHubMcpToolConfig
                    ? $data['githubMcpToolConfig']
                    : GitHubMcpToolConfig::fromArray($data['githubMcpToolConfig']))
                : null,
            mcpOAuthTokenStorage: $data['mcpOAuthTokenStorage'] ?? null,
            skipEmbeddingRetrieval: $data['skipEmbeddingRetrieval'] ?? null,
            embeddingCacheStorage: $data['embeddingCacheStorage'] ?? null,
            maxImagesRetained: $data['maxImagesRetained'] ?? null,
            organizationCustomInstructions: $data['organizationCustomInstructions'] ?? null,
            enableOnDemandInstructionDiscovery: $data['enableOnDemandInstructionDiscovery'] ?? null,
            includeAdditionalDirectoryInstructions: $data['includeAdditionalDirectoryInstructions'] ?? null,
            enableFileHooks: $data['enableFileHooks'] ?? null,
            enableHostHooks: $data['enableHostHooks'] ?? null,
            sessionLifecycleMode: isset($data['sessionLifecycleMode'])
                ? (is_string($data['sessionLifecycleMode']) ? (SessionLifecycleMode::tryFrom($data['sessionLifecycleMode']) ?? $data['sessionLifecycleMode']) : $data['sessionLifecycleMode'])
                : null,
            enableHostGitOperations: $data['enableHostGitOperations'] ?? null,
            enableSessionStore: $data['enableSessionStore'] ?? null,
            enableSkills: $data['enableSkills'] ?? null,
            displayPrompt: $data['displayPrompt'] ?? null,
            enableCitations: $data['enableCitations'] ?? null,
            excludedBuiltinAgents: $data['excludedBuiltinAgents'] ?? null,
            includedBuiltinAgents: $data['includedBuiltinAgents'] ?? null,
            sessionLimits: $sessionLimits,
            maxToolTurns: $data['maxToolTurns'] ?? null,
            autopilot: $autopilot,
            featureFlags: $data['featureFlags'] ?? null,
            expAssignments: isset($data['expAssignments'])
                ? ($data['expAssignments'] instanceof CopilotExpAssignmentResponse ? $data['expAssignments'] : CopilotExpAssignmentResponse::fromArray($data['expAssignments']))
                : null,
            verbosity: $data['verbosity'] ?? null,
            enableManagedSettings: $data['enableManagedSettings'] ?? null,
            enforceManagedModelDefaults: $data['enforceManagedModelDefaults'] ?? null,
            excludedManagedSettings: $data['excludedManagedSettings'] ?? null,
            allowMultipleToolCalls: $data['allowMultipleToolCalls'] ?? null,
            permissionMode: isset($data['permissionMode'])
                ? (is_string($data['permissionMode']) ? (PermissionMode::tryFrom($data['permissionMode']) ?? $data['permissionMode']) : $data['permissionMode'])
                : null,
            imageGeneration: isset($data['imageGeneration'])
                ? ($data['imageGeneration'] instanceof ImageGenerationConfig ? $data['imageGeneration'] : ImageGenerationConfig::fromArray($data['imageGeneration']))
                : null,
            programmaticToolCalling: isset($data['programmaticToolCalling'])
                ? ($data['programmaticToolCalling'] instanceof ProgrammaticToolCallingConfig ? $data['programmaticToolCalling'] : ProgrammaticToolCallingConfig::fromArray($data['programmaticToolCalling']))
                : null,
            canvasProvider: isset($data['canvasProvider'])
                ? ($data['canvasProvider'] instanceof CanvasProviderIdentity ? $data['canvasProvider'] : CanvasProviderIdentity::fromArray($data['canvasProvider']))
                : null,
            enableFileChangeTracking: $data['enableFileChangeTracking'] ?? null,
            disabledMcpServers: $data['disabledMcpServers'] ?? null,
            managedSettings: isset($data['managedSettings'])
                ? ($data['managedSettings'] instanceof ManagedSettings ? $data['managedSettings'] : ManagedSettings::fromArray($data['managedSettings']))
                : null,
            includedBuiltinSkills: $data['includedBuiltinSkills'] ?? null,
            gitHubTokenProvider: $data['gitHubTokenProvider'] ?? null,
            askUserVariant: isset($data['askUserVariant'])
                ? (is_string($data['askUserVariant']) ? (AskUserVariant::tryFrom($data['askUserVariant']) ?? $data['askUserVariant']) : $data['askUserVariant'])
                : null,
            authClientIdMetadataUrl: $data['authClientIdMetadataUrl'] ?? null,
            managedMcpServers: $data['managedMcpServers'] ?? null,
            refreshCustomInstructions: $data['refreshCustomInstructions'] ?? null,
            diagnostics: $data['diagnostics'] ?? null,
            sandbox: isset($data['sandbox'])
                ? ($data['sandbox'] instanceof SandboxConfig ? $data['sandbox'] : SandboxConfig::fromArray($data['sandbox']))
                : null,
            sandboxConfig: isset($data['sandboxConfig'])
                ? ($data['sandboxConfig'] instanceof SandboxConfig ? $data['sandboxConfig'] : SandboxConfig::fromArray($data['sandboxConfig']))
                : null,
            allowedModels: $data['allowedModels'] ?? null,
            skillProvider: $data['skillProvider'] ?? null,
            sessionFsProvider: $data['sessionFsProvider'] ?? null,
            name: $data['name'] ?? null,
            interactiveUser: $data['interactiveUser'] ?? null,
            trustWorkingDirectory: isset($data['trustWorkingDirectory'])
                ? (is_string($data['trustWorkingDirectory'])
                    ? (WorkingDirectoryTrust::tryFrom($data['trustWorkingDirectory']) ?? $data['trustWorkingDirectory'])
                    : $data['trustWorkingDirectory'])
                : null,
            autoModeRecovery: $data['autoModeRecovery'] ?? null,
            fusionFeedback: $data['fusionFeedback'] ?? null,
            parkOnAutopilotBlock: $data['parkOnAutopilotBlock'] ?? null,
            trustedRoots: isset($data['trustedRoots'])
                ? array_map(
                    fn (TrustedRoot|array $root): TrustedRoot => $root instanceof TrustedRoot ? $root : TrustedRoot::fromArray($root),
                    $data['trustedRoots'],
                )
                : null,
        );
    }

    /**
     * Convert to array.
     */
    public function toArray(): array
    {
        $reasoningEffort = $this->reasoningEffort instanceof ReasoningEffort
            ? $this->reasoningEffort->value
            : $this->reasoningEffort;

        $verbosity = $this->verbosity instanceof Verbosity
            ? $this->verbosity->value
            : $this->verbosity;

        $systemMessage = $this->systemMessage instanceof SystemMessageConfig
            ? $this->systemMessage->toArray()
            : $this->systemMessage;

        $toolSearch = $this->toolSearch instanceof ToolSearchConfig
            ? $this->toolSearch->toArray()
            : $this->toolSearch;

        $provider = $this->provider instanceof ProviderConfig
            ? $this->provider->toArray()
            : $this->provider;

        $capi = $this->capi instanceof CapiSessionOptions
            ? $this->capi->toArray()
            : $this->capi;

        $infiniteSessions = $this->infiniteSessions instanceof InfiniteSessionConfig
            ? $this->infiniteSessions->toArray()
            : $this->infiniteSessions;

        $memory = $this->memory instanceof MemoryConfiguration
            ? $this->memory->toArray()
            : $this->memory;

        $hooks = $this->hooks instanceof SessionHooks
            ? $this->hooks->toArray()
            : $this->hooks;

        $modelCapabilities = $this->modelCapabilities instanceof ModelCapabilitiesOverride
            ? $this->modelCapabilities->toArray()
            : $this->modelCapabilities;

        $cloud = $this->cloud instanceof CloudSessionOptions
            ? $this->cloud->toArray()
            : $this->cloud;

        $extensionInfo = $this->extensionInfo instanceof ExtensionInfo
            ? $this->extensionInfo->toArray()
            : $this->extensionInfo;

        $extensionSources = $this->extensionSources instanceof ExtensionSources
            ? $this->extensionSources->toArray()
            : $this->extensionSources;

        $largeOutput = $this->largeOutput instanceof LargeToolOutputConfig
            ? $this->largeOutput->toArray()
            : $this->largeOutput;

        $sessionLimits = $this->sessionLimits instanceof SessionLimitsConfig
            ? $this->sessionLimits->toArray()
            : $this->sessionLimits;

        $autopilot = $this->autopilot instanceof AutopilotOptions
            ? $this->autopilot->toArray()
            : (is_array($this->autopilot)
                ? array_filter($this->autopilot, fn ($value) => $value !== null)
                : null);
        $autopilot = $autopilot === [] ? null : $autopilot;

        $sandboxConfig = $this->sandboxConfig ?? $this->sandbox;

        $expAssignments = $this->expAssignments instanceof CopilotExpAssignmentResponse
            ? $this->expAssignments->toArray()
            : $this->expAssignments;

        return array_filter([
            'sessionId' => $this->sessionId,
            'clientName' => $this->clientName,
            'model' => $this->model,
            'reasoningEffort' => $reasoningEffort,
            'reasoningSummary' => $this->reasoningSummary,
            'contextTier' => $this->contextTier,
            'enableExperimentalMode' => $this->enableExperimentalMode,
            'modelCapabilities' => $modelCapabilities,
            'configDir' => $this->configDir,
            'configDirectory' => $this->configDirectory,
            'enableConfigDiscovery' => $this->enableConfigDiscovery,
            'tools' => $this->tools,
            'commands' => $this->commands,
            'systemMessage' => $systemMessage,
            'toolSearch' => $toolSearch,
            'availableTools' => $this->availableTools instanceof ToolSet ? $this->availableTools->toArray() : $this->availableTools,
            'excludedTools' => $this->excludedTools instanceof ToolSet ? $this->excludedTools->toArray() : $this->excludedTools,
            'provider' => $provider,
            'capi' => $capi,
            'providers' => $this->providers,
            'models' => $this->models,
            'serviceTier' => $this->serviceTier instanceof ServiceTierOptions ? $this->serviceTier->toArray() : $this->serviceTier,
            'defaultProvider' => $this->defaultProvider,
            'onPermissionRequest' => $this->onPermissionRequest,
            'hostPolicyPreCheck' => $this->hostPolicyPreCheck instanceof HostPolicyPreCheckOptions
                ? $this->hostPolicyPreCheck->toArray()
                : $this->hostPolicyPreCheck,
            'onUserInputRequest' => $this->onUserInputRequest,
            'onShellAuthenticationRequest' => $this->onShellAuthenticationRequest,
            'createSessionFsProvider' => $this->createSessionFsProvider,
            'onElicitationRequest' => $this->onElicitationRequest,
            'onExitPlanModeRequest' => $this->onExitPlanModeRequest,
            'onAutoModeSwitchRequest' => $this->onAutoModeSwitchRequest,
            'enableSessionTelemetry' => $this->enableSessionTelemetry,
            'enableGitHubTelemetryForwarding' => $this->enableGitHubTelemetryForwarding,
            'hooks' => $hooks,
            'workingDirectory' => $this->workingDirectory,
            'trustedRoots' => $this->trustedRoots === null
                ? null
                : array_map(
                    fn (TrustedRoot|array $root): array => $root instanceof TrustedRoot ? $root->toArray() : $root,
                    $this->trustedRoots,
                ),
            'additionalDirectories' => $this->additionalDirectories,
            'streaming' => $this->streaming,
            'includeSubAgentStreamingEvents' => $this->includeSubAgentStreamingEvents,
            'mcpServers' => $this->mcpServers,
            'customAgents' => $this->customAgents,
            'defaultAgent' => $this->defaultAgent,
            'agent' => $this->agent,
            'skillDirectories' => $this->skillDirectories,
            'agentDirectories' => $this->agentDirectories,
            'hookDirectories' => $this->hookDirectories,
            'pluginDirectories' => $this->pluginDirectories,
            'instructionDirectories' => $this->instructionDirectories,
            'disabledSkills' => $this->disabledSkills,
            'skipCustomInstructions' => $this->skipCustomInstructions,
            'customAgentsLocalOnly' => $this->customAgentsLocalOnly,
            'suppressCustomAgentPrompt' => $this->suppressCustomAgentPrompt,
            'coauthorEnabled' => $this->coauthorEnabled,
            'manageScheduleEnabled' => $this->manageScheduleEnabled,
            'infiniteSessions' => $infiniteSessions,
            'memory' => $memory,
            'gitHubToken' => $this->gitHubToken,
            'cloud' => $cloud,
            'trustWorkingDirectory' => $this->trustWorkingDirectory instanceof WorkingDirectoryTrust
                ? $this->trustWorkingDirectory->value
                : $this->trustWorkingDirectory,
            'canvases' => $this->canvases === null
                ? null
                : array_map(
                    fn (CanvasDeclaration|array $canvas) => $canvas instanceof CanvasDeclaration
                        ? $canvas->toArray()
                        : $canvas,
                    $this->canvases,
                ),
            'canvasHandler' => $this->canvasHandler,
            'requestCanvasRenderer' => $this->requestCanvasRenderer,
            'requestExtensions' => $this->requestExtensions,
            'requireRepositoryTrust' => $this->requireRepositoryTrust,
            'disabledExtensions' => $this->disabledExtensions,
            'extensionSources' => $extensionSources,
            'extensionPaths' => $this->extensionPaths,
            'extensionInfo' => $extensionInfo,
            'onEvent' => $this->onEvent,
            'largeOutput' => $largeOutput,
            'extensionSdkPath' => $this->extensionSdkPath,
            'enableMcpApps' => $this->enableMcpApps,
            'githubMcpToolConfig' => $this->githubMcpToolConfig instanceof GitHubMcpToolConfig
                ? $this->githubMcpToolConfig->toArray()
                : $this->githubMcpToolConfig,
            'mcpOAuthTokenStorage' => $this->mcpOAuthTokenStorage,
            'skipEmbeddingRetrieval' => $this->skipEmbeddingRetrieval,
            'embeddingCacheStorage' => $this->embeddingCacheStorage,
            'maxImagesRetained' => $this->maxImagesRetained,
            'organizationCustomInstructions' => $this->organizationCustomInstructions,
            'enableOnDemandInstructionDiscovery' => $this->enableOnDemandInstructionDiscovery,
            'includeAdditionalDirectoryInstructions' => $this->includeAdditionalDirectoryInstructions,
            'enableFileHooks' => $this->enableFileHooks,
            'enableHostHooks' => $this->enableHostHooks,
            'sessionLifecycleMode' => $this->sessionLifecycleMode instanceof SessionLifecycleMode ? $this->sessionLifecycleMode->value : $this->sessionLifecycleMode,
            'enableHostGitOperations' => $this->enableHostGitOperations,
            'enableSessionStore' => $this->enableSessionStore,
            'enableSkills' => $this->enableSkills,
            'displayPrompt' => $this->displayPrompt,
            'enableCitations' => $this->enableCitations,
            'excludedBuiltinAgents' => $this->excludedBuiltinAgents,
            'includedBuiltinAgents' => $this->includedBuiltinAgents,
            'sessionLimits' => $sessionLimits,
            'maxToolTurns' => $this->maxToolTurns,
            'autopilot' => $autopilot,
            'featureFlags' => $this->featureFlags,
            'expAssignments' => $expAssignments,
            'verbosity' => $verbosity,
            'enableManagedSettings' => $this->enableManagedSettings,
            'enforceManagedModelDefaults' => $this->enforceManagedModelDefaults,
            'excludedManagedSettings' => $this->excludedManagedSettings,
            'allowMultipleToolCalls' => $this->allowMultipleToolCalls,
            'permissionMode' => $this->permissionMode instanceof PermissionMode ? $this->permissionMode->value : $this->permissionMode,
            'imageGeneration' => $this->imageGeneration instanceof ImageGenerationConfig
                ? $this->imageGeneration->toArray()
                : $this->imageGeneration,
            'programmaticToolCalling' => $this->programmaticToolCalling instanceof ProgrammaticToolCallingConfig
                ? $this->programmaticToolCalling->toArray()
                : $this->programmaticToolCalling,
            'canvasProvider' => $this->canvasProvider instanceof CanvasProviderIdentity
                ? $this->canvasProvider->toArray()
                : $this->canvasProvider,
            'enableFileChangeTracking' => $this->enableFileChangeTracking,
            'disabledMcpServers' => $this->disabledMcpServers,
            'managedSettings' => $this->managedSettings instanceof ManagedSettings
                ? $this->managedSettings->toArray()
                : $this->managedSettings,
            'includedBuiltinSkills' => $this->includedBuiltinSkills,
            'askUserVariant' => $this->askUserVariant instanceof AskUserVariant ? $this->askUserVariant->value : $this->askUserVariant,
            'authClientIdMetadataUrl' => $this->authClientIdMetadataUrl,
            'managedMcpServers' => $this->managedMcpServers === null
                ? null
                : array_map(
                    fn (ManagedMcpServerConfig|array $server) => $server instanceof ManagedMcpServerConfig
                        ? $server->toArray()
                        : $server,
                    $this->managedMcpServers,
                ),
            'refreshCustomInstructions' => $this->refreshCustomInstructions,
            'diagnostics' => $this->diagnostics,
            'sandboxConfig' => $sandboxConfig instanceof SandboxConfig ? $sandboxConfig->toArray() : $sandboxConfig,
            'allowedModels' => $this->allowedModels,
            'name' => $this->name,
            'interactiveUser' => $this->interactiveUser,
            'autoModeRecovery' => $this->autoModeRecovery,
            'fusionFeedback' => $this->fusionFeedback,
            'parkOnAutopilotBlock' => $this->parkOnAutopilotBlock,
        ], fn ($value, $key) => $value !== null || ($key === 'defaultProvider' && $this->clearDefaultProvider), ARRAY_FILTER_USE_BOTH);
    }
}
