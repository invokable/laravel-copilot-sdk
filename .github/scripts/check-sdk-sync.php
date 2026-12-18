<?php

declare(strict_types=1);

const SDK_SYNC_RPC_METHOD_EXCLUSIONS = [
    'agentRegistry.spawn' => 'Experimental controller-local API with no identified Laravel use case (discussion #455)',
];

const SDK_SYNC_RPC_METHOD_INCLUSIONS = [
    // 'account.getWebUrl' => 'Explicitly tracked from the upstream internal server RPC factory.',
];

/**
 * Upstream client options are grouped (github, observability, network, ...),
 * while the local surfaces accept flat keys, renamed keys, or whole nested
 * groups. Group members are compared by name; this map records the members
 * whose accepted local keys differ, keyed by "group.member" (or the bare
 * name for top-level options). Members mapped to their group key are
 * forwarded nested and verified handled inside the group.
 */
const SDK_SYNC_CLIENT_OPTION_ALIASES = [
    'runtime' => ['connection'],
    'plugins.builtinDirectories' => ['builtinPluginDirectories', 'builtin_plugin_directories'],
    'extensions.launchProvider' => ['extensionLaunchProvider', 'extension_launch_provider'],
    'installations.confirmationHandler' => ['installationConfirmationHandler', 'installation_confirmation_handler'],
    'observability.logLevel' => ['logLevel', 'log_level'],
    'github.token' => ['github_token'],
    'github.clientId' => ['githubClientId', 'github_client_id'],
    'github.clientSecret' => ['githubClientSecret', 'github_client_secret'],
    'github.useLoggedInUser' => ['use_logged_in_user'],
    'github.onTelemetry' => ['onGitHubTelemetry', 'on_github_telemetry'],
    'models.requestHandler' => ['requestHandler', 'request_handler'],
    'entra.clientId' => ['entra'],
    'entra.matsAppName' => ['entra'],
    'entra.oneAuthApplicationId' => ['entra'],
    'entra.tokenProvider' => ['entra'],
    'network.scope' => ['network'],
    'network.resolveProxy' => ['network'],
    'network.authenticateNegotiate' => ['network'],
    'network.authenticateBasic' => ['network'],
    'sessionFs.initialCwd' => ['sessionFs', 'session_fs'],
    'sessionFs.sessionStatePath' => ['sessionFs', 'session_fs'],
    'sessionFs.conventions' => ['sessionFs', 'session_fs'],
    'sessionFs.capabilities' => ['sessionFs', 'session_fs'],
];

const SDK_SYNC_CLIENT_OPTION_EXCLUSIONS = [
    'clientInfo' => 'Forwarded in the client handshake payload',
    '_internalConnection' => 'Internal runtime connection for SDK-hosted processes',
    'internalTestOptions' => 'Internal test-only options',
    'observability.onGetTraceContext' => 'Provided by the TraceContext provider',
    'models.onListModels' => 'Provided by Client::listModelsUsing()',
];

/**
 * Upstream session options are grouped (tools, agents, mcp, ...), while the
 * local SessionConfig/ResumeSessionConfig flatten the members under their own
 * names. Group members are compared by name; this map records the members
 * whose local property name differs, keyed by "group.member".
 */
const SDK_SYNC_SESSION_OPTION_ALIASES = [
    'inference.capabilities' => 'modelCapabilities',
    'experiments.flags' => 'featureFlags',
    'experiments.assignments' => 'expAssignments',
    'tools.definitions' => 'tools',
    'tools.search' => 'toolSearch',
    'canvases.definitions' => 'canvases',
    'canvases.requestRenderer' => 'requestCanvasRenderer',
    'canvases.provider' => 'canvasProvider',
    'canvases.open' => 'openCanvases',
    'extensions.enabled' => 'requestExtensions',
    'extensions.sdkPath' => 'extensionSdkPath',
    'extensions.identity' => 'extensionInfo',
    'agents.localDiscoveryOnly' => 'customAgentsLocalOnly',
    'agents.definitions' => 'customAgents',
    'agents.default' => 'defaultAgent',
    'agents.selected' => 'agent',
    'agents.directories' => 'agentDirectories',
    'skills.directories' => 'skillDirectories',
    'skills.enabled' => 'enableSkills',
    'skills.provider' => 'skillProvider',
    'github.telemetryEnabled' => 'enableSessionTelemetry',
    'github.mcp' => 'githubMcpToolConfig',
    'github.token' => 'gitHubToken',
    'github.tokenProvider' => 'gitHubTokenProvider',
    'github.fetchManagedSettings' => 'enableManagedSettings',
    'filesystem.trackFileChanges' => 'enableFileChangeTracking',
    'filesystem.trustWorkingDirectory' => 'trustWorkingDirectory',
    'execution.limits' => 'sessionLimits',
    'instructions.directories' => 'instructionDirectories',
    'instructions.organizationText' => 'organizationCustomInstructions',
    'instructions.onDemandDiscovery' => 'enableOnDemandInstructionDiscovery',
    'instructions.includeAdditionalDirectories' => 'includeAdditionalDirectoryInstructions',
    'permissions.onRequest' => 'onPermissionRequest',
    'permissions.hostPolicyPreCheck' => 'hostPolicyPreCheck',
    'permissions.mode' => 'permissionMode',
    'permissions.parkOnAutopilotBlock' => 'parkOnAutopilotBlock',
    'mcp.onAuthRequest' => 'onMcpAuthRequest',
    'mcp.enableApps' => 'enableMcpApps',
    'mcp.oauthTokenStorage' => 'mcpOAuthTokenStorage',
    'mcp.servers' => 'mcpServers',
    'mcp.disabledServers' => 'disabledMcpServers',
    'hooks.handlers' => 'hooks',
    'hooks.directories' => 'hookDirectories',
    'hooks.enableRepositoryHooks' => 'enableFileHooks',
    'plugins.directories' => 'pluginDirectories',
    'state.enableCrossSessionStore' => 'enableSessionStore',
    'cloud.repository' => 'cloud',
];

