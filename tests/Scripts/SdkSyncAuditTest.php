<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;

require_once dirname(__DIR__, 2).'/.github/scripts/check-sdk-sync.php';

function withSdkSyncFixture(Closure $test): void
{
    $root = sys_get_temp_dir().'/sdk-sync-audit-'.bin2hex(random_bytes(8));
    $write = function (string $path, string $source) use ($root): void {
        if (! is_dir(dirname($root.'/'.$path))) {
            mkdir(dirname($root.'/'.$path), 0700, true);
        }

        file_put_contents($root.'/'.$path, $source);
    };

    $write('copilot-sdk/nodejs/src/types.ts', <<<'TS'
        export interface SessionToolOptions {
            search?: ToolSearchConfig;
            programmaticToolCalling?: ProgrammaticToolCallingConfig;
        }
        export interface SessionOptionsBase {
            model?: string;
            tools?: SessionToolOptions;
            settings?: {
                nestedProperty: string;
            };
            handler?: (
                input: {
                    nestedInput: string;
                }
            ) => void;
        }
        export interface CreateSessionOptions extends SessionOptionsBase {
            sessionId?: string;
        }
        export interface ResumeSessionOptions extends SessionOptionsBase {
            continuePendingWork?: boolean;
        }
        export interface ClientGitHubOptions {
            token?: string;
            useLoggedInUser?: boolean;
        }
        export interface ClientObservabilityOptions {
            logLevel?: string;
            onGetTraceContext?: string;
        }
        export interface ClientModelOptions {
            onListModels?: string;
            requestHandler?: string;
        }
        export interface CopilotClientOptions {
            github?: ClientGitHubOptions;
            observability?: ClientObservabilityOptions;
            models?: ClientModelOptions;
            clientInfo?: object;
            _internalConnection?: object;
            internalTestOptions?: object;
        }
        export interface SessionHooks {
            onPreToolUse?: () => void;
        }
        TS);
    $write('copilot-sdk/nodejs/src/generated/rpc.ts', <<<'TS'
        export interface ExistingRequest { changedProperty: string; }
        export interface MissingRequest {}
        export interface TsOnlyRequest {}
        export interface CoveredContentExclusionParams {}
        export interface CoveredContentExclusionResult { result: NestedCoveredResult; }
        export interface CoveredGitHubAuthResult {}
        export interface NestedCoveredResult {}
        export interface InternalGitHubAuthResult {}
        export interface InternalSendAndWaitParams {}
        export interface InternalSendAndWaitResult {}
        export type MixedAlias = "one" | ExistingRequest;
        export interface Extension {}
        export type ExistingEnum = "one" | "two";
        export type MissingEnum =
            | "one"
            | "two";
        export type TsOnlyEnum = "only";
        export enum NativeEnum {
            First = "first",
        }
        export type JsonValue = unknown;
        export function createServerRpc(connection: MessageConnection) {
            return {
                ping: async () => connection.sendRequest("ping", {}),
                models: {
                    list: async () => connection.sendRequest("models.list", {}),
                    update: async () => connection.sendRequest("models.update", {}),
                },
            };
        }
        export function createInternalServerRpc(connection: MessageConnection) {
            return {
                agentRegistry: {
                    spawn: async () => connection.sendRequest("agentRegistry.spawn", {}),
                },
            };
        }
        export function createSessionRpc(connection: MessageConnection, sessionId: string) {
            return {
                suspend: async () => connection.sendRequest("session.suspend", { sessionId }),
                model: {
                    set: async () => connection.sendRequest("session.model.set", { sessionId }),
                },
                contentExclusion: {
                    checkPaths: async (params: CoveredContentExclusionParams): Promise<CoveredContentExclusionResult> =>
                        connection.sendRequest("session.contentExclusion.checkPaths", params),
                },
                gitHubAuth: {
                    getStatus: async (params: SessionGitHubAuthGetStatusParams): Promise<CoveredGitHubAuthResult> =>
                        connection.sendRequest("session.gitHubAuth.getStatus", params),
                },
            };
        }
        export function createInternalSessionRpc(connection: MessageConnection, sessionId: string) {
            return {
                internal: async () => connection.sendRequest("session.internal", { sessionId }),
                sendAndWait: async (params: InternalSendAndWaitParams): Promise<InternalSendAndWaitResult> =>
                    connection.sendRequest("session.sendAndWait", params),
                gitHubAuth: {
                    getAllAuthAvailable: async (): Promise<InternalGitHubAuthResult[]> =>
                        connection.sendRequest("session.gitHubAuth.getAllAuthAvailable", {}),
                },
            };
        }
        TS);
    $write('copilot-sdk/python/copilot/_generated/rpc.py', <<<'PY'
        class ExistingRequest:
            pass
        class MissingRequest:
            pass
        class CoveredContentExclusionParams:
            pass
        class CoveredContentExclusionResult:
            pass
        class CoveredGitHubAuthResult:
            pass
        class NestedCoveredResult:
            pass
        class InternalGitHubAuthResult:
            pass
        class InternalSendAndWaitParams:
            pass
        class InternalSendAndWaitResult:
            pass
        class PythonOnlyResult:
            pass
        class MixedAlias:
            pass
        class ExistingEnum(Enum):
            pass
        class MissingEnum(Enum):
            pass
        class PythonOnlyEnum(str, Enum):
            pass
        class ServerModelsApi:
            async def list(self):
                return await self._client.request("models.list", {})
        class ServerRpc:
            def __init__(self, client):
                self.models = ServerModelsApi(client)
            async def ping(self):
                return await self._client.request("ping", {})
        class _InternalServerAccountApi:
            pass
        class _InternalServerRpc:
            def __init__(self, client):
                self.account = _InternalServerAccountApi(client)
            async def spawn_agent(self):
                return await self._client.request("agentRegistry.spawn", {})
        class SessionRpc:
            async def suspend(self):
                return await self._client.request("session.suspend", {})
            async def set_model(self):
                return await self._client.request("session.model.set", {})
            async def check_paths(self):
                return await self._client.request("session.contentExclusion.checkPaths", {})
            async def get_status(self):
                return await self._client.request("session.gitHubAuth.getStatus", {})
        class InternalSessionGitHubAuthApi:
            async def get_all_auth_available(self):
                return await self._client.request("session.gitHubAuth.getAllAuthAvailable", {})
        class _InternalSessionRpc:
            def __init__(self, client):
                self.git_hub_auth = InternalSessionGitHubAuthApi(client)
            async def internal(self):
                return await self._client.request("session.internal", {})
            async def send_and_wait(self):
                return await self._client.request("session.sendAndWait", {})
        PY);
    $java = 'copilot-sdk/java/sdk/src/generated/java/com/microsoft/copilot/generated/rpc';

    foreach ([
        'ExistingParams',
        'MissingParams',
        'JavaOnly',
        'Extension',
        'ServerModelsApi',
        'SessionModelApi',
        'SessionModelSetParams',
        'CoveredJavaResult',
        'CoveredGitHubAuthResult',
        'SessionGitHubAuthGetStatusParams',
        'SessionInternalResult',
        'ServerAgentRegistryApi',
        'ServerMissingApi',
        'SessionMissingApi',
    ] as $name) {
        $write("$java/$name.java", "public class $name {}");
    }

    $write("$java/SessionModelApi.java", <<<'JAVA'
        import java.util.concurrent.CompletableFuture;
        public final class SessionModelApi {
            private final RpcCaller caller;
            public CompletableFuture<CoveredJavaResult> set(SessionModelSetParams params) {
                return caller.invoke("session.model.set", params, CoveredJavaResult.class);
            }
        }
        JAVA);
    $write("$java/SessionGitHubAuthApi.java", <<<'JAVA'
        import java.util.concurrent.CompletableFuture;
        public final class SessionGitHubAuthApi {
            private final RpcCaller caller;
            public CompletableFuture<CoveredGitHubAuthResult> getStatus(SessionGitHubAuthGetStatusParams params) {
                return caller.invoke("session.gitHubAuth.getStatus", params, CoveredGitHubAuthResult.class);
            }
        }
        JAVA);
    $write("$java/SessionContentExclusionApi.java", <<<'JAVA'
        import java.util.concurrent.CompletableFuture;
        public final class SessionContentExclusionApi {
            private final RpcCaller caller;
            public CompletableFuture<CoveredContentExclusionResult> checkPaths(CoveredContentExclusionParams params) {
                return caller.invoke("session.contentExclusion.checkPaths", params, CoveredContentExclusionResult.class);
            }
        }
        JAVA);
    $write("$java/SessionInternalApi.java", <<<'JAVA'
        import java.util.concurrent.CompletableFuture;
        public final class SessionInternalApi {
            private final RpcCaller caller;
            public CompletableFuture<SessionInternalResult> call() {
                return caller.invoke("session.internal", java.util.Map.of(), SessionInternalResult.class);
            }
        }
        JAVA);
    $write("$java/ServerAgentRegistryApi.java", <<<'JAVA'
        import java.util.concurrent.CompletableFuture;
        public final class ServerAgentRegistryApi {
            private final RpcCaller caller;
            public CompletableFuture<Void> spawn() {
                return caller.invoke("agentRegistry.spawn", java.util.Map.of(), Void.class);
            }
        }
        JAVA);

    foreach ([
        'ExistingEnum',
        'MissingEnum',
        'JavaOnlyEnum',
        'ProviderConfigWireApi',
        'ProviderEndpointWireApi',
    ] as $name) {
        $write("$java/$name.java", "public enum $name {}");
    }

    $write('copilot-sdk/nodejs/src/generated/session-events.ts', <<<'TS'
        export type SessionEvent =
          | StartEvent
          | NewEvent;
        export interface StartEvent {
            type: "session.start";
            data: { type: "nested.payload" };
        }
        export interface NewEvent {
            type: "session.new_event";
        }
        TS);
    $write('src/Enums/SessionEventType.php', <<<'PHP'
        <?php
        enum SessionEventType: string {
            case SESSION_START = 'session.start';
            case LEGACY = 'session.legacy';
        }
        PHP);
    $write('src/Types/Rpc/ExistingRequest.php', '<?php readonly class ExistingRequest {}');
    $write('src/Types/Rpc/ExtensionInfo.php', '<?php readonly class ExtensionInfo {}');
    $write('src/Enums/ExistingEnum.php', '<?php enum ExistingEnum: string {}');
    $write('src/Enums/ProviderConfigWireApi.php', '<?php enum ProviderConfigWireApi: string {}');
    $write('src/Enums/ProviderEndpointWireApi.php', '<?php enum ProviderEndpointWireApi: string {}');
    $write('src/Rpc/ServerRpc.php', <<<'PHP'
        <?php
        class ServerRpc {
            public function ping() { return $this->client->request('ping', []); }
            public function models() { return new PendingServerModels($this->client); }
            // $this->client->request('models.update', []);
        }
        PHP);
    $write('src/Rpc/PendingServerModels.php', <<<'PHP'
        <?php
        class PendingServerModels {
            public function list() { return $this->client->request('models.list', []); }
        }
        PHP);
    $write('src/Rpc/PendingServerAccount.php', <<<'PHP'
        <?php
        class PendingServerAccount {
        }
        PHP);
    $write('src/Rpc/SessionRpc.php', <<<'PHP'
        <?php
        class SessionRpc {
            public function suspend() { return $this->client->request('session.suspend', []); }
            public function model() { return new PendingModel($this->client); }
            public function contentExclusion() { return new PendingSessionContentExclusion($this->client); }
            public function gitHubAuth() { return new PendingSessionAuth($this->client); }
        }
        PHP);
    $write('src/Rpc/PendingModel.php', <<<'PHP'
        <?php
        class PendingModel {
            public function set() { return $this->client->request('session.model.set', []); }
        }
        PHP);
    $write('src/Rpc/PendingSessionContentExclusion.php', <<<'PHP'
        <?php
        class PendingSessionContentExclusion {
            public function checkPaths() { return $this->client->request('session.contentExclusion.checkPaths', []); }
        }
        PHP);
    $write('src/Rpc/PendingSessionAuth.php', <<<'PHP'
        <?php
        class PendingSessionAuth {
            public function getStatus() { return $this->client->request('session.gitHubAuth.getStatus', []); }
        }
        PHP);
    $write('src/Types/SessionConfig.php', <<<'PHP'
        <?php
        readonly class SessionConfig {
            public function __construct(
                public ?string $model = null,
                public ?array $settings = null,
                public ?Closure $handler = null,
                public ?string $sessionId = null,
                public ?array $toolSearch = null,
                public ?array $programmaticToolCalling = null,
            ) {}
        }
        PHP);
    $write('src/Types/ResumeSessionConfig.php', <<<'PHP'
        <?php
        readonly class ResumeSessionConfig {
            public function __construct(
                public ?string $model = null,
                public ?array $settings = null,
                public ?Closure $handler = null,
                public ?bool $continuePendingWork = null,
                public ?array $toolSearch = null,
                public ?array $programmaticToolCalling = null,
            ) {}
        }
        PHP);
    $write('src/Types/SessionHooks.php', '<?php readonly class SessionHooks { public ?Closure $onPreToolUse; }');
    $write('src/Concerns/Session/HasHooks.php', <<<'PHP'
        <?php
        trait HasHooks {
            public function invoke() {
                return ['preToolUse' => $this->hooks->onPreToolUse];
            }
        }
        PHP);
    $write('src/Client.php', <<<'PHP'
        <?php
        class Client {
            public function __construct(array $options) {
                data_get($options, 'github_token');
                data_get($options, 'use_logged_in_user', false);
                $options['log_level'];
                array_key_exists('requestHandler', $options);
                $this->rpcClient->request('session.options.update', []);
            }
        }
        PHP);
    $write('src/Session.php', <<<'PHP'
        <?php
        class Session {
            public function send() { return $this->client->request('session.send', []); }
            public function abort() { return $this->client->request('session.abort', []); }
        }
        PHP);
    $write('src/Concerns/Session/Handlers.php', '<?php trait Handlers {}');
    $write('src/Concerns/Client/Options.php', <<<'PHP'
        <?php
        trait Options {
            public function logLevel() { return $this->options['log_level']; }
        }
        PHP);
    $write('src/CopilotManager.php', <<<'PHP'
        <?php
        class CopilotManager {
            public function client() {
                return [
                    'github_token' => null,
                    'use_logged_in_user' => null,
                    'log_level' => 'info',
                    ...Arr::only($this->config, ['requestHandler']),
                ];
            }
            public function useStdio() {
                return Arr::only($config, ['github_token', 'use_logged_in_user', 'log_level', 'requestHandler']);
            }
        }
        PHP);

    try {
        $test(new SdkSyncAudit($root), $write, $root);
    } finally {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            if ($file->isDir()) {
                rmdir($file->getPathname());
            } else {
                unlink($file->getPathname());
            }
        }

        rmdir($root);
    }
}

