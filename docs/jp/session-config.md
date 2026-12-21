# SessionConfig

`SessionConfig`クラスで様々な設定が可能です。

`Copilot::run(prompt: '...', config: $config)`や`Copilot::start(function (CopilotSession $session) { ... }, config: $config)`のように使用します。  
単純にモデルを指定したいだけのような`SessionConfig`クラスを使うまでもない時は配列での指定も可能です。`Copilot::run(prompt: '...', config: ['model' => 'auto'])`

```php
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\MemoryConfiguration;
use Revolution\Copilot\Types\MemoryStoreCallOptions;
use Revolution\Copilot\Types\StoredMemory;
use Revolution\Copilot\Types\SystemMessageConfig;
use Revolution\Copilot\Types\InfiniteSessionConfig;
use Revolution\Copilot\Types\UserInputRequest;
use Revolution\Copilot\Types\McpAuthRequest;
use Revolution\Copilot\Types\McpAuthToken;
use Revolution\Copilot\Enums\ShellAuthenticationInputKind;
use Revolution\Copilot\Support\CancellationToken;
use Revolution\Copilot\Types\Rpc\ShellAuthenticationRequest;
use Revolution\Copilot\Types\Rpc\ShellAuthenticationResponse;
use Revolution\Copilot\Types\Rpc\ModelCapabilitiesOverride;
use Revolution\Copilot\Types\Rpc\ModelCapabilitiesOverrideSupports;
use Revolution\Copilot\Types\Rpc\ModelCapabilitiesOverrideLimits;
use Revolution\Copilot\Types\Rpc\CanvasAction;
use Revolution\Copilot\Types\Rpc\CanvasProviderInvokeActionRequest;
use Revolution\Copilot\Types\Rpc\CanvasProviderOpenRequest;
use Revolution\Copilot\Types\Rpc\CanvasProviderOpenResult;
use Revolution\Copilot\Types\CanvasDeclaration;
use Revolution\Copilot\Support\CanvasError;
use Revolution\Copilot\Support\CanvasHandler;
use Revolution\Copilot\Enums\MemoryMode;
use Revolution\Copilot\Enums\ReasoningEffort;
use Revolution\Copilot\Enums\UIAutoModeSwitchResponse;
use Revolution\Copilot\Enums\WorkingDirectoryTrust;

$config = new SessionConfig(
    // 使用するモデルの指定
    model: 'auto',

    // 新規セッション作成時に固定のセッションIDを指定
    sessionId: 'session-123',

    // ローカルセッションの作成時に名前を設定（cloud と併用するとランタイムが拒否）
    // 名前付きセッションは最初から永続化され、turn実行前でも一覧・再開できる。
    // 空文字・前後空白・制御文字・ダブルクォート不可、UTF-16コード単位で100以内。
    name: 'issue-triage',

    clientName: 'my-app',

    // 人が会話を行うセッションとして、ユーザーメッセージ分析テレメトリーを有効化（SDKの既定値: false）
    // 自動メッセージは対象外。cloudセッションおよび実行中セッションの再開時は無視される。
    interactiveUser: true,

    // 推論レベル。対応しているモデルでのみ設定可能。
    reasoningEffort: ReasoningEffort::HIGH,

    // 実験的機能を有効化（未指定時はランタイムの既定値）
    enableExperimentalMode: true,

    // モデルのcapabilitiesをオーバーライド。ランタイムのデフォルトにdeep-mergeされる。
    // modelCapabilities: new ModelCapabilitiesOverride(
    //     supports: new ModelCapabilitiesOverrideSupports(vision: true, reasoningEffort: true),
    //     limits: new ModelCapabilitiesOverrideLimits(max_prompt_tokens: 200000),
    // ),
    // 配列での指定も可能
    // modelCapabilities: ['supports' => ['vision' => true]],

    // configディレクトリを上書き設定
    configDirectory: '',

    // MCP設定とスキルディレクトリの自動検出を有効化
    // .mcp.json や .vscode/mcp.json、スキルディレクトリをワーキングディレクトリから検出し、
    // 明示的に指定した mcpServers や skillDirectories とマージする（MCP名の衝突時は明示指定が優先）
    enableConfigDiscovery: true,

    // カスタムツール
    tools: [...],

    // システムメッセージ
    systemMessage: new SystemMessageConfig(
        content: 'You are a helpful assistant for Laravel developers.',
    ),

    // システムメッセージ: replaceモード（システムプロンプトを完全に置き換え）
    // systemMessage: new SystemMessageConfig(
    //     mode: 'replace',
    //     content: 'カスタムシステムプロンプト全体',
    // ),

    // システムメッセージ: customizeモード（セクション単位でオーバーライド）
    // systemMessage: new SystemMessageConfig(
    //     mode: 'customize',
    //     sections: [
    //         'tone' => new SectionOverride(action: SectionOverrideAction::REPLACE, content: 'Always respond in Japanese.'),
    //         'safety' => new SectionOverride(action: SectionOverrideAction::REMOVE),
    //         'custom_instructions' => new SectionOverride(action: SectionOverrideAction::APPEND, content: 'Additional instructions here.'),
    //     ],
    //     content: 'appendモード同様の追加コンテンツ（オプション）',
    // ),

    // カスタムプロバイダー
    provider: new ProviderConfig(),

    // マルチプロバイダー BYOK（Bring Your Own Key）設定 (experimental)
    // 名前付きプロバイダー接続のリスト。provider と同時使用不可。
    providers: [
        [
            'id' => 'my-openai',
            'type' => 'openai',
            'apiKey' => env('OPENAI_API_KEY'),
            'apiUrl' => 'https://api.openai.com/v1',
        ],
        [
            'id' => 'my-anthropic',
            'type' => 'anthropic',
            'apiKey' => env('ANTHROPIC_API_KEY'),
        ],
    ],

    // BYOK モデル定義 (experimental)
    // providers で定義したプロバイダーを参照するモデルリスト。
    models: [
        ['id' => 'gpt-5', 'providerId' => 'my-openai', 'modelId' => 'gpt-5-latest'],
        ['id' => 'claude-4', 'providerId' => 'my-anthropic', 'modelId' => 'claude-opus-4'],
    ],

    // メモリ設定 (experimental)
    // セッション間でのメモリ機能を制御する。
    memory: new MemoryConfiguration(
        enabled: true,
        // modeを省略するとsystem-prompt（システムプロンプトへの注入）を使用する。
        // user-promptを指定すると生成されるユーザーメッセージへ注入する。
        // mode: MemoryMode::UserPrompt,
        storeMemory: function (StoredMemory $memory, MemoryStoreCallOptions $options) use ($memoryRepository): void {
            if ($options->signal->isCancellationRequested()) {
                return;
            }

            $memoryRepository->store($memory);
        },
    ),
    // 配列でも指定できる。storeMemoryにはClosureを渡す。
    // memory: ['enabled' => true, 'mode' => 'user-prompt', 'storeMemory' => $storeMemory],

    // storeMemory自体はアプリ側だけで使用し、RPCペイロードには含めない。
    // 設定するとsession.create / session.resumeにhasMemoryStore: trueを送る。
    // storeMemoryを使う場合はmemory.enabledをtrueにする。クラウドセッションでは使用できない。
    // ランタイムはメモリを想起せず、vote_memoryも利用できなくなるため、
    // 想起はsystemMessageなどでアプリ側から補う。
    // コールバックのsignalはタイムアウトや切断時にキャンセルされ、後からの結果は破棄される。

    // これらのBYOK・メモリ設定は、作成時と再開時のRPCペイロードに送信される。
    // 再開時はResumeSessionConfigまたは同じキーを持つ配列で指定する。

    // セッションごとのGitHubトークン（マルチテナント対応）
    // クライアントレベルのgithub_tokenとは別に、セッション単位でトークンを指定できる
    gitHubToken: $user->github_token,

    // クラウドセッション（ローカルではなくクラウドでセッションを作成）
    // オプションでリポジトリ情報を関連付けられる
    cloud: new \Revolution\Copilot\Types\CloudSessionOptions(
        repository: new \Revolution\Copilot\Types\CloudSessionRepository(
            owner: 'myorg',
            name: 'myrepo',
            branch: 'main',
        ),
    ),

    onPermissionRequest: function (array $request) {
        // 権限リクエストを処理
    },

    onUserInputRequest: function (UserInputRequest $request) {
        // ユーザーインプットリクエストを処理。ask_user
    },

    // 回答は要求したプログラムだけに渡され、モデルやセッションイベントには記録されない。
    // シェルコマンドのパスワードや確認プロンプトを処理（secret はマスクして入力）
    onShellAuthenticationRequest: function (
        ShellAuthenticationRequest $request,
        array $invocation,
    ): ShellAuthenticationResponse {
        /** @var CancellationToken $signal */
        $signal = $invocation['signal'];
        $value = $credentials->request(
            $request->prompt,
            mask: $request->inputKind === ShellAuthenticationInputKind::Secret,
            signal: $signal,
        );

        return is_string($value)
            ? new ShellAuthenticationResponse(action: 'accept', value: $value)
            : new ShellAuthenticationResponse(action: 'cancel');
    },

    // エリシテーションリクエストのハンドラー
    // 設定するとエージェントからのフォームベースUIダイアログリクエストを受け取れる
    onElicitationRequest: function (ElicitationContext $context) {
        // エリシテーションリクエストを処理
        return ['action' => 'accept', 'content' => ['field' => 'value']];
    },

    // MCPサーバーがOAuth認証を要求したときにホスト側でトークンを取得
    onMcpAuthRequest: function (McpAuthRequest $request, array $context): ?McpAuthToken {
        $accessToken = $credentialProvider->tokenFor($request->serverName);

        return $accessToken === null
            ? null
            : new McpAuthToken(accessToken: $accessToken, tokenType: 'Bearer');
    },

    // プランモード終了リクエストのハンドラー
    // 設定するとreverse-RPCで応答し、省略時は自動承認される
    onExitPlanModeRequest: function (ExitPlanModeRequest $request) {
        // プラン内容を確認して承認・却下
        return new ExitPlanModeResult(approved: true, selectedAction: $request->recommendedAction);
    },

    // 自動モード切替リクエストのハンドラー
    // レートリミット到達時にautoモードへの切替を許可するか選択できる。省略時は "no"
    onAutoModeSwitchRequest: function (AutoModeSwitchRequest $request) {
        // "yes", "yes_always", "no" または UIAutoModeSwitchResponse を返す
        return UIAutoModeSwitchResponse::Yes;
    },

    // 有効なアクティブリクエストの自動回復をランタイムに依頼する（既定値: false）
    // onAutoModeSwitchRequest が必須。回復の再試行や巻き戻しはランタイムが行う。
    autoModeRecovery: true,

    // セッション内部テレメトリの有効/無効化（デフォルト: null = 有効）
    // falseに設定するとこのセッションのテレメトリを無効化
    // カスタムプロバイダー（BYOK）設定時は常に無効
    enableSessionTelemetry: true,

    // セッションフック
    hooks: [],

    // ワーキングディレクトリ
    workingDirectory: '',

    // ディレクトリの信頼範囲。user は後続セッションにも永続する
    trustWorkingDirectory: WorkingDirectoryTrust::Session,

    // ストリーミングを有効化
    streaming: true,

    // サブエージェントのストリーミングイベントをメインストリームに含めるか (デフォルト: true)
    includeSubAgentStreamingEvents: true,

    // 使用可能なビルトインツール
    availableTools: ['read_file', 'write_file'],

    // もしくは除外するツール
    excludedTools: ['shell'],

    // 除外するビルトインエージェント（v1.0.5+）
    // 指定されたビルトインエージェントはセッションから非表示になり、同名のカスタムエージェントがない限り選択・呼び出しできない
    excludedBuiltinAgents: ['coding'],

    // セッションのAIクレジット上限（実験的機能）
    sessionLimits: new SessionLimitsConfig(maxAiCredits: 100.0),

    // MCPサーバー設定
    mcpServers: [
        'github' => [
            'type' => 'http',
            'url' => 'https://api.githubcopilot.com/mcp/',
        ],
    ],

    // セッションで無効にするMCPサーバー名
    disabledMcpServers: ['github'],

    // ファイル変更履歴を有効化（rewind / 累積diff用）
    enableFileChangeTracking: true,

    // ホストから注入するManaged Settings（権限制御）
    managedSettings: [
        'permissions' => [
            'deny' => ['Shell(rm *)'],
            'disableAssistedPermissionsMode' => true,
            'limitTo' => ['Domain(example.com)'],
        ],
    ],

    // Managed Settingsのロックされたmodel / Auto tier / reasoning effort / context tierへの変更を拒否
    enforceManagedModelDefaults: true,

    // カスタムエージェント
    customAgents: [
        [
            'name' => 'reviewer',
            'displayName' => 'Code Reviewer',
            'description' => 'Reviews code for best practices',
            'prompt' => 'You are an expert code reviewer.',
        ],
    ],

    // デフォルトエージェントの設定。カスタムエージェントが選択されていない場合に使用されるビルトインエージェントの設定。
    // excludedTools: デフォルトエージェントから除外するツールのリスト。
    // カスタムサブエージェントには引き続き利用可能。
    defaultAgent: ['excludedTools' => ['tool_name']],

    // セッション開始時にアクティブにするエージェントを指定。customAgentsのnameと一致する必要がある。
    agent: 'reviewer',

    // スキル・エージェント・フック・指示ファイルの明示的な検出ルート
    skillDirectories: [],
    agentDirectories: [],
    hookDirectories: [],
    instructionDirectories: [],

    // Plugin Directory。スキル、フック、MCP、カスタムエージェントなどをまとめて読み込む
    pluginDirectories: [],

    // ワーキングディレクトリ以外にエージェントがファイルアクセスできる追加ディレクトリ
    additionalDirectories: ['/path/to/shared'],

    // 無効なスキル
    disabledSkills: [],

    // 無限セッション設定。デフォルトは有効。
    infiniteSessions: new InfiniteSessionConfig(
        enabled: true,
        backgroundCompactionThreshold: 0.80, // コンテキスト使用率が80%になったら圧縮を開始する
        bufferExhaustionThreshold: 0.95,     // 圧縮が完了するまで95%でブロックする
    ),

    // 無限セッションを無効化
    // infiniteSessions: new InfiniteSessionConfig(enabled: false),

    // セッション作成RPCより前にイベントハンドラを登録する。
    // session.start などの早期イベントを取りこぼさないようにするために使用する。
    // $session->on($handler) を後から呼ぶのと同等だが、ライフサイクルのより早い段階で登録される。
    onEvent: function (SessionEvent $event) {
        // すべてのセッションイベントを受け取る
    },

    // **実験的機能** キャンバスの宣言と provider ハンドラー
    canvases: [
        new CanvasDeclaration(
            id: 'editor',
            displayName: 'Editor',
            description: 'Opens and edits project files.',
            actions: [
                new CanvasAction(name: 'format', description: 'Format the open file.'),
            ],
        ),
    ],
    canvasHandler: new class extends CanvasHandler
    {
        public function open(CanvasProviderOpenRequest $request): CanvasProviderOpenResult|array
        {
            return new CanvasProviderOpenResult(
                url: 'https://app.example.test/canvas/'.$request->instanceId,
                title: 'Project editor',
            );
        }

        public function invoke(CanvasProviderInvokeActionRequest $request): mixed
        {
            if ($request->actionName !== 'format') {
                throw CanvasError::noHandler();
            }

            return ['formatted' => true];
        }
    },
    requestCanvasRenderer: true,

    // **実験的機能** レンダラー側のオプトイン: trueの場合、ランタイムはこの接続用のキャンバスエージェントツールをモデルに提供する。
    // キャンバスを表示できないSDK呼び出し元がクリーンな状態を保つため、デフォルトはoff。
    // requestCanvasRenderer: false,

    // **実験的機能** 拡張機能サーフェスのオプトイン: trueの場合、ランタイムは拡張機能管理ツールをこの接続のセッションに接続する。
    // 拡張機能を公開しない呼び出し元がクリーンな状態を保つため、デフォルトはoff。
    // requestExtensions: false,

    // **実験的機能** この接続上のキャンバスプロバイダーのための安定した拡張機能ID。
    // 設定すると、ランタイムは再接続固有の接続IDの代わりに`${source}:${name}`をエージェント向け拡張機能IDとして使用する。
    // extensionInfo: new ExtensionInfo(source: 'github-app', name: 'my-extension'),
    // 配列での指定も可能
    // extensionInfo: ['source' => 'github-app', 'name' => 'my-extension'],
);

$response = Copilot::run('...', config: $config);
```

