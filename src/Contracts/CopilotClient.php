<?php

declare(strict_types=1);

namespace Revolution\Copilot\Contracts;

use Revolution\Copilot\AhpHost;
use Revolution\Copilot\Exceptions\JsonRpcException;
use Revolution\Copilot\Rpc\ServerRpc;
use Revolution\Copilot\Types\AhpHostAuthentication;
use Revolution\Copilot\Types\GetAuthStatusResponse;
use Revolution\Copilot\Types\GetStatusResponse;
use Revolution\Copilot\Types\ModelInfo;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\Rpc\DecisionModelInfo;
use Revolution\Copilot\Types\Rpc\HostGitHubEnvironmentOptions;
use Revolution\Copilot\Types\Rpc\HostLocalServerOptions;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\SessionLifecycleEvent;
use Revolution\Copilot\Types\SessionListFilter;
use Revolution\Copilot\Types\SessionMetadata;
use Throwable;

/**
 * Main client for interacting with the Copilot CLI.
 */
interface CopilotClient
{
    /**
     * Start the CLI server and establish connection.
     */
    public function start(): static;

    /**
     * Typed server-scoped RPC methods.
     */
    public function rpc(): ServerRpc;

    /**
     * Start an AHP listener and configure its admission and session callbacks.
     *
     * @param  AhpHostAuthentication|array{mode: string, requireIdentity?: string, authenticate?: callable}  $authentication
     * @param  array<string>|null  $workspaces
     * @param  array<string>|null  $homeWorkingRoots
     */
    public function startAhpHost(
        AhpHostAuthentication|array $authentication,
        ?string $computeId = null,
        HostLocalServerOptions|array|null $localServer = null,
        HostGitHubEnvironmentOptions|array|null $githubEnvironment = null,
        ?bool $allowCreatingNewSessions = null,
        ?callable $createSession = null,
        ?callable $resumeSession = null,
        ?callable $onSessionReleased = null,
        ?string $workspace = null,
        ?array $workspaces = null,
        ?array $homeWorkingRoots = null,
    ): AhpHost;

    /**
     * Create a new conversation session.
     *
     * An onPermissionRequest handler is required in the config.
     *
     * @throws JsonRpcException
     */
    public function createSession(SessionConfig|array $config): CopilotSession;

    /**
     * Resume an existing session.
     *
     * An onPermissionRequest handler is required in the config.
     *
     * @throws JsonRpcException
     */
    public function resumeSession(string $sessionId, ResumeSessionConfig|array $config): CopilotSession;

    /**
     * Send a ping to verify connectivity.
     *
     * @return array{message: string, timestamp: int, protocolVersion?: int}
     *
     * @throws JsonRpcException
     */
    public function ping(?string $message = null): array;

    /**
     * Get CLI status including version and protocol information.
     *
     * @throws JsonRpcException
     */
    public function getStatus(): GetStatusResponse;

    /**
     * Get current authentication status.
     *
     * @throws JsonRpcException
     */
    public function getAuthStatus(): GetAuthStatusResponse;

    /**
     * Set a custom handler for listing available models (for BYOK mode).
     *
     * When set, listModels() calls this callback instead of querying the CLI server.
     * Pass null to remove the handler and revert to the default CLI server behaviour.
     */
    public function listModelsUsing(?callable $callback = null): static;

    /**
     * List available models with their metadata.
     *
     * @return array<ModelInfo>
     *
     * @throws JsonRpcException
     */
    public function listModels(): array;

    /**
     * List available decision models.
     *
     * Always queries the runtime, including when a custom listModelsUsing()
     * handler is set. Starts the client if needed.
     *
     * @return array<DecisionModelInfo>
     *
     * @throws Throwable
     *
     * @experimental
     */
    public function listDecisionModels(): array;

    /**
     * List all available sessions.
     *
     * @param  SessionListFilter|array{cwd?: string, gitRoot?: string, repository?: string, branch?: string}|null  $filter
     * @return array<SessionMetadata>
     *
     * @throws JsonRpcException
     */
    public function listSessions(SessionListFilter|array|null $filter = null): array;

    /**
     * Get metadata for a specific session by ID.
     *
     * This provides an efficient O(1) lookup of a single session's metadata
     * instead of listing all sessions. Returns null if the session is not found.
     *
     * @throws JsonRpcException
     */
    public function getSessionMetadata(string $sessionId): ?SessionMetadata;

    /**
     * Gets the foreground session ID in TUI+server mode.
     *
     * @throws JsonRpcException
     */
    public function getForegroundSessionId(): ?string;

    /**
     * Sets the foreground session in TUI+server mode.
     *
     * @throws JsonRpcException
     */
    public function setForegroundSessionId(string $sessionId): void;

    /**
     * Subscribes to session lifecycle events.
     *
     * @param  callable(SessionLifecycleEvent): void  $handler
     * @return callable(): void A function that, when called, unsubscribes the handler
     */
    public function onLifecycle(callable $handler): callable;

    /**
     * Stop the CLI server and close all sessions.
     *
     * @return array<Throwable> Errors encountered during cleanup
     */
    public function stop(): array;
}