describe('SDK sync structural audit', function () {
    it('omits type and enum inventories from the structural report', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit): void {
            $report = $audit->report();

            expect(array_keys($report))->toBe([
                'schema_version',
                'scope',
                'rpc_method_exclusions',
                'rpc_method_inclusions',
                'client_option_exclusions',
                'client_option_aliases',
                'session_option_aliases',
                'rpc_api_coverage',
                'missing_rpc_apis',
                'rpc_methods',
                'session_config',
                'resume_session_config',
                'client_options',
                'hooks',
                'session_event_types',
            ]);
        });
    });

    it('maps Java RPC API groups to Pending files without treating enum names as APIs', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit): void {
            $report = $audit->report();

            expect(array_column($report['missing_rpc_apis'], 'name'))->toBe(['ServerMissingApi', 'SessionMissingApi']);
            expect($report['missing_rpc_apis'][0]['expected_file'])->toBe('src/Rpc/PendingServerMissing.php');
            expect($report['missing_rpc_apis'][1]['expected_file'])->toBe('src/Rpc/PendingMissing.php');
            expect(array_column($report['missing_rpc_apis'], 'name'))
                ->not->toContain('ProviderConfigWireApi', 'ProviderEndpointWireApi');
        });
    });

    it('does not require local RPC type or enum files to detect structural gaps', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write, string $root): void {
            foreach ([
                'src/Types/Rpc/ExistingRequest.php',
                'src/Types/Rpc/ExtensionInfo.php',
                'src/Enums/ExistingEnum.php',
                'src/Enums/ProviderConfigWireApi.php',
                'src/Enums/ProviderEndpointWireApi.php',
            ] as $path) {
                unlink($root.'/'.$path);
            }

            $report = $audit->report();

            expect(array_column($report['missing_rpc_apis'], 'name'))->toBe(['ServerMissingApi', 'SessionMissingApi']);
            expect($report['rpc_methods']['ServerRpc']['missing'])->toBe(['models.update']);
            expect($report['session_config']['missing'])->toBe([]);
        });
    });

    it('does not require upstream type or enum declarations to compare RPC methods', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write, string $root): void {
            $typescriptPath = 'copilot-sdk/nodejs/src/generated/rpc.ts';
            $typescript = file_get_contents($root.'/'.$typescriptPath);
            $write($typescriptPath, substr($typescript, strpos($typescript, 'export function createServerRpc')));

            $pythonPath = 'copilot-sdk/python/copilot/_generated/rpc.py';
            $python = file_get_contents($root.'/'.$pythonPath);
            $write($pythonPath, substr($python, strpos($python, 'class ServerModelsApi:')));

            $java = 'copilot-sdk/java/sdk/src/generated/java/com/microsoft/copilot/generated/rpc';

            foreach ([
                'ExistingEnum',
                'MissingEnum',
                'JavaOnlyEnum',
                'ProviderConfigWireApi',
                'ProviderEndpointWireApi',
            ] as $name) {
                unlink("$root/$java/$name.java");
            }

            $report = $audit->report();

            expect($report['rpc_methods']['ServerRpc']['missing'])->toBe(['models.update']);
            expect($report['rpc_methods']['SessionRpc']['missing'])->toBe([]);
            expect(array_column($report['missing_rpc_apis'], 'name'))->toBe(['ServerMissingApi', 'SessionMissingApi']);
        });
    });

    it('includes inherited configuration properties but ignores nested fields and callback arguments', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write): void {
            $write('src/Types/ResumeSessionConfig.php', '<?php class ResumeSessionConfig { public ?string $model; public ?array $settings; public ?Closure $handler; public ?array $toolSearch; public ?array $programmaticToolCalling; public ?bool $legacy; }');

            $report = $audit->report();

            expect($report['session_config']['missing'])->toBe([]);
            expect($report['session_config']['local_only'])->toBe([]);
            expect($report['resume_session_config']['missing'])->toBe(['continuePendingWork']);
            expect($report['resume_session_config']['local_only'])->toBe(['legacy']);
        });
    });

    it('expands grouped session options and reports missing members by group', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write, string $root): void {
            // tools.search is covered through the toolSearch alias and
            // tools.programmaticToolCalling by name, so nothing is missing.
            expect($audit->report()['session_config']['missing'])->toBe([]);

            $path = 'copilot-sdk/nodejs/src/types.ts';
            $write($path, str_replace(
                'programmaticToolCalling?: ProgrammaticToolCallingConfig;',
                "programmaticToolCalling?: ProgrammaticToolCallingConfig;\n            newToolOption?: boolean;",
                file_get_contents($root.'/'.$path),
            ));

            $report = $audit->report();

            expect($report['session_config']['missing'])->toBe(['tools.newToolOption']);
            expect($report['resume_session_config']['missing'])->toBe(['tools.newToolOption']);
        });
    });

    it('maps the host policy pre-check option to both flattened session configs', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write, string $root): void {
            $path = 'copilot-sdk/nodejs/src/types.ts';
            $types = file_get_contents($root.'/'.$path);
            $types = str_replace(
                'export interface SessionOptionsBase {',
                <<<'TS'
                    export interface HostPolicyPreCheckOptions {
                        policyRevision: number;
                        onRequest: (request: object) => object;
                    }
                    export interface SessionPermissionOptions {
                        hostPolicyPreCheck?: HostPolicyPreCheckOptions;
                    }
                    export interface SessionOptionsBase {
                        permissions?: SessionPermissionOptions;
                    TS,
                $types,
            );
            $write($path, $types);

            foreach (['SessionConfig', 'ResumeSessionConfig'] as $name) {
                $path = "src/Types/$name.php";
                $write($path, str_replace(
                    'public ?string $model = null,',
                    'public ?string $model = null, public ?array $hostPolicyPreCheck = null,',
                    file_get_contents($root.'/'.$path),
                ));
            }

            $report = $audit->report();

            expect($report['session_option_aliases']['permissions.hostPolicyPreCheck'])->toBe('hostPolicyPreCheck');
            expect($report['session_config']['missing'])->toBe([]);
            expect($report['resume_session_config']['missing'])->toBe([]);

            foreach (['SessionConfig', 'ResumeSessionConfig'] as $name) {
                $path = "src/Types/$name.php";
                $write($path, str_replace(
                    'public ?string $model = null, public ?array $hostPolicyPreCheck = null,',
                    'public ?string $model = null,',
                    file_get_contents($root.'/'.$path),
                ));
            }

            $report = $audit->report();

            expect($report['session_config']['missing'])->toBe(['permissions.hostPolicyPreCheck']);
            expect($report['resume_session_config']['missing'])->toBe(['permissions.hostPolicyPreCheck']);
        });
    });

    it('checks reachable nested RPC methods and retains language disagreement for verification', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write): void {
            $write('src/Rpc/PendingModel.php', '<?php class PendingModel { public function old() { return $this->client->request("session.model.old", []); } }');

            $methods = $audit->report()['rpc_methods'];

            expect($methods['ServerRpc']['language_differences']['missing'])->toBe(['models.update']);
            expect($methods['ServerRpc']['local_only'])->toBe([]);
            expect($methods['ServerRpc']['missing'])->not->toContain('agentRegistry.spawn');
            expect($methods['ServerRpc']['language_differences']['missing'])->not->toContain('agentRegistry.spawn');
            expect($methods['SessionRpc']['missing'])->toBe(['session.model.set']);
            expect($methods['SessionRpc']['missing'])->not->toContain('session.sendAndWait');
            expect($methods['SessionRpc']['local_only'])->toBe(['session.model.old']);
            expect($audit->report()['rpc_method_exclusions'])->toBe([
                'agentRegistry.spawn' => 'Experimental controller-local API with no identified Laravel use case (discussion #455)',
            ]);
        });
    });

    it('recognizes API groups covered by split RPC files and excludes internal or intentionally omitted APIs', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit): void {
            $report = $audit->report();
            $apiCoverage = array_column($report['rpc_api_coverage'], null, 'name');

            expect($apiCoverage['SessionContentExclusionApi']['status'])->toBe('covered_by_rpc_methods');
            expect($apiCoverage['SessionGitHubAuthApi']['methods'][0]['local_files'])->toBe(['src/Rpc/PendingSessionAuth.php']);
            expect($apiCoverage['SessionInternalApi']['status'])->toBe('internal_only');
            expect($apiCoverage['ServerAgentRegistryApi']['status'])->toBe('excluded_methods');
            expect(array_column($report['missing_rpc_apis'], 'name'))
                ->not->toContain('SessionContentExclusionApi', 'SessionGitHubAuthApi', 'SessionInternalApi', 'ServerAgentRegistryApi');
        });
    });

    it('recognizes RPC methods implemented by client and session entry points', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write, string $root): void {
            $typescriptPath = 'copilot-sdk/nodejs/src/generated/rpc.ts';
            $typescript = file_get_contents($root.'/'.$typescriptPath);
            $write($typescriptPath, str_replace(
                'suspend: async () => connection.sendRequest("session.suspend", { sessionId }),',
                <<<'TS'
                    suspend: async () => connection.sendRequest("session.suspend", { sessionId }),
                    send: async () => connection.sendRequest("session.send", { sessionId }),
                    abort: async () => connection.sendRequest("session.abort", { sessionId }),
                    updateOptions: async () => connection.sendRequest("session.options.update", { sessionId }),
                    disablePlugin: async () => connection.sendRequest("session.plugins.disable", { sessionId }),
                    updatePlugin: async () => connection.sendRequest("session.plugins.update", { sessionId }),
                    TS,
                $typescript,
            ));

            $pythonPath = 'copilot-sdk/python/copilot/_generated/rpc.py';
            $python = file_get_contents($root.'/'.$pythonPath);
            $write($pythonPath, str_replace(
                'return await self._client.request("session.suspend", {})',
                <<<'PY'
                    return await self._client.request("session.suspend", {})
                        async def send(self):
                            return await self._client.request("session.send", {})
                        async def abort(self):
                            return await self._client.request("session.abort", {})
                        async def update_options(self):
                            return await self._client.request("session.options.update", {})
                        async def disable_plugin(self):
                            return await self._client.request("session.plugins.disable", {})
                        async def update_plugin(self):
                            return await self._client.request("session.plugins.update", {})
                    PY,
                $python,
            ));

            $sessionRpcPath = 'src/Rpc/SessionRpc.php';
            $sessionRpc = file_get_contents($root.'/'.$sessionRpcPath);
            $write($sessionRpcPath, str_replace(
                'public function model()',
                'public function internal() { return $this->client->request("session.internal", []); }'.PHP_EOL.
                    '    public function plugins() { return new PendingPlugins($this->client); }'.PHP_EOL.
                    '    public function model()',
                $sessionRpc,
            ));
            $serverRpcPath = 'src/Rpc/ServerRpc.php';
            $serverRpc = file_get_contents($root.'/'.$serverRpcPath);
            $write($serverRpcPath, str_replace(
                'public function models()',
                'public function account() { return new PendingServerAccount($this->client); }'.PHP_EOL.
                    '    public function models()',
                $serverRpc,
            ));
            $write('src/Rpc/PendingPlugins.php', <<<'PHP'
                <?php
                class PendingPlugins {
                    public function disable() { $this->notify('session.plugins.disable', []); }
                    public function update() { $this->request('session.plugins.update', []); }
                }
                PHP);

            $methods = $audit->report()['rpc_methods']['SessionRpc'];

            expect($methods['missing'])->toBe([]);
            expect($methods['local_only'])->toBe([]);
            expect($audit->report()['rpc_methods']['ServerRpc']['missing'])->toBe(['models.update']);
        });
    });

    it('checks hook declarations and valid dispatch keys independently', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write): void {
            $write('src/Concerns/Session/HasHooks.php', '<?php trait HasHooks { public function invoke() { return ["wrongName" => $this->hooks->onPreToolUse]; } }');

            $hooks = $audit->report()['hooks'];

            expect($hooks['SessionHooks']['missing'])->toBe([]);
            expect($hooks['HasHooks']['missing'])->toBe(['onPreToolUse']);
        });
    });

    it('checks both hook surfaces when upstream adds a handler', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write, string $root): void {
            $path = 'copilot-sdk/nodejs/src/types.ts';
            $write($path, str_replace('onPreToolUse?:', "onNewHook?: () => void;\n    onPreToolUse?:", file_get_contents($root.'/'.$path)));

            $hooks = $audit->report()['hooks'];

            expect($hooks['SessionHooks']['missing'])->toBe(['onNewHook']);
            expect($hooks['HasHooks']['missing'])->toBe(['onNewHook']);
        });
    });

    it('recognizes Laravel aliases and reports incomplete manager forwarding independently', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write): void {
            expect($audit->report()['client_options']['missing'])->toBe([]);
            expect($audit->report()['client_options']['local_only'])->toBe([
                'Client' => [], 'CopilotManager::client' => [], 'CopilotManager::useStdio' => [],
            ]);

            $write('src/CopilotManager.php', <<<'PHP'
                <?php
                class CopilotManager {
                    public function client() {
                        return [
                            'github_token' => null,
                            'use_logged_in_user' => null,
                            ...Arr::only($this->config, ['requestHandler']),
                        ];
                    }
                    public function useStdio() {
                        return Arr::only($config, ['github_token', 'use_logged_in_user', 'log_level', 'requestHandler']);
                    }
                }
                PHP);

            expect($audit->report()['client_options']['missing'])->toBe([
                ['name' => 'observability.logLevel', 'accepted_names' => ['logLevel', 'log_level'], 'missing_in' => ['CopilotManager::client']],
            ]);
        });
    });

    it('excludes options implemented through dedicated APIs or the handshake', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit): void {
            $report = $audit->report();

            expect($report['client_option_exclusions'])->toBe([
                'clientInfo' => 'Forwarded in the client handshake payload',
                '_internalConnection' => 'Internal runtime connection for SDK-hosted processes',
                'internalTestOptions' => 'Internal test-only options',
                'observability.onGetTraceContext' => 'Provided by the TraceContext provider',
                'models.onListModels' => 'Provided by Client::listModelsUsing()',
            ]);
            expect(array_column($report['client_options']['missing'], 'name'))
                ->not->toContain('clientInfo', '_internalConnection', 'internalTestOptions', 'observability.onGetTraceContext', 'models.onListModels');
        });
    });

    it('detects new grouped client options without counting examples in comments as support', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write, string $root): void {
            $path = 'copilot-sdk/nodejs/src/types.ts';
            $write($path, str_replace('token?: string;', "clientId?: string;\n            clientSecret?: string;\n            token?: string;", file_get_contents($root.'/'.$path)));
            $write('src/Client.php', file_get_contents($root.'/src/Client.php')."\n// data_get(\$options, 'github_client_id');");

            expect($audit->report()['client_options']['missing'])->toBe([
                [
                    'name' => 'github.clientId',
                    'accepted_names' => ['githubClientId', 'github_client_id'],
                    'missing_in' => ['Client', 'CopilotManager::client', 'CopilotManager::useStdio'],
                ],
                [
                    'name' => 'github.clientSecret',
                    'accepted_names' => ['githubClientSecret', 'github_client_secret'],
                    'missing_in' => ['Client', 'CopilotManager::client', 'CopilotManager::useStdio'],
                ],
            ]);

            $path = 'src/Client.php';
            $write($path, str_replace('$options[\'log_level\'];', '$options[\'log_level\']; $options[\'github_client_id\']; $options[\'github_client_secret\'];', file_get_contents($root.'/'.$path)));
            $path = 'src/CopilotManager.php';
            $manager = file_get_contents($root.'/'.$path);
            $manager = str_replace("'log_level' => 'info',", "'log_level' => 'info', 'github_client_id' => null, 'github_client_secret' => null,", $manager);
            $manager = str_replace("'log_level', 'requestHandler'", "'log_level', 'requestHandler', 'github_client_id', 'github_client_secret'", $manager);
            $write($path, $manager);

            expect(array_column($audit->report()['client_options']['missing'], 'name'))
                ->not->toContain('github.clientId', 'github.clientSecret');
        });
    });

    it('recognizes the network basic authentication alias only when every surface forwards it', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write, string $root): void {
            $path = 'copilot-sdk/nodejs/src/types.ts';
            $types = file_get_contents($root.'/'.$path);
            $types = str_replace(
                'export interface CopilotClientOptions {',
                "export interface NetworkConfig { authenticateBasic?: string; }\nexport interface CopilotClientOptions {\n    network?: NetworkConfig;",
                $types,
            );
            $write($path, $types);

            expect($audit->report()['client_options']['missing'])->toContain([
                'name' => 'network.authenticateBasic',
                'accepted_names' => ['network'],
                'missing_in' => ['Client', 'CopilotManager::client', 'CopilotManager::useStdio'],
            ]);

            $path = 'src/Client.php';
            $write($path, str_replace('$options[\'log_level\'];', '$options[\'log_level\']; $options[\'network\'];', file_get_contents($root.'/'.$path)));
            $path = 'src/CopilotManager.php';
            $manager = file_get_contents($root.'/'.$path);
            $manager = str_replace("'log_level' => 'info',", "'log_level' => 'info', 'network' => null,", $manager);
            $manager = str_replace("'log_level', 'requestHandler'", "'log_level', 'requestHandler', 'network'", $manager);
            $write($path, $manager);

            expect(array_column($audit->report()['client_options']['missing'], 'name'))->not->toContain('network.authenticateBasic');
        });
    });

    it('expands client option groups inherited through Pick type aliases', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write, string $root): void {
            $path = 'copilot-sdk/nodejs/src/types.ts';
            $types = file_get_contents($root.'/'.$path);
            $types = str_replace(
                'export interface CopilotClientOptions {',
                <<<'TS'
                    export type EntraAuthConfig = Pick<
                        import("./generated/rpc.js").EntraAuthConfig,
                        "clientId" | "matsAppName" | "oneAuthApplicationId"
                    >;
                    export interface EntraAuthOptions extends EntraAuthConfig {
                        tokenProvider?: string;
                    }
                    export interface CopilotClientOptions {
                        entra?: EntraAuthOptions;
                    TS,
                $types,
            );
            $write($path, $types);

            expect(array_column($audit->report()['client_options']['missing'], 'name'))
                ->toContain('entra.matsAppName', 'entra.oneAuthApplicationId', 'entra.tokenProvider');

            $path = 'src/Client.php';
            $write($path, str_replace('$options[\'log_level\'];', '$options[\'log_level\']; $options[\'entra\'];', file_get_contents($root.'/'.$path)));
            $path = 'src/CopilotManager.php';
            $manager = file_get_contents($root.'/'.$path);
            $manager = str_replace("'log_level' => 'info',", "'log_level' => 'info', 'entra' => null,", $manager);
            $manager = str_replace("'log_level', 'requestHandler'", "'log_level', 'requestHandler', 'entra'", $manager);
            $write($path, $manager);

            expect(array_column($audit->report()['client_options']['missing'], 'name'))
                ->not->toContain('entra.clientId', 'entra.matsAppName', 'entra.oneAuthApplicationId', 'entra.tokenProvider');
        });
    });

    it('detects options filtered out by useStdio even when Client and the default manager path support them', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write, string $root): void {
            $path = 'src/CopilotManager.php';
            $write($path, str_replace("'use_logged_in_user', 'log_level',", "'use_logged_in_user',", file_get_contents($root.'/'.$path)));

            expect($audit->report()['client_options']['missing'])->toBe([
                ['name' => 'observability.logLevel', 'accepted_names' => ['logLevel', 'log_level'], 'missing_in' => ['CopilotManager::useStdio']],
            ]);
        });
    });

    it('compares session event discriminators against the local enum values', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit): void {
            expect($audit->report()['session_event_types'])->toBe([
                'upstream_total' => 2,
                'local_total' => 2,
                'missing' => ['session.new_event'],
                'local_only' => ['session.legacy'],
            ]);
        });
    });

    it('fails explicitly when a required source is missing', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write, string $root): void {
            unlink($root.'/copilot-sdk/python/copilot/_generated/rpc.py');

            expect(fn () => $audit->report())->toThrow(RuntimeException::class, 'Required source is unreadable');
        });
    });

    it('fails explicitly when required declarations cannot be parsed', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write): void {
            $write('copilot-sdk/nodejs/src/types.ts', 'export interface RenamedConfig {}');

            expect(fn () => $audit->report())->toThrow(RuntimeException::class, 'Required declaration not found');
        });
    });

    it('emits JSON on success and a nonzero exit with no report on failure', function () {
        withSdkSyncFixture(function (SdkSyncAudit $audit, Closure $write, string $root): void {
            $script = dirname(__DIR__, 2).'/.github/scripts/check-sdk-sync.php';
            $success = new Process([PHP_BINARY, $script, $root]);
            $success->run();

            expect($success->getExitCode())->toBe(0);
            expect(json_decode($success->getOutput(), true, flags: JSON_THROW_ON_ERROR)['schema_version'])->toBe(8);
            expect($success->getErrorOutput())->toBe('');

            $write('copilot-sdk/python/copilot/_generated/rpc.py', '');
            $failure = new Process([PHP_BINARY, $script, $root]);
            $failure->run();

            expect($failure->getExitCode())->toBe(1);
            expect($failure->getOutput())->toBe('');
            expect($failure->getErrorOutput())->toContain('SDK sync audit failed: Required source is empty or unreadable');
        });
    });
});