## 拡張機能の検出ソースと明示パス

`extensionPaths`には、ホストが供給・信頼するスタンドアロンの`extension.mjs`、`extension.cjs`、`extension.js`のパスを指定できます。相対パスはリクエスト時の有効な作業ディレクトリを基準に解決され、その後は固定されます。この指定だけでは拡張機能を有効化したり、信頼や権限を付与したりしません。対応ランタイムが必要です。

作成時に指定したパスは、owning resume時にも再指定してください。再開時に省略するか空リストを渡すと、以前の明示パスが削除されます。

```php
use Revolution\Copilot\Types\SessionConfig;

$config = new SessionConfig(
    workingDirectory: '/workspace/project',
    extensionPaths: ['extensions/extension.mjs'],
);

// 配列での指定も可能
$config = [
    'workingDirectory' => '/workspace/project',
    'extensionPaths' => ['extensions/extension.mjs'],
];
```

`extensionSources`は拡張機能の検出元を選択します。拡張機能自体やPlugin、その他の設定を有効化する設定ではありません。各項目は任意の`bool`です。

- `user`: `true`でユーザーの拡張機能を検出対象にし、`false`で自動検出から除外します。
- `project`: `true`でプロジェクトの拡張機能を検出対象にし、`false`で自動検出から除外します。
- `plugins`: `false`で有効なPlugin由来の拡張機能を除外します。PluginのMCPサーバー、フック、スキル、エージェント、指示には影響しません。
- `session`: `false`でセッション所有の拡張機能（エージェントが作成したものを含む）を除外します。拡張機能管理や許可されたファイル作成には影響しません。