/**
 * Structural candidates only: the workflow must verify semantics before filing tasks.
 * Runs without Composer, Laravel bootstrapping, or loading the inspected PHP classes.
 */
final class SdkSyncAudit
{
    public function __construct(private string $root) {}

    public function report(): array
    {
        $typescript = $this->read('copilot-sdk/nodejs/src/generated/rpc.ts');
        $python = $this->read('copilot-sdk/python/copilot/_generated/rpc.py');
        $types = $this->read('copilot-sdk/nodejs/src/types.ts');
        $sessionEvents = $this->read('copilot-sdk/nodejs/src/generated/session-events.ts');
        $rpcMethodAnalysis = $this->rpcMethods($typescript, $python);
        $rpcApis = $this->missingRpcApis(
            $this->javaRpcMethodsByApi(),
            $rpcMethodAnalysis['method_locations'],
            $rpcMethodAnalysis['method_scopes'],
        );
        return [
            'schema_version' => 8,
            'scope' => 'Current upstream snapshot vs Laravel; RPC APIs, wire methods, configuration options, hooks, and session event types (generated SessionEvent union discriminators vs src/Enums/SessionEventType.php values) are compared structurally. Other type and enum parity is assessed by the workflow. Since SDK 2.0.0 the upstream session and client options are grouped: CreateSessionOptions/ResumeSessionOptions (extending SessionOptionsBase) are compared against the local SessionConfig/ResumeSessionConfig by expanding each group interface (types ending in Options) into its members, which the local config classes flatten under their own names; CopilotClientOptions groups (object-typed properties) are likewise expanded and compared member by member against the keys each local surface accepts. Renamed members are mapped through session_option_aliases and client_option_aliases, and missing group members are reported as "group.member".',
            'rpc_method_exclusions' => SDK_SYNC_RPC_METHOD_EXCLUSIONS,
            'rpc_method_inclusions' => SDK_SYNC_RPC_METHOD_INCLUSIONS,
            'client_option_exclusions' => SDK_SYNC_CLIENT_OPTION_EXCLUSIONS,
            'client_option_aliases' => SDK_SYNC_CLIENT_OPTION_ALIASES,
            'session_option_aliases' => SDK_SYNC_SESSION_OPTION_ALIASES,
            'rpc_api_coverage' => $rpcApis['coverage'],
            'missing_rpc_apis' => $rpcApis['missing'],
            'rpc_methods' => $rpcMethodAnalysis['methods'],
            'session_config' => $this->config($types, 'CreateSessionOptions', 'SessionConfig'),
            'resume_session_config' => $this->config($types, 'ResumeSessionOptions', 'ResumeSessionConfig'),
            'client_options' => $this->clientOptions($types),
            'hooks' => $this->hooks($types),
            'session_event_types' => $this->sessionEventTypes($sessionEvents),
        ];
    }

    private function read(string $path): string
    {
        if (! is_readable($this->root.'/'.$path)) {
            throw new RuntimeException("Required source is unreadable: $path");
        }

        $content = file_get_contents($this->root.'/'.$path);

        if ($content === false || trim($content) === '') {
            throw new RuntimeException("Required source is empty or unreadable: $path");
        }

        return $content;
    }

    private function files(string $path, string $extension): array
    {
        $files = glob($this->root.'/'.$path.'/*.'.$extension);

        if ($files === false || $files === []) {
            throw new RuntimeException("No .$extension sources found in $path");
        }

        sort($files);

        return array_map(fn (string $file): string => substr($file, strlen($this->root) + 1), $files);
    }