省略または空の`ExtensionSources`（配列では`[]`）は既存の検出既定値を使います。`user` / `project`の`true`は一般的な設定検出を無効にしている場合でも各ソースを要求します。作成後に検出元の選択は固定されるため、ウォーム再開時に変更するとエラーになります。コールド再開時は新しい選択を指定でき、省略すると既定値に戻ります。

```php
use Revolution\Copilot\Types\ExtensionSources;
use Revolution\Copilot\Types\SessionConfig;

$config = new SessionConfig(
    extensionSources: new ExtensionSources(user: false, plugins: false),
);

// 配列での指定も可能。falseも明示的な指定として保持される。
$config = ['extensionSources' => ['user' => false, 'plugins' => false]];
```

## リポジトリ拡張機能の信頼

`requireRepositoryTrust: true`は、リポジトリ設定で認可された拡張機能を読み込む前にリポジトリの信頼を必須にします。直接のプロジェクト拡張機能と、リポジトリで有効化されたプラグインの拡張機能が対象です。

```php
use Revolution\Copilot\Enums\WorkingDirectoryTrust;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Support\PermissionHandler;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\SessionConfig;

$session = Copilot::client()->createSession(new SessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    workingDirectory: '/workspace/project',
    requireRepositoryTrust: true,
    trustWorkingDirectory: WorkingDirectoryTrust::Session,
));

$session = Copilot::client()->resumeSession($session->id(), new ResumeSessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    requireRepositoryTrust: true,
    workingDirectory: '/workspace/project',
    trustWorkingDirectory: WorkingDirectoryTrust::Session,
));
```

作成・再開ともに配列でも`['requireRepositoryTrust' => true]`と指定できます。`false`は明示的な指定として送信されます。省略した場合、作成時とコールド再開時は従来の起動承認を使い、ウォーム再開時は読み込み済みの値を保持します。ランタイム再起動後に同じ設定を使うには再指定してください。

作成時は`trustWorkingDirectory`で作業ディレクトリに信頼を付与できます。セッション途中では[folder-trust RPC](./rpc/session-tools.md)で信頼を付与した後、`$session->rpc()->extensions()->reconcile()`を呼んで拡張機能を再同期します。

## セッション単位の拡張機能無効化

`disabledExtensions`には、セッションだけで無効化するsource-qualified ID（例: `user:my-ext`）を指定できます。永続化されたユーザー設定や保存済み起動承認は変更されず、永続化された全体の無効化とenterprise managed policyは、より制限的な設定として常に優先されます。

```php
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\SessionConfig;

$config = new SessionConfig(
    workingDirectory: '/workspace/project',
    disabledExtensions: ['user:my-ext'],
);

$session = Copilot::client()->createSession($config);
$session = Copilot::client()->resumeSession($session->id(), new ResumeSessionConfig(
    disabledExtensions: ['user:my-ext'],
));
```

配列でも`['disabledExtensions' => ['user:my-ext']]`と指定できます。コールド再開時には同じリストを再指定してください。ウォーム再開時に省略すると読み込み済みのセッション単位上書きを保持し、明示的な空配列`[]`はそのセッションの上書きだけを消します。

## ホストフックとセッション終了タイミング

`enableHostHooks`は既定で`true`です。`false`にすると、ユーザーフック（`$COPILOT_HOME/hooks/*.json`と`$COPILOT_HOME/settings.json`の`hooks`）とプラグインフックを停止します。これには起動時プロンプトや、検出されたユーザー／プラグインのカスタムエージェント内のフックも含まれます。Managed Policyのフック、PHPコールバックの`hooks`、明示的な`hookDirectories`、`enableFileHooks`で制御するリポジトリ由来フックには影響しません。

`sessionLifecycleMode`はローカルのセッション終了フックのタイミングを指定する実験的な設定です。`interactive`はシャットダウン時まで遅延し、`per-turn`は各ターン完了後に実行します。省略するとホスト既定を継承し、SDK所有ホストでは`interactive`です。作成時とコールド再開時に適用され、常駐セッションとクラウドセッションでは無視されます。永続化されないため、コールド再開時には再指定してください。

```php
use Revolution\Copilot\Enums\SessionLifecycleMode;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Support\PermissionHandler;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\SessionConfig;

$session = Copilot::client()->createSession(new SessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    enableHostHooks: false,
    sessionLifecycleMode: SessionLifecycleMode::PerTurn,
));

$session = Copilot::client()->resumeSession($session->id(), new ResumeSessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    enableHostHooks: false,
    sessionLifecycleMode: 'per-turn',
));
```

作成・再開ともに配列でも`['enableHostHooks' => false, 'sessionLifecycleMode' => 'per-turn']`のように指定できます。

## サービステアとデフォルトプロバイダー

作成時と再開時の`serviceTier`（実験的機能）で、モデルリクエストのサービステアを指定できます。`flex`は低優先・ベストエフォート処理で、モデルの`ModelInfo.supportedServiceTiers`に`flex`が含まれる場合のみ有効です。それ以外は標準ティアとなり、実効ティアの変更時に`service_tier_unsupported`警告が出ます。再開時に省略すると設定を保持し、`default`を指定するとflexをオフにします。

`defaultProvider`は修飾なしのBYOK選択に使う名前付き接続で、`github.capi.enabled=false`が必要です。初期モデルは選択しないため、必要なら`model`で指定してください。省略するとデフォルトを作らず、再開時も既存の設定を保持します。

```php
use Revolution\Copilot\Enums\ServiceTier;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\Rpc\ServiceTierOptions;
use Revolution\Copilot\Types\SessionConfig;

$config = new SessionConfig(
    serviceTier: new ServiceTierOptions(tier: ServiceTier::FLEX),
    defaultProvider: 'my-provider', // providersに登録済みの接続名
);

// flexをオフにし、デフォルトプロバイダーを明示的にクリア
Copilot::client()->resumeSession('session-id', new ResumeSessionConfig(
    serviceTier: ['tier' => 'default'],
    clearDefaultProvider: true,
));

// 配列指定では明示的なnullでクリア（キーの省略は保持）
Copilot::client()->resumeSession('session-id', [
    'serviceTier' => ['tier' => 'flex'],
    'defaultProvider' => null,
]);
```

型付き設定からも`SessionConfig::fromArray(['defaultProvider' => null])`または`ResumeSessionConfig::fromArray(['defaultProvider' => null])`でクリアを指定できます。`defaultProvider: null`だけでは未指定と区別できないため、コンストラクターでは`clearDefaultProvider: true`を使用してください。

## Managed Settingsの適用除外

`excludedManagedSettings`には、ランタイムが取得するManaged Settingsから除外する設定パスを配列で指定します。ホストが`managedSettings`で直接注入する設定には影響しません。セッション再開後も除外を適用するには、`ResumeSessionConfig`にも再指定してください。

```php
$config = new SessionConfig(
    excludedManagedSettings: ['permissions'],
);
```