    private function phpCode(string $path): string
    {
        return implode('', array_map(
            fn (array|string $token): string => is_array($token)
                ? (in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true) ? '' : $token[1])
                : $token,
            token_get_all($this->read($path)),
        ));
    }

    private function withoutComments(string $source): string
    {
        return preg_replace_callback(
            '~("(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|`(?:\\\\.|[^`\\\\])*`)|/\*.*?\*/|//[^\n]*~s',
            fn (array $match): string => isset($match[1]) && $match[1] !== ''
                ? $match[1]
                : str_repeat("\n", substr_count($match[0], "\n")),
            $source,
        );
    }

    private function block(string $source, string $pattern): string
    {
        if (! preg_match($pattern, $source, $match, PREG_OFFSET_CAPTURE)) {
            throw new RuntimeException("Required declaration not found: $pattern");
        }

        $start = strpos($source, '{', $match[0][1] + strlen($match[0][0]) - 1);
        if ($start === false) {
            throw new RuntimeException("Required block not found: $pattern");
        }

        return $this->blockAt($source, $start, $pattern);
    }

    private function blockAt(string $source, int $start, string $pattern): string
    {
        $depth = 0;
        $quote = null;

        for ($index = $start; $index < strlen($source); $index++) {
            $char = $source[$index];

            if ($quote !== null) {
                if ($char === '\\') {
                    $index++;
                } elseif ($char === $quote) {
                    $quote = null;
                }

                continue;
            }

            if (in_array($char, ['"', "'", '`'], true)) {
                $quote = $char;
            } elseif ($char === '{') {
                $depth++;
            } elseif ($char === '}' && --$depth === 0) {
                return substr($source, $start + 1, $index - $start - 1);
            }
        }

        throw new RuntimeException("Unterminated declaration: $pattern");
    }

    private function names(string $source, string $pattern): array
    {
        preg_match_all($pattern, $source, $matches);
        $names = array_values(array_unique($matches[1]));
        sort($names);

        return $names;
    }

    private function difference(array $upstream, array $local): array
    {
        return [
            'missing' => array_values(array_diff($upstream, $local)),
            'local_only' => array_values(array_diff($local, $upstream)),
        ];
    }

    private function interfaceProperties(string $source, string $name, array $ancestors = []): array
    {
        if (in_array($name, $ancestors, true)) {
            throw new RuntimeException("Cyclic interface inheritance: $name");
        }

        $source = $this->withoutComments($source);
        $pattern = '/\binterface\s+'.preg_quote($name, '/').'\b\s*(?:extends\s+([\w,\s]+))?\s*\{/';
        $body = $this->block($source, $pattern);
        preg_match($pattern, $source, $declaration);
        $properties = [];
        $depth = 0;

        foreach (explode("\n", $body) as $line) {
            if ($depth === 0 && preg_match('/^\s*(?:readonly\s+)?(\w+)\??\s*:/', $line, $match)) {
                $properties[] = $match[1];
            }

            $structure = preg_replace('/"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'/', '', $line);
            $depth += substr_count($structure, '{') + substr_count($structure, '(') + substr_count($structure, '[')
                - substr_count($structure, '}') - substr_count($structure, ')') - substr_count($structure, ']');
        }

        foreach (preg_split('/[\s,]+/', trim($declaration[1] ?? ''), flags: PREG_SPLIT_NO_EMPTY) as $parent) {
            $properties = array_merge($properties, $this->interfaceProperties($source, $parent, [...$ancestors, $name]));
        }

        if ($properties === []) {
            throw new RuntimeException("No properties found in $name");
        }

        $properties = array_values(array_unique($properties));
        sort($properties);

        return $properties;
    }

    private function phpProperties(string $path): array
    {
        return $this->names($this->phpCode($path), '/\bpublic\s+(?:readonly\s+)?[\w\\\\|?]+\s+\$(\w+)/');
    }

    /**
     * Top-level property names of an interface mapped to their declared type
     * text (first line only), following extends. Unlike interfaceProperties()
     * this keeps the type so grouped options can be expanded.
     */
    private function interfacePropertyTypes(string $source, string $name, array $ancestors = []): array
    {
        if (in_array($name, $ancestors, true)) {
            throw new RuntimeException("Cyclic interface inheritance: $name");
        }

        $source = $this->withoutComments($source);
        $pattern = '/\binterface\s+'.preg_quote($name, '/').'\b\s*(?:extends\s+([\w,\s]+))?\s*\{/';
        $body = $this->block($source, $pattern);
        preg_match($pattern, $source, $declaration);
        $properties = [];

        foreach (preg_split('/[\s,]+/', trim($declaration[1] ?? ''), flags: PREG_SPLIT_NO_EMPTY) as $parent) {
            if (preg_match('/\binterface\s+'.preg_quote($parent, '/').'\b/', $source)) {
                $properties = [...$properties, ...$this->interfacePropertyTypes($source, $parent, [...$ancestors, $name])];
            } elseif (($picked = $this->pickTypeMembers($source, $parent)) !== null) {
                // e.g. EntraAuthOptions extends EntraAuthConfig, declared as
                // Pick<...EntraAuthConfig, "clientId" | ...> in types.ts.
                $properties = [...$properties, ...array_fill_keys($picked, '')];
            } else {
                throw new RuntimeException("Required declaration not found: parent $parent of $name");
            }
        }

        $depth = 0;

        foreach (explode("\n", $body) as $line) {
            if ($depth === 0 && preg_match('/^\s*(?:readonly\s+)?(\w+)\??\s*:\s*(.+)$/', $line, $match)) {
                $properties[$match[1]] = rtrim(trim($match[2]), ';');
            }

            $structure = preg_replace('/"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'/', '', $line);
            $depth += substr_count($structure, '{') + substr_count($structure, '(') + substr_count($structure, '[')
                - substr_count($structure, '}') - substr_count($structure, ')') - substr_count($structure, ']');
        }

        if ($properties === []) {
            throw new RuntimeException("No properties found in $name");
        }

        return $properties;
    }

    /**
     * Keys of a Pick<..., "a" | "b"> type alias declared in types.ts, or
     * null when the type is not declared that way.
     */
    private function pickTypeMembers(string $source, string $name): ?array
    {
        if (! preg_match('/\btype\s+'.preg_quote($name, '/').'\s*=\s*Pick<[^;]*?>;/s', $source, $match)) {
            return null;
        }

        preg_match_all('/"(\w+)"/', $match[0], $keys);

        return $keys[1] === [] ? null : array_values(array_unique($keys[1]));
    }

    /**
     * Member names of an object type declared in types.ts, as either an
     * interface (following extends) or an object type alias. Returns null
     * when the type is not declared as an object type there.
     */
    private function objectTypeMembers(string $source, string $name): ?array
    {
        $source = $this->withoutComments($source);

        if (preg_match('/\binterface\s+'.preg_quote($name, '/').'\b/', $source)) {
            return array_keys($this->interfacePropertyTypes($source, $name));
        }

        if (($picked = $this->pickTypeMembers($source, $name)) !== null) {
            return $picked;
        }

        $pattern = '/\btype\s+'.preg_quote($name, '/').'\s*=\s*\{/';

        if (! preg_match($pattern, $source)) {
            return null;
        }

        $body = $this->block($source, $pattern);
        $members = [];
        $depth = 0;

        foreach (explode("\n", $body) as $line) {
            if ($depth === 0 && preg_match('/^\s*(?:readonly\s+)?(\w+)\??\s*:/', $line, $match)) {
                $members[] = $match[1];
            }

            $structure = preg_replace('/"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'/', '', $line);
            $depth += substr_count($structure, '{') + substr_count($structure, '(') + substr_count($structure, '[')
                - substr_count($structure, '}') - substr_count($structure, ')') - substr_count($structure, ']');
        }

        return $members === [] ? null : array_values(array_unique($members));
    }

    private function config(string $types, string $upstreamName, string $localName): array
    {
        $path = "src/Types/$localName.php";
        $local = $this->phpProperties($path);
        $localSet = array_fill_keys($local, true);
        $missing = [];
        $matchedLocal = [];

        foreach ($this->interfacePropertyTypes($types, $upstreamName) as $name => $type) {
            // Grouped options (tools, agents, mcp, ...) live in nested
            // interfaces whose members the local config classes flatten.
            // Comparing only the group name would hide new members, so
            // expand the group and compare member by member.
            $members = preg_match('/^\w+Options$/', $type)
                ? $this->objectTypeMembers($types, $type)
                : null;

            if ($members === null) {
                if (isset($localSet[$name])) {
                    $matchedLocal[$name] = true;
                } else {
                    $missing[] = $name;
                }

                continue;
            }

            foreach ($members as $member) {
                $alias = SDK_SYNC_SESSION_OPTION_ALIASES["$name.$member"] ?? null;

                if ($alias !== null) {
                    if (isset($localSet[$alias])) {
                        $matchedLocal[$alias] = true;
                    } else {
                        $missing[] = "$name.$member";
                    }
                } elseif (isset($localSet[$member])) {
                    $matchedLocal[$member] = true;
                } else {
                    $missing[] = "$name.$member";
                }
            }
        }

        sort($missing);
        $localOnly = array_values(array_diff($local, array_keys($matchedLocal)));
        sort($localOnly);

        return [
            'upstream' => 'copilot-sdk/nodejs/src/types.ts#'.$upstreamName,
            'local' => $path,
            'missing' => $missing,
            'local_only' => $localOnly,
        ];
    }

    private function missingRpcApis(array $apiMethodsByFile, array $methodLocations, array $methodScopes): array
    {
        $javaDirectory = 'copilot-sdk/java/sdk/src/generated/java/com/microsoft/copilot/generated/rpc';
        $missing = [];
        $coverage = [];
        $trackedMethods = array_fill_keys($methodScopes['tracked'], true);
        $internalMethods = array_fill_keys($methodScopes['internal'], true);

        foreach ($this->files($javaDirectory, 'java') as $file) {
            $name = basename($file, '.java');

            if (! $this->isRpcApi($name)) {
                continue;
            }

            $apiName = substr($name, 0, -3);
            $pendingName = str_starts_with($apiName, 'Session')
                ? 'Pending'.substr($apiName, strlen('Session'))
                : 'Pending'.$apiName;
            $expectedFile = 'src/Rpc/'.$pendingName.'.php';

            if (is_file($this->root.'/'.$expectedFile)) {
                continue;
            }

            $apiMethods = $apiMethodsByFile[$name] ?? [];
            $apiStem = substr($name, 0, -3);

            foreach ($apiMethodsByFile as $childApi => $childMethods) {
                $childStem = substr($childApi, 0, -3);

                if (str_starts_with($childStem, $apiStem) && $childStem !== $apiStem) {
                    $apiMethods = [...$apiMethods, ...$childMethods];
                }
            }

            $apiMethods = array_values(array_unique($apiMethods));
            $excludedApiMethods = array_values(array_intersect($apiMethods, array_keys(SDK_SYNC_RPC_METHOD_EXCLUSIONS)));
            $apiMethods = array_values(array_diff($apiMethods, $excludedApiMethods));
            $trackedApiMethods = array_values(array_filter($apiMethods, fn (string $method): bool => isset($trackedMethods[$method])));
            $internalApiMethods = array_values(array_filter($apiMethods, fn (string $method): bool => isset($internalMethods[$method])));
            $unclassifiedMethods = array_values(array_diff($apiMethods, $trackedApiMethods, $internalApiMethods));
            $uncoveredMethods = array_values(array_filter(
                $trackedApiMethods,
                fn (string $method): bool => ! isset($methodLocations[$method]),
            ));

            if ($trackedApiMethods !== [] && $uncoveredMethods === [] && $unclassifiedMethods === []) {
                $coverage[] = [
                    'name' => $name,
                    'status' => 'covered_by_rpc_methods',
                    'source' => $file,
                    'methods' => array_map(
                        fn (string $method): array => [
                            'name' => $method,
                            'local_files' => $methodLocations[$method],
                        ],
                        $trackedApiMethods,
                    ),
                ];

                continue;
            }

            if ($trackedApiMethods === [] && $internalApiMethods !== [] && $unclassifiedMethods === []) {
                $coverage[] = [
                    'name' => $name,
                    'status' => 'internal_only',
                    'source' => $file,
                    'methods' => array_map(
                        fn (string $method): array => [
                            'name' => $method,
                            'local_files' => $methodLocations[$method] ?? [],
                        ],
                        $internalApiMethods,
                    ),
                ];

                continue;
            }

            if ($apiMethods === [] && $excludedApiMethods !== []) {
                $coverage[] = [
                    'name' => $name,
                    'status' => 'excluded_methods',
                    'source' => $file,
                    'methods' => array_map(
                        fn (string $method): array => [
                            'name' => $method,
                            'reason' => SDK_SYNC_RPC_METHOD_EXCLUSIONS[$method],
                        ],
                        $excludedApiMethods,
                    ),
                ];

                continue;
            }

            $missing[] = [
                'name' => $name,
                'source' => $file,
                'expected_file' => $expectedFile,
                'upstream_methods' => [...$apiMethods, ...$excludedApiMethods],
                'uncovered_methods' => $uncoveredMethods,
                'unclassified_methods' => $unclassifiedMethods,
            ];
        }

        usort($coverage, fn (array $left, array $right): int => $left['name'] <=> $right['name']);

        return ['missing' => $missing, 'coverage' => $coverage];
    }

    private function isRpcApi(string $name): bool
    {
        return str_ends_with($name, 'Api')
            && (str_starts_with($name, 'Server') || str_starts_with($name, 'Session'));
    }

    private function pythonRpcMethods(string $source, string $root): array
    {
        // The generated Python RPC file is several megabytes; the class-splitting
        // regex below needs more backtrack headroom than PHP's 1M default
        // (it exhausted the limit once the file passed ~6.1MB at SDK 2.0.9-preview.1).
        ini_set('pcre.backtrack_limit', '100000000');

        preg_match_all('/^class\s+(\w+)[^\n]*:\n(.*?)(?=^class\s|\z)/ms', $source, $matches, PREG_SET_ORDER);
        $classes = array_column($matches, 2, 1);
        $queue = [$root];
        $visited = [];
        $methods = [];

        while ($queue !== []) {
            $name = array_shift($queue);

            if (isset($visited[$name])) {
                continue;
            }

            if (! isset($classes[$name])) {
                throw new RuntimeException("Python RPC class not found: $name");
            }

            $visited[$name] = true;
            $methods = array_merge($methods, $this->names($classes[$name], '/self\._client\.request\(\s*["\']([^"\']+)["\']/'));
            preg_match_all('/self\.(?!_)\w+\s*=\s*(\w+Api)\(/', $classes[$name], $children);
            $queue = array_merge($queue, $children[1]);
        }

        $methods = array_values(array_unique($methods));
        sort($methods);

        return $methods;
    }

    private function phpRpcMethods(string $root, array $upstreamMethods, ?array &$locations = null): array
    {
        $queue = [$root];
        $visited = [];
        $methods = [];
        $locations = [];

        while ($queue !== []) {
            $name = array_shift($queue);

            if (isset($visited[$name])) {
                continue;
            }

            $visited[$name] = true;
            $path = "src/Rpc/$name.php";
            $code = $this->phpCode($path);
            $fileMethods = $this->names($code, '/->(?:request|notify)\(\s*[\'"]([^\'"]+)[\'"]/');
            $methods = array_merge($methods, $fileMethods);

            foreach ($fileMethods as $method) {
                $locations[$method][] = $path;
            }

            $queue = array_merge($queue, $this->names($code, '/\bnew\s+(Pending\w+)\s*\(/'));
        }

        $entryPoints = [
            'src/Client.php',
            'src/Session.php',
            ...$this->files('src/Concerns/Client', 'php'),
            ...$this->files('src/Concerns/Session', 'php'),
        ];

        foreach ($entryPoints as $path) {
            $fileMethods = $this->names($this->phpCode($path), '/->(?:request|notify)\(\s*[\'"]([^\'"]+)[\'"]/');
            $methods = array_merge(
                $methods,
                array_values(array_intersect($fileMethods, $upstreamMethods)),
            );

            foreach (array_intersect($fileMethods, $upstreamMethods) as $method) {
                $locations[$method][] = $path;
            }
        }

        $methods = array_values(array_unique($methods));
        sort($methods);

        foreach ($locations as $method => $files) {
            $files = array_values(array_unique($files));
            sort($files);
            $locations[$method] = $files;
        }

        return $methods;
    }

    private function javaRpcMethodsByApi(): array
    {
        $directory = 'copilot-sdk/java/sdk/src/generated/java/com/microsoft/copilot/generated/rpc';
        $apiMethods = [];
        $javaFiles = $this->files($directory, 'java');

        foreach ($javaFiles as $path) {
            $fileName = basename($path, '.java');

            if (! $this->isRpcApi($fileName)) {
                continue;
            }

            $source = $this->withoutComments($this->read($path));
            preg_match_all(
                '/(?:public\s+|protected\s+|private\s+)?CompletableFuture<(.+?)>\s+(\w+)\s*\(([^)]*)\)\s*\{/',
                $source,
                $declarations,
                PREG_SET_ORDER | PREG_OFFSET_CAPTURE,
            );

            foreach ($declarations as $declaration) {
                $signature = $declaration[0][0];
                $offset = $declaration[0][1];
                $start = strpos($source, '{', $offset + strlen($signature) - 1);

                if ($start === false) {
                    continue;
                }

                $body = $this->blockAt($source, $start, "Java RPC method in $path");
                $methods = $this->names($body, '/caller\.invoke\(\s*["\']([^"\']+)["\']/');
                $methodName = $declaration[2][0];

                foreach ($methods as $method) {
                    $apiMethods[$fileName][$methodName] = $method;
                }
            }
        }

        $methodsByApi = [];

        foreach ($apiMethods as $apiName => $methods) {
            $methodsByApi[$apiName] = array_values(array_unique(array_values($methods)));
            sort($methodsByApi[$apiName]);
        }

        return $methodsByApi;
    }

    private function javascriptRpcMethods(string $typescript, string $function): array
    {
        $source = $this->withoutComments($typescript);
        $body = $this->block($source, '/export function '.preg_quote($function, '/').'\([^)]*\)\s*\{/');
        preg_match_all(
            '/\w+\s*:\s*(?:async\s*\(([^)]*)\)\s*(?::\s*Promise<([^>]+)>)?\s*=>|\(\(\)\s*=>\s*\{)/s',
            $body,
            $matches,
            PREG_SET_ORDER | PREG_OFFSET_CAPTURE,
        );
        $methods = [];

        foreach ($matches as $index => $match) {
            $signature = $match[0][0];
            $expressionStart = $match[0][1] + strlen($signature);
            $nextDeclarationStart = $matches[$index + 1][0][1] ?? strlen($body);
            $expression = substr($body, $expressionStart, $nextDeclarationStart - $expressionStart);
            $openingBrace = strpos($expression, '{');

            if ($openingBrace !== false && trim(substr($expression, 0, $openingBrace)) === '') {
                $expression = $this->blockAt(
                    $body,
                    $expressionStart + $openingBrace,
                    "JavaScript RPC method in $function",
                );
            }

            if (preg_match('/(?:connection\.sendRequest|sendCancellableRequest(?:<[^>]+>)?|sendRequestWithSignal)\(\s*(?:connection,\s*)?["\']([^"\']+)["\']/', $expression, $wireMethod)) {
                $methods[] = $wireMethod[1];
            }
        }

        return $methods;
    }

    private function rpcMethods(string $typescript, string $python): array
    {
        $groups = [
            'ServerRpc' => [
                'javascript' => ['createServerRpc'],
                'python' => ['ServerRpc'],
                'internal_javascript' => ['createInternalServerRpc'],
                'internal_python' => ['_InternalServerRpc'],
            ],
            'SessionRpc' => [
                'javascript' => ['createSessionRpc'],
                'python' => ['SessionRpc'],
                'internal_javascript' => ['createInternalSessionRpc'],
                'internal_python' => ['_InternalSessionRpc'],
            ],
        ];
        $result = [];
        $methodLocations = [];
        $trackedScope = [];
        $internalScope = [];

        foreach ($groups as $root => $sources) {
            $javascriptMethods = [];
            foreach ($sources['javascript'] as $function) {
                $javascriptMethods = [...$javascriptMethods, ...$this->javascriptRpcMethods($typescript, $function)];
            }

            $pythonMethods = [];
            foreach ($sources['python'] as $class) {
                $pythonMethods = array_merge($pythonMethods, $this->pythonRpcMethods($python, $class));
            }

            $internalMethods = [];
            foreach ($sources['internal_javascript'] as $function) {
                $internalJavascriptMethods = $this->javascriptRpcMethods($typescript, $function);
                $internalMethods = [...$internalMethods, ...$internalJavascriptMethods];
                $javascriptMethods = [
                    ...$javascriptMethods,
                    ...array_values(array_intersect($internalJavascriptMethods, array_keys(SDK_SYNC_RPC_METHOD_INCLUSIONS))),
                ];
            }

            foreach ($sources['internal_python'] as $class) {
                $internalPythonMethods = $this->pythonRpcMethods($python, $class);
                $internalMethods = [...$internalMethods, ...$internalPythonMethods];
                $pythonMethods = [
                    ...$pythonMethods,
                    ...array_values(array_intersect($internalPythonMethods, array_keys(SDK_SYNC_RPC_METHOD_INCLUSIONS))),
                ];
            }

            $excludedMethods = array_keys(SDK_SYNC_RPC_METHOD_EXCLUSIONS);
            $javascriptMethods = array_values(array_diff(array_unique($javascriptMethods), $excludedMethods));
            $pythonMethods = array_values(array_diff(array_unique($pythonMethods), $excludedMethods));

            if ($javascriptMethods === [] || $pythonMethods === []) {
                throw new RuntimeException("No upstream RPC methods found for $root");
            }

            $upstream = array_values(array_unique([...$javascriptMethods, ...$pythonMethods]));
            sort($upstream);
            $localMethods = $this->phpRpcMethods($root, $upstream, $localMethodLocations);
            $local = array_values(array_intersect($localMethods, $upstream));
            $internalMethods = array_values(array_unique($internalMethods));
            $trackedScope = [...$trackedScope, ...array_fill_keys($upstream, true)];
            $internalScope = [...$internalScope, ...array_fill_keys($internalMethods, true)];
            $localOnly = array_values(array_diff($localMethods, $upstream, $internalMethods, $excludedMethods));
            $result[$root] = [
                'local_root' => "src/Rpc/$root.php",
                ...$this->difference($upstream, $local),
                'local_only' => $localOnly,
                'language_differences' => $this->difference($javascriptMethods, $pythonMethods),
            ];

            foreach ($localMethodLocations as $method => $files) {
                $methodLocations[$method] = [...($methodLocations[$method] ?? []), ...$files];
            }
        }

        foreach ($methodLocations as $method => $files) {
            $files = array_values(array_unique($files));
            sort($files);
            $methodLocations[$method] = $files;
        }

        $internalScope = array_diff_key($internalScope, $trackedScope);
        $trackedScope = array_keys($trackedScope);
        $internalScope = array_keys($internalScope);
        sort($trackedScope);
        sort($internalScope);

        return [
            'methods' => $result,
            'method_locations' => $methodLocations,
            'method_scopes' => [
                'tracked' => $trackedScope,
                'internal' => $internalScope,
            ],
        ];
    }

    /**
     * Option keys forwarded through Arr::only($config, [...]) lists.
     */
    private function forwardedKeys(string $code): array
    {
        preg_match_all('/Arr::only\([^,]+,\s*\[([^\]]*)\]\)/', $code, $matches);
        $keys = [];

        foreach ($matches[1] as $list) {
            $keys = [...$keys, ...$this->names($list, '/[\'"](\w+)[\'"]/')];
        }

        return array_values(array_unique($keys));
    }

    private function clientOptions(string $types): array
    {
        $client = $this->phpCode('src/Client.php');

        foreach ($this->files('src/Concerns/Client', 'php') as $path) {
            $client .= "\n".$this->phpCode($path);
        }

        $clientKeys = array_values(array_unique([
            ...$this->names($client, '/data_get\(\s*\$(?:this->)?options\s*,\s*[\'"]([^\'"]+)[\'"]/'),
            ...$this->names($client, '/\$(?:this->)?options\[\s*[\'"]([^\'"]+)[\'"]\s*\]/'),
            ...$this->names($client, '/array_key_exists\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*\$(?:this->)?options\s*\)/'),
        ]));
        $manager = $this->phpCode('src/CopilotManager.php');
        $defaultClient = $this->block($manager, '/public function client\([^)]*\)[^{]*\{/');
        $stdio = $this->block($manager, '/public function useStdio\([^)]*\)[^{]*\{/');
        $surfaces = [
            'Client' => $clientKeys,
            'CopilotManager::client' => array_values(array_unique([
                ...$this->names($defaultClient, '/[\'"]([^\'"]+)[\'"]\s*=>/'),
                ...$this->forwardedKeys($defaultClient),
            ])),
            'CopilotManager::useStdio' => $this->names($stdio, '/[\'"](\w+)[\'"]/'),
        ];
        $result = [];
        $knownKeys = [];

        foreach ($this->interfacePropertyTypes($types, 'CopilotClientOptions') as $name => $type) {
            if (isset(SDK_SYNC_CLIENT_OPTION_EXCLUSIONS[$name])) {
                continue;
            }

            // Grouped options (github, observability, network, ...) live in
            // nested object types. Comparing only the group name would hide
            // new members, so expand the group and compare member by member
            // against the keys each local surface accepts.
            $members = preg_match('/^\w+$/', $type)
                ? $this->objectTypeMembers($types, $type)
                : null;

            if ($members !== null) {
                $knownKeys = [...$knownKeys, $name, strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $name))];
            }

            $entries = $members === null
                ? [$name => $name]
                : array_combine(
                    array_map(fn (string $member): string => "$name.$member", $members),
                    $members,
                );

            foreach ($entries as $entryName => $member) {
                if (isset(SDK_SYNC_CLIENT_OPTION_EXCLUSIONS[$entryName])) {
                    continue;
                }

                $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $member));
                $aliases = SDK_SYNC_CLIENT_OPTION_ALIASES[$entryName]
                    ?? array_values(array_unique([$member, $snake]));
                $knownKeys = [...$knownKeys, ...$aliases];
                $missing = array_keys(array_filter($surfaces, fn (array $keys): bool => array_intersect($keys, $aliases) === []));

                if ($missing !== []) {
                    $result[] = ['name' => $entryName, 'accepted_names' => $aliases, 'missing_in' => $missing];
                }
            }
        }

        return [
            'missing' => $result,
            'local_only' => array_map(fn (array $keys): array => array_values(array_diff($keys, $knownKeys)), $surfaces),
        ];
    }

    /**
     * Upstream event types are the `type` discriminators of the generated
     * SessionEvent union members; local coverage is the backed values of
     * src/Enums/SessionEventType.php. Nested payload `type` fields are not
     * event types, so only union member interfaces are inspected.
     */
    private function sessionEventTypes(string $sessionEvents): array
    {
        $source = $this->withoutComments($sessionEvents);
        if (! preg_match('/export type SessionEvent =([^;]+);/', $source, $union)) {
            throw new RuntimeException('SessionEvent union not found in generated session-events.ts');
        }
        preg_match_all('/\|\s*(\w+)/', $union[1], $members);
        $upstream = [];
        foreach (array_unique($members[1]) as $member) {
            $block = $this->block($source, '/export interface '.preg_quote($member, '/').'\b/');
            if (! preg_match('/^\s+type: "([^"]+)";/m', $block, $type)) {
                throw new RuntimeException("Session event discriminator not found: $member");
            }
            $upstream[] = $type[1];
        }
        sort($upstream);
        $local = $this->names(
            $this->phpCode('src/Enums/SessionEventType.php'),
            "/case \w+ = '([^']+)';/",
        );

        return [
            'upstream_total' => count($upstream),
            'local_total' => count($local),
        ] + $this->difference($upstream, $local);
    }

    private function hooks(string $types): array
    {
        $names = $this->interfaceProperties($types, 'SessionHooks');
        $code = $this->phpCode('src/Concerns/Session/HasHooks.php');
        preg_match_all('/[\'"](\w+)[\'"]\s*=>\s*\$this->hooks->(\w+)/', $code, $matches, PREG_SET_ORDER);
        $dispatch = [];

        foreach ($matches as $match) {
            if ($match[1] === lcfirst(substr($match[2], 2))) {
                $dispatch[] = $match[2];
            }
        }

        return [
            'SessionHooks' => $this->difference($names, $this->phpProperties('src/Types/SessionHooks.php')),
            'HasHooks' => $this->difference($names, $dispatch),
        ];
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        $root = $argv[1] ?? dirname(__DIR__, 2);
        echo json_encode((new SdkSyncAudit(rtrim($root, '/')))->report(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
    } catch (Throwable $exception) {
        fwrite(STDERR, 'SDK sync audit failed: '.$exception->getMessage()."\n");
        exit(1);
    }
}