`autoModeRecovery` は作成時・再開時の両方で指定します。ランタイムが
`capabilities.ui.autoModeRecovery` を `true` として応答しない場合、セッションは切り離され例外になります。
回復オファーは `AutoModeSwitchRequest` の `$request->autoModeRecovery` にコンテキストが設定されます。
この機能を使わない場合、既存の `onAutoModeSwitchRequest` による将来メッセージ向けの切り替え動作は変わりません。

`trustWorkingDirectory`は作成時には`WorkingDirectoryTrust::Session`または`WorkingDirectoryTrust::User`を指定できます。再開時の`ResumeSessionConfig`では`Session`スコープのみ指定でき、明示的な絶対パスのローカル`workingDirectory`が必要です。`Session`は現在のランタイム内だけ有効な信頼です。ランタイム再起動後に同じ信頼を付与するには再指定してください。省略時は信頼状態を変更しません。この設定はツールやシークレットへのアクセス権を付与しません。

`trustedRoots`では、作業ディレクトリとは別に、セッションだけで信頼する既存のローカルディレクトリを複数指定できます。各要素は絶対パスの`path`と`TrustedRootScope::Session`の`scope`を持ち、ルート自身と物理的な子孫を対象にします（祖先・兄弟は含みません）。

```php
use Revolution\Copilot\Enums\TrustedRootScope;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Support\PermissionHandler;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\TrustedRoot;

$roots = [new TrustedRoot('/workspace/shared', TrustedRootScope::Session)];
$session = Copilot::client()->createSession(new SessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    trustedRoots: $roots,
));

$session = Copilot::client()->resumeSession($session->id(), new ResumeSessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    trustedRoots: $roots,
));
```

配列では`trustedRoots: [['path' => '/workspace/shared', 'scope' => 'session']]`のように指定できます。これは信頼の宣言だけで、探索ルートの追加、ファイルアクセス権、sandboxの迂回、ツール権限、環境変数、シークレット、MCP探索ルートは付与しません。`requireRepositoryTrust: true`と組み合わせると、リポジトリ設定で認可された拡張機能を読み込む前に信頼を付与できます。

ウォーム再開時に省略すると読み込み済みルートを保持し、同じ集合の再指定もできますが、変更した集合は拒否されます。コールド再開時は現在のルートを再指定してください。変更する場合もコールド再開が必要です。無効な指定はランタイムから`session_filesystem_trust_rejected`エラーとして返されます。

`skillDirectories`、`agentDirectories`、`hookDirectories`、`instructionDirectories` は、それぞれスキル・カスタムエージェント・ファイルフック・カスタム指示の**検出専用ルート**です。これらを指定しても、エージェントに一般的なファイルアクセス権限は付与されません。通常のファイルアクセス先を追加する場合は `additionalDirectories` を使います。

`includeAdditionalDirectoryInstructions: true` を指定すると、`additionalDirectories` の各ディレクトリ直下にある常時有効な指示ファイル（`.github/copilot-instructions.md`、`AGENTS.md`、`CLAUDE.md`、`.claude/CLAUDE.md`、`GEMINI.md`）も読み込みます。既定は `false` で、Session FS セッションでは使用できません。作成時と再開時の両方で指定できます。

```php
$config = new SessionConfig(
    additionalDirectories: ['/path/to/shared'],
    includeAdditionalDirectoryInstructions: true,
);
```

検出ルートは `enableConfigDiscovery` の有効・無効にかかわらず指定できます。相対パスは指定時の有効な `workingDirectory` を基準に一度だけ解決され、後から作業ディレクトリが変わってもルートは移動しません。省略または `null` は既定の検出元を変更せず、`[]` はSDKが明示したルートだけをクリアします。スキル・エージェント・フック・指示ファイルそれぞれのソース無効化設定や Managed Settings は引き続き適用されます。

`limitTo`はホスト単位のegress許可リストです。`Domain(hostname)`、`Domain(IP)`、`Domain(*.example.com)`形式を使い、schemeやport、pathは指定できません。`disableAssistedPermissionsMode: true`はAssisted Permissionsの有効化を禁止します。`enforceManagedModelDefaults`を有効にすると、上書き不可のManaged Settingsと競合するモデル設定の変更がエラーになります。

モデルのManaged Settingsでは`model`、`autoTier`、`contextTier`、`effortLevel`を指定できます。ランタイムが値を利用可能な設定へ調整した場合、Managed Settingsのメタデータに元の値`requested`が含まれます。

セッション再開時には`ResumeSessionConfig`クラスを使用します。`SessionConfig`とほとんど同じですが少しだけ違います。ResumeSessionConfigは設定を変えたい項目のみ指定します。ただし、`sessionLifecycleMode`など永続化されない設定はコールド再開時に再指定が必要です。

再開時のビルトインサブエージェントの許可リストは`includedBuiltinAgents`で指定できます。セッション作成時またはcold resumeで省略した場合は既定の許可リストが使われ、warm resumeでは現在の許可リストが維持されます。この設定は永続化されないため、runtime再起動後に同じ許可リストを使う場合は再指定してください。

`ResumeSessionConfig`特有のフィールドとして`openCanvases`があります。セッションが中断された時に既に開いていたキャンバスのスナップショットを提供すると、ランタイムはキャンバスの状態を再ハイドレートできるため、以前のシャットダウン前にアクティブだったキャンバスを再度開く必要がありません。（実験的機能）

Canvas を再開する場合も、`canvases` と `canvasHandler` を再度指定します。`canvasHandler` は PHP プロセス内でのみ使用され、RPC payload には宣言メタデータだけが送られます。開いている状態は `$session->openCanvases()` で取得でき、`session.canvas.opened` / `session.canvas.closed` イベントに合わせて更新されます。

カスタムエージェントの使い方は [Custom Agents](./custom-agents.md) を参照。
クラウド実行は [Cloud Sessions](./cloud-sessions.md)、Plugin Directoryは [Plugin Directories](./plugin-directories.md) を参照。

## セッションごとのGitHubトークンプロバイダー

複数のユーザーにサービスを提供するアプリケーションでは、セッション設定にトークンを保存せず、短期間有効なトークンを返すコールバックを指定できます。

```php
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Support\PermissionHandler;
use Revolution\Copilot\Types\SessionConfig;

$session = Copilot::client()->createSession(new SessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    gitHubTokenProvider: fn (array $request) => [
        'kind' => 'token',
        'accessToken' => auth()->user()->github_token,
        'expiresIn' => 3600,
    ],
));
```

コールバックには`host`、`sessionId`、`reason`（`initial`または`refresh`）が渡されます。
`gitHubToken`と`gitHubTokenProvider`は同時に指定できません。

## SessionFsプロバイダー

クライアントオプション`sessionFs`（`session_fs`でも可）を指定すると、Copilot CLIのセッション状態（session-stateファイルやSQLite）を独自のストレージへ委譲できます。この場合、すべてのセッション設定で`createSessionFsProvider`が必須です。`createSession()`と`resumeSession()`の両方で、セッションのIDが確定した後・ランタイムへのリクエスト送信前に呼び出されます。

```php
use Revolution\Copilot\Client;
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Support\PermissionHandler;
use Revolution\Copilot\Types\SessionConfig;

$client = new Client(['sessionFs' => [
    'initialCwd' => '/workspace',
    'sessionStatePath' => '/session-state',
    'conventions' => 'posix', // または windows
    'capabilities' => ['sqlite' => true, 'binary' => true], // 任意
]]);

$session = $client->createSession(new SessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    createSessionFsProvider: fn (CopilotSession $session) => new MySessionFsProvider($session->id()),
));
```

`createSessionFsProvider`は`Closure`で、`SessionConfig`と`ResumeSessionConfig`の配列/`fromArray()`/`toArray()`でも使えます。`capabilities.sqlite`を指定した場合はプロバイダーが`SessionFsSqliteCapableProvider`（または配列の`sqlite`キー）、`capabilities.binary`を指定した場合は`SessionFsBinaryProvider`（または`readFileBytes`/`writeFileBytes`）を実装している必要があります。満たさない場合は`InvalidArgumentException`になります。

アクティブなセッションハンドルがないID宛てのリクエストには、クライアントオプション`resolveSessionFsProvider`（`resolve_session_fs_provider`でも可）を使えます。

```php
$client = new Client([
    'sessionFs' => [
        'initialCwd' => '/workspace',
        'sessionStatePath' => '/session-state',
        'conventions' => 'posix',
    ],
    'resolveSessionFsProvider' => fn (string $sessionId) => new MySessionFsProvider($sessionId),
]);
```

`resolveSessionFsProvider`には`sessionFs`が必須で、既存ハンドルのプロバイダーが優先されます。リゾルバはリクエストごとに呼ばれるため、同じセッションIDには同じバッキングストレージを返してください。返すプロバイダーにも上記のcapabilitiesの要件が適用されます。通常のセッション作成・再開には引き続き`createSessionFsProvider`が必要です。

クライアントオプション`sessionFs`が無い場合、`createSessionFsProvider`は呼び出されず、従来の`sessionFsProvider`（`readFile`/`writeFile`のみ）がそのまま使えます。詳細は[Getting Started](../getting-started.md)を参照してください。

## 画像の保持数（experimental）

`maxImagesRetained` は、セッションがメモリに保持しモデルへ送る画像（ユーザー添付と画像ツール結果）の上限です。1以上を指定します。上限を超えると古い画像から除去され、短いテキスト注記に置き換わります。ジャーナルからの再開時にも適用されますが、ディスク上のジャーナルにはローテーションまで元の画像が残ります。

新規セッションで省略すると無制限です。再開時に省略しても、既存の上限は解除されません。

```php
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Support\PermissionHandler;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\SessionConfig;

$session = Copilot::client()->createSession(new SessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    maxImagesRetained: 10,
));

Copilot::client()->resumeSession($session->id(), new ResumeSessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    maxImagesRetained: 5,
));

// 配列形式でも指定可能
Copilot::run(prompt: '画像を説明してください', config: ['maxImagesRetained' => 10]);
```

## 高度なセッションオプション

組み込みの`ask_user`ツールでは構造化エリシテーション形式を使用できます。また、CAPI tierを指定してモデルの自動選択を調整できます。Copilot Fusionを使う場合は`fusionTier`で tier（`standard` / `high` / `max`）を指定します（`autoTier`とは併用できません）。

```php
use Revolution\Copilot\Enums\AskUserVariant;
use Revolution\Copilot\Enums\AutoTier;
use Revolution\Copilot\Enums\FusionTier;
use Revolution\Copilot\Types\CapiSessionOptions;
use Revolution\Copilot\Types\Rpc\EnqueueCommandParams;
use Revolution\Copilot\Types\SessionConfig;

$config = new SessionConfig(
    askUserVariant: AskUserVariant::ELICITATION,
    capi: new CapiSessionOptions(autoTier: AutoTier::BALANCE),
);

// Copilot Fusion を使う場合（experimental）
$fusionConfig = new SessionConfig(
    capi: new CapiSessionOptions(fusionTier: FusionTier::HIGH),
);
```

`permissionMode` を指定すると、セッション作成・再開時に権限モード（`manual` / `assisted` / `allow-all`）をランタイムへ伝えます。省略するとランタイムの既定のままです。`PermissionMode` enum または文字列で指定でき、`ResumeSessionConfig` でも同じように指定できます。クラウドセッションでは未対応です。

```php
use Revolution\Copilot\Enums\PermissionMode;
use Revolution\Copilot\Types\SessionConfig;

$config = new SessionConfig(permissionMode: PermissionMode::Assisted);
```

`parkOnAutopilotBlock` は experimental な opt-in 設定です。ローカルセッションで `onPermissionRequest` を設定した場合に限り、Assisted Autopilot の権限回復が行き詰まったとき、最大1件の root 権限リクエストを保留状態にパークできます。セッションを `preservePendingPermissions: true` で suspend し、コールド再開時に `continuePendingWork: true` を指定するホストが、人間による非同期エスカレーション後に保留中の作業を再開する用途を想定しています。この設定は attachment ごとに一時的で永続化されないため、作成時と再開時の両方で `true` を指定してください。省略時は無効です。

```php
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\Rpc\SessionSuspendRequest;
use Revolution\Copilot\Types\SessionConfig;

$session = Copilot::client()->createSession(new SessionConfig(
    onPermissionRequest: $permissionHandler,
    parkOnAutopilotBlock: true,
));
$sessionId = $session->id();

$session->rpc()->suspend(new SessionSuspendRequest(
    preservePendingPermissions: true,
));

$session = Copilot::client()->resumeSession($sessionId, new ResumeSessionConfig(
    onPermissionRequest: $permissionHandler,
    continuePendingWork: true,
    parkOnAutopilotBlock: true,
));
```

作成・再開の応答に `permissionModeResult` が含まれている場合、`$session->permissionModeResult()` で適用結果（成功可否と適用後のモード）を取得できます。応答に含まれない場合は `null` です。

## Host policy pre-check

`hostPolicyPreCheck`では、Assisted Permissionsの判定前にホストポリシーを照合するコールバックを設定できます。対象となるパス・読み取り・カスタムツールの権限要求に対して、プロンプトを表示せず副作用のない判定を行ってください。コールバック内でユーザー確認や外部状態の変更を行わないでください。コールバックの第2引数は`array{signal: CancellationToken}`です。`policyRevision`は判定対象のポリシースナップショットを識別する整数で、`0`から`9007199254740991`まで指定できます。ポリシーを変更するたびにrevisionを進め、結果には要求と一致するrevisionを返してください。

```php
use Revolution\Copilot\Enums\HostPolicyPreCheckDecision;
use Revolution\Copilot\Support\CancellationToken;
use Revolution\Copilot\Support\PermissionHandler;
use Revolution\Copilot\Types\HostPolicyPreCheckOptions;
use Revolution\Copilot\Types\Rpc\HostPolicyPreCheckRequest;
use Revolution\Copilot\Types\Rpc\HostPolicyPreCheckResult;
use Revolution\Copilot\Types\SessionConfig;

$policyRevision = 12;

$config = new SessionConfig(
    // これは安全側の例。アプリでは通常の権限処理に使う既存ハンドラーへ置き換える。
    onPermissionRequest: PermissionHandler::denyAll(),
    hostPolicyPreCheck: new HostPolicyPreCheckOptions(
        policyRevision: $policyRevision,
        onRequest: function (
            HostPolicyPreCheckRequest $request,
            array $options,
        ) use ($policyRevision): HostPolicyPreCheckResult {
            /** @var CancellationToken $cancellationToken */
            $cancellationToken = $options['signal'];
            // ホスト側のポリシーを副作用なく評価する。必要に応じてキャンセル状態を確認する。
            $decision = HostPolicyPreCheckDecision::Defer;

            return new HostPolicyPreCheckResult(
                decision: $decision,
                policyRevision: $policyRevision,
            );
        },
    ),
);
```

`Approve`はこの要求を承認し、`Defer`は既存のAssisted Permissions判定・権限ハンドラーへ処理を渡します。結果には判定に使用したポリシースナップショットと一致するrevisionを返します。上の例では`$policyRevision`が設定・コールバック・結果で同一であることを明示しています。ポリシーを更新する場合は、コールバックが参照するスナップショットとrevisionを一緒に更新してください。Laravel SDKはポリシー変更を追跡してrevisionを自動更新しません。SDKは`permissions.getCapabilities()`の`hostPolicyPreCheck`が`true`の場合にだけ機能を宣言します。非対応ランタイムではコールバックは呼ばれず、通常の権限判定が続きます。リモートセッションでは利用できません。セッション再開時も設定は自動復元されないため、`ResumeSessionConfig`に現在のポリシースナップショット、revision、コールバックを含む`hostPolicyPreCheck`を再指定します。

## Programmatic Tool Calling

`programmaticToolCalling`でProgrammatic Tool Callingをopt-inできます。`enabled: true`にすると、モデルが短いプログラムからツールを呼び出す`run_program`ツールが有効になります。省略時はオフです。

```php
use Revolution\Copilot\Types\ProgrammaticToolCallingConfig;
use Revolution\Copilot\Types\SessionConfig;

$config = new SessionConfig(
    programmaticToolCalling: new ProgrammaticToolCallingConfig(enabled: true),
);

// 配列でも指定できます。
$config = new SessionConfig(programmaticToolCalling: ['enabled' => true]);
```

この設定は永続化されません。ランタイム再起動後やcold resume時は、`ResumeSessionConfig`または配列で再指定してください。

## リクエストごとのモデルターン数

`maxToolTurns`で、1リクエストあたりの最大論理モデルターン数を設定できます。`0`を指定すると主要モデルは呼び出されません。指定可能な範囲は0〜4294967295です。

```php
use Revolution\Copilot\Types\SessionConfig;

$config = new SessionConfig(maxToolTurns: 10);
// 配列でも指定できます: ['maxToolTurns' => 10]
```

セッション再開時も`ResumeSessionConfig`または配列で同じキーを指定できます。

## Autopilot の自動継続設定

`autopilot`でAutopilotモード中の自動継続ポリシーを設定できます。セッションモード自体は変更しません。新規SDKセッションでは、省略時に自動継続が有効になり、`maxContinues`は5です。`0`を指定すると通常の自動継続を無効にできます。

```php
use Revolution\Copilot\Types\Rpc\AutopilotOptions;
use Revolution\Copilot\Types\SessionConfig;

$config = new SessionConfig(
    autopilot: new AutopilotOptions(
        continuationEnabled: true,
        maxContinues: 3,
    ),
);
```

配列でも指定できます。再開時も`ResumeSessionConfig`または配列で同じ`autopilot`キーを使用します。warm resumeでは省略した項目の現在値が保持されますが、runtime再起動後のcold resumeでは設定を再指定してください。

```php
$config = new SessionConfig(autopilot: [
    'continuationEnabled' => false,
    'maxContinues' => 0,
]);
```

## マルチテナント向け empty モード

クライアント設定の`mode`を`empty`にすると、Copilot CLI のホスト環境やセッション間状態に依存する機能を既定で無効にします。省略時は従来どおり`copilot-cli`です。empty モードでは永続化先として`base_directory`、`session_fs`、または外部サーバーの`url`のいずれかを指定してください。

```php
// config/copilot.php
'mode' => env('COPILOT_MODE', 'copilot-cli'),
'base_directory' => storage_path('app/copilot'),
```

empty モードでは各セッションに`availableTools`の指定が必要です。安全な組み込みツールだけを許可するには`BuiltInTools::Isolated`を使います。

```php
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Support\BuiltInTools;
use Revolution\Copilot\Support\ToolSet;

$response = Copilot::run(
    prompt: 'Summarize this text.',
    config: [
        'availableTools' => (new ToolSet)->addBuiltIn(BuiltInTools::Isolated),
    ],
);
```

empty モードではセッションテレメトリー、永続 MCP OAuth token storage、embedding retrieval/cache、instruction discovery、file hooks、host git operations、session store、skills、memory、experimental mode が安全側の既定値になります。明示したセッション設定はこれらの既定値より優先されます。snapshot 1.0.101-0 では GitHub cache は empty モードの既定値でも SDK のセッション設定でもありません。セッション作成・再開のリクエストから `enableGitHubCacheStore` は削除されました。別の `connect` ハンドシェイクでは引き続き `supportedTaskKinds` を通知し、設定時にはテレメトリー、クライアント情報、接続トークンも送信しますが、GitHub cache の有効化設定は送信しません。配列設定に残った旧キーは無視されるため、型付き `SessionConfig` / `ResumeSessionConfig` では指定できません。この動作は stdio と TCP の両方で同じです。アップストリームでは内部の `SessionCapability` 列挙型から `github-cache-store` が削除され、`session.options.update` の `sessionCapabilities` リストでも指定できなくなりました。本 SDK には対応する列挙型や、そのリストを送る create/resume・post-create update の項目はありません。別の `SessionCapabilities` 型は CLI が報告する UI の elicitation/canvas 対応を表し、この列挙型やリストとは別のものです。`systemMessage`の`replace`はそのまま利用でき、それ以外のモードでは`environment_context`セクションを除去します。CLI プロセスでは`COPILOT_DISABLE_KEYTAR=1`を設定します。

`AskUserVariant::ELICITATION`は`onElicitationRequest`ハンドラーと組み合わせて使用します。デフォルトのvariantは引き続き`legacy`です。

MCP認可のホストIDを識別させたい場合は`authClientIdMetadataUrl`にOAuth Client ID Metadata DocumentのURLを指定します。未設定の場合はホストIDが渡されません。

```php
$config = new SessionConfig(
    authClientIdMetadataUrl: 'https://example.com/client-metadata.json',
);
```

### MCP Apps

MCP Appsを有効にするには`enableMcpApps: true`を指定します。Laravel側の設定名は`enableMcpApps`のままですが、ランタイムには`requestMcpApps: true`として送信されます。従来の誤ったワイヤキーを修正したため、この設定がランタイムで有効になります。`false`または未指定の場合は送信されません。セッション再開時も`ResumeSessionConfig`または配列で同じ設定を指定できます。

```php
$config = new SessionConfig(enableMcpApps: true);
```

セッション単位の実験的なRPCは`$session->rpc()`から利用できます。

```php
$session->rpc()->commands()->enqueue(new EnqueueCommandParams('/compact'));
$sandbox = $session->rpc()->sandbox()->getEnforcementStatus();
```

## MCP診断とサンドボックスのsession設定

MCP診断を有効にするには`diagnostics`を指定します。`debug`や`trace`の記録にはツール引数、MCP payload、パス、サーバーstderrが含まれる場合があるため、ログを外部送信する前に内容を確認してください。省略時は診断記録を有効にしません。

```php
$config = new SessionConfig(
    diagnostics: ['sources' => ['mcp' => ['level' => 'debug']]],
    sandboxConfig: [
        'enabled' => true,
        'userPolicy' => [
            'filesystem' => ['readwritePaths' => [storage_path('app/workspace')]],
            'network' => [
                'allowedHosts' => ['api.example.com'],
                'blockedHosts' => ['untrusted.example.com'],
            ],
        ],
    ],
);
```

現在の設定名は`sandboxConfig`です。既存コードとの互換性のため`sandbox`もエイリアスとして受け付け、両方を指定した場合は、nullでない`sandboxConfig`を優先します。`SandboxConfig`、`SandboxConfigAuth`、`SandboxCredentialsConfig`、`SandboxMaskedEnvVar`、`SandboxConfigUserPolicyExperimental`、`SandboxConfigUserPolicyExperimentalSeatbelt`などの型指定もできます。ネットワークの許可/拒否ルールはCLIのサンドボックス機能とバージョンに依存します。`managedMcpServers`では安定したキーごとに`ManagedMcpServerConfig`を渡せます。

```php
use Revolution\Copilot\Types\Rpc\ManagedMcpServerConfig;
use Revolution\Copilot\Types\Rpc\SandboxConfig;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicy;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicyFilesystem;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicyFilesystemPlatform;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicyFilesystemPlatforms;
use Revolution\Copilot\Types\Rpc\SandboxConfigUserPolicyNetwork;

$config = new SessionConfig(
    managedMcpServers: [
        'docs' => new ManagedMcpServerConfig(
            displayName: 'Documentation',
            url: 'https://api.example.com/mcp',
            tools: ['search'],
        ),
    ],
    sandboxConfig: new SandboxConfig(
        enabled: true,
        userPolicy: new SandboxConfigUserPolicy(
            filesystem: new SandboxConfigUserPolicyFilesystem(
                enumeratePaths: ['/shared'],
                platforms: new SandboxConfigUserPolicyFilesystemPlatforms(
                    linux: new SandboxConfigUserPolicyFilesystemPlatform(
                        readwritePaths: ['/tmp/work'],
                    ),
                ),
            ),
            network: new SandboxConfigUserPolicyNetwork(
                allowedHosts: ['api.example.com'],
                extraCaCertificates: ['/path/to/ca.pem'],
            ),
        ),
    ),
);
```

`platforms`では実行OS（`windows` / `linux` / `macos`）ごとにファイルシステムルールを追加できます。`enumeratePaths`はディレクトリの列挙だけを許可し、ファイルの読み取りは許可しません。後者は`filesystem_enumeration`機能を持つWindowsホストでのみ有効です。

`extraCaCertificates`は、組み込みプロキシ経由の通信でシステムルートに加えて信頼する公開CA証明書のPEMファイルの絶対パスです。組み込みプロキシが有効な場合にのみ適用されます。信頼できるCAのみを指定し、秘密鍵を含めないでください。

資格情報マスキングは環境変数名と許可するHTTPSホストを指定します。実際の資格情報値は設定に含めません。

```php
$config = new SessionConfig(
    sandboxConfig: [
        'enabled' => true,
        'auth' => ['git' => true, 'gh' => true],
        'credentials' => [
            'envVars' => [
                'APP_CREDENTIAL' => ['injectHosts' => ['registry.example.com']],
            ],
        ],
        'userPolicy' => [
            'experimental' => ['seatbelt' => ['keychainAccess' => true]],
        ],
    ],
);
```
