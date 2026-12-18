# Tools・Permissions・Commands・UI

対象: SessionRpc（Session に紐づくセッション単位の操作）

RPC 全体の概要とページ一覧は [RPC](../rpc.md) を参照してください。

`getBuiltinDescriptors()`の入力スキーマでは、`properties`などの既知のJSON Schemaオブジェクトを復元します。ただし受信時の連想配列デコードでは任意のJSON値の`{}`と`[]`を区別できないため、`default`や独自キーワード、旧形式の`items`などの曖昧な値は完全には復元できません。手動で空オブジェクトを指定するときは`(object) []`を使ってください。

```php
// tools (プロトコルv3+: external_tool.requestedイベントへの応答)
// 組み込みツールの定義を取得（experimental）
use Revolution\Copilot\Enums\ToolResultType;
use Revolution\Copilot\Types\Rpc\ToolsGetBuiltinDescriptorsRequest;
use Revolution\Copilot\Types\Rpc\ToolsShellDescriptorConfig;
use Revolution\Copilot\Types\Rpc\ToolsTaskCompleteEventDataRequest;
use Revolution\Copilot\Types\Rpc\ToolResultExpanded;

$descriptors = $session->rpc()->tools()->getBuiltinDescriptors(new ToolsGetBuiltinDescriptorsRequest(
    includeAuthor: true,
    shellConfig: new ToolsShellDescriptorConfig(
        shellType: 'bash',
        displayName: 'Bash',
        shellToolName: 'bash',
        readShellToolName: 'read_bash',
        stopShellToolName: 'stop_bash',
        listShellsToolName: 'list_bash',
        descriptionLines: ['Use Bash commands.'],
    ),
));
foreach ($descriptors->tools as $tool) {
    dump($tool->name, $tool->inputSchema?->toArray());
}

// task_complete の引数と結果からイベント用データを取得（experimental）
$eventData = $session->rpc()->tools()->taskCompleteEventData(new ToolsTaskCompleteEventDataRequest(
    toolArgs: ['summary' => '完了'],
    finalResult: new ToolResultExpanded(textResultForLlm: '完了', resultType: ToolResultType::Success),
));
dump($eventData->success, $eventData->summary, $eventData->blocker);

// runtime tool setを送信前に初期化・検証（experimental。subagent sessionなどで使用）
$session->rpc()->tools()->initializeAndValidate();
// 空の ToolsInitializeAndValidateResult が返る

// 現在セッションに公開されているツールをネイティブの呼び出しパイプラインで実行（experimental）
use Revolution\Copilot\Types\Rpc\ToolsExecuteRequest;

$result = $session->rpc()->tools()->execute(new ToolsExecuteRequest(
    name: 'search',
    arguments: ['query' => 'Laravel'],
    toolCallId: 'call-123', // 任意。呼び出しとの相関に使用
));

if (is_string($result)) {
    // シンプルなテキスト結果
    echo $result;
} else {
    // ToolResultExpanded: textResultForLlm、resultType、newMessages、
    // mcpMeta、structuredContent、taskCompletionDecision など
    echo $result->textResultForLlm;
    // resultType は ToolResultType または未知の値を保持する string
}

// 配列でも指定可能。toolCallIdは省略でき、sessionIdはこのセッションの値で上書きされる
$session->rpc()->tools()->execute([
    'name' => 'search',
    'arguments' => ['query' => 'Copilot'],
]);
// arguments: [] はJSONオブジェクト {} として送信され、scalar/null/空でない配列はJSON値を保つ

// execute() は通常のネイティブツール呼び出しパイプラインを通るため、権限確認を迂回しない。
// ツールに承認が必要な場合は、通常どおりSessionConfigのonPermissionRequestハンドラーが処理する。
// 保留中の外部ツール呼び出しの進捗を報告（experimental）
use Revolution\Copilot\Types\Rpc\SessionToolsReportProgressRequest;

$session->rpc()->tools()->reportProgress(new SessionToolsReportProgressRequest(
    requestId: '...',
    message: '処理中...',
));
// 配列でも指定可能。sessionId は現在のセッションの値が使われる
$session->rpc()->tools()->reportProgress(['requestId' => '...', 'message' => '処理中...']);
// tool.execution_progress イベントとして通知される。空のメッセージや未知・完了済みの要求は無視される
// RPC エラーは JsonRpcException として伝播する

$session->rpc()->tools()->handlePendingToolCall(new HandlePendingToolCallRequest(
    requestId: '...',
    result: 'ツールの実行結果',
));
// セッションの現在のツールメタデータを取得（experimental）
$session->rpc()->tools()->getCurrentMetadata();
// この接続が提供する外部ツールを完全に置換（experimental）
$session->rpc()->tools()->set(['tools' => [
    ['name' => 'search', 'description' => 'Search documents', 'parameters' => ['type' => 'object']],
]]);
// 現在のセッションに適用されているサブエージェント設定を取得（experimental）
$settings = $session->rpc()->tools()->getSubagentSettings();
// $settings->subagents は SubagentSettings。設定ブロックがなければ null
// サブエージェントの設定を更新（experimental）
use Revolution\Copilot\Enums\SubagentSettingsEntryContextTier;
use Revolution\Copilot\Types\Rpc\SubagentSettings;
use Revolution\Copilot\Types\Rpc\SubagentSettingsEntry;
use Revolution\Copilot\Types\Rpc\UpdateSubagentSettingsRequest;

$result = $session->rpc()->tools()->updateSubagentSettings(new UpdateSubagentSettingsRequest(
    subagents: new SubagentSettings(agents: [
        'my-agent' => new SubagentSettingsEntry(
            contextTier: SubagentSettingsEntryContextTier::Default,
            model: 'gpt-5',
        ),
    ]),
));
// 設定を適用すると空の ToolsUpdateSubagentSettingsResult が返る

// permissions (プロトコルv3+: permission.requestedイベントへの応答)
use Revolution\Copilot\Enums\AttestationOrigin;
use Revolution\Copilot\Enums\TargetProvider;
use Revolution\Copilot\Types\Rpc\AuthorityGrant;
use Revolution\Copilot\Types\Rpc\AuthorityGrantsUpdate;
use Revolution\Copilot\Types\Rpc\AuthenticatedAuthorityGrant;
use Revolution\Copilot\Types\Rpc\AuthenticatedAuthorityUpdate;
use Revolution\Copilot\Types\Rpc\BoundTargets;
use Revolution\Copilot\Types\Rpc\BoundTargetsUpdate;
use Revolution\Copilot\Types\Rpc\DelegatedUserMessagesUpdate;
use Revolution\Copilot\Types\Rpc\ExactArgValue;
use Revolution\Copilot\Types\Rpc\FolderTrustAddParams;
use Revolution\Copilot\Types\Rpc\GrantCaveats;
use Revolution\Copilot\Types\Rpc\GrantEffect;
use Revolution\Copilot\Types\Rpc\GrantMatcher;
use Revolution\Copilot\Types\Rpc\PermissionLocationAddToolApprovalParams;
use Revolution\Copilot\Types\Rpc\PermissionLocationApplyParams;
use Revolution\Copilot\Types\Rpc\PermissionLocationResolveParams;
use Revolution\Copilot\Types\Rpc\PermissionsLocationsAddToolApprovalDetailsCommands;
use Revolution\Copilot\Types\Rpc\PermissionsConfigureAssistedApprovalContext;
use Revolution\Copilot\Types\Rpc\PermissionsConfigureHostPolicyPreCheck;
use Revolution\Copilot\Types\Rpc\PermissionsConfigureParams;
use Revolution\Copilot\Types\Rpc\PullRequestTarget;
use Revolution\Copilot\Types\Rpc\RepositoryTarget;
use Revolution\Copilot\Types\Rpc\SessionPermissionsCheckSamplingApprovalRequest;
use Revolution\Copilot\Types\Rpc\SessionPermissionsManagedReviewRequiredRequest;
use Revolution\Copilot\Types\Rpc\SessionPermissionsNotifyPendingPromptShownRequest;

$session->rpc()->permissions()->handlePendingPermissionRequest(new PermissionDecisionRequest(
    requestId: '...',
    result: PermissionDecision::approveOnce(),
));
// セッション内のすべての権限リクエストを自動承認
$session->rpc()->permissions()->setApproveAll(new PermissionsSetApproveAllRequest(enabled: true));
// 権限モードを設定 (manual / assisted / allow-all)
$session->rpc()->permissions()->setMode(new PermissionsSetModeRequest(mode: PermissionMode::AllowAll));
// 現在の権限モードを取得
$mode = $session->rpc()->permissions()->getMode();
// セッション作成・再開時に permissionMode を指定した場合、適用結果はセッションから取得できる
$result = $session->permissionModeResult();
// $result->success - 適用に成功したか
// $result->mode - 適用後の権限モード
// 現在のポリシーで利用可能な承認モードを取得 (experimental)
$capabilities = $session->rpc()->permissions()->getCapabilities();
// $capabilities->assistedApproval - LLM支援の承認が有効か
// $capabilities->bypassPermissions - 管理ポリシーが無条件承認を許可しているか
// $capabilities->hostPolicyPreCheck - ホストポリシーの事前判定に対応しているか
// $capabilities->delegatedUserMessages - 委譲ユーザーメッセージに対応しているか
// $capabilities->boundTargets - ホスト紐付けターゲットに対応しているか
// $capabilities->authorityGrants - 型付き権限付与に対応しているか
// manual モードで読み取り専用シェルを権限ハンドラーへ委譲せず実行する
$session->rpc()->permissions()->configure(new PermissionsConfigureParams(
    approveReadOnlyShellPermissionRequests: true,
));
// 省略すると変更されず、一度も明示設定されていない場合は approveAllReadPermissionRequests に従う。
// 所有ホストがユーザー本人のものと認証した委譲元の発言だけを、逐語・古い順に渡す。
if ($capabilities->delegatedUserMessages === true) {
    $session->rpc()->permissions()->configure(new PermissionsConfigureParams(
        delegatedUserMessages: new DelegatedUserMessagesUpdate(
            revision: 1,
            messages: $authenticatedUserMessages,
        ),
    ));
    // 空配列でクリア。revision はホストが発行する 1〜2^53-1 の単調増加値。
    $session->rpc()->permissions()->configure([
        'delegatedUserMessages' => ['revision' => 2, 'messages' => []],
    ]);
}
// messages は非空の発言を最大8件、合計16,384文字まで。エージェント・ツール・ファイルの内容は含めない。
// Assisted Permissions ではこのセッションの人間の発言より前に、ユーザー自身の発言として扱われる。
// 権限サービス系キー（approveAllToolPermissionRequests など）とは別の configure 呼び出しで設定する。
// 非空の更新はセッション自身の人間の発言がある場合や、userMessages を引用する authenticatedAuthority grant が有効な場合は拒否される。
// 所有する非 extension 接続のみ設定でき、リモートセッションは非対応。セッション単位のため再開後は再適用する。
// 省略は未変更で、null は不正（PHP の null は送信時に省略される）。

// Assisted Permissions の judge に指示・補助コンテキスト・認証済み権限を渡す（experimental）
$session->rpc()->permissions()->configure(new PermissionsConfigureParams(
    assistedApprovalInstructions: '変更対象と権限を確認してください。',
    assistedApprovalContext: new PermissionsConfigureAssistedApprovalContext(
        source: 'host',
        value: ['ticket' => 'TASK-123'],
    ),
    authenticatedAuthority: new AuthenticatedAuthorityUpdate(
        revision: 1,
        source: 'host',
        grant: new AuthenticatedAuthorityGrant(
            source: 'host',
            grantId: 'grant-1',
            expiresAt: '2030-01-01T00:00:00Z',
            statements: ['このリポジトリの変更をレビューする'],
            scope: ['repository' => 'owner/repo'],
        ),
    ),
    hostPolicyPermissionHandler: true,
));
// 指示は judge のシステムプロンプトに追記され、空または空白のみの文字列でクリア。
// context はソースごとに置換される参考情報であり、指示や認可ではない。
// authority は所有ホストが認証したソースごとの権限で、revision はホスト発行の単調増加値。
// hostPolicyPermissionHandler は登録済みハンドラーによる非人間ホストポリシー適用の宣言で、コールバックの登録自体は行わない。
// マネージドポリシー等のランタイム制御は常に優先される。
$session->rpc()->permissions()->configure([
    'assistedApprovalInstructions' => '',
    'assistedApprovalContext' => ['source' => 'host', 'value' => null],
    'authenticatedAuthority' => ['revision' => 2, 'source' => 'host', 'grant' => null],
    'hostPolicyPermissionHandler' => false,
]);
// value: null と grant: null はそれぞれ指定ソースのみをクリア・取り消す。

// 対応ランタイムでは、この接続のツールが対象を省略した場合のホスト紐付け対象を設定できる。
if ($capabilities->boundTargets === true) {
    $session->rpc()->permissions()->configure(new PermissionsConfigureParams(
        boundTargets: new BoundTargetsUpdate(
            targets: new BoundTargets(
                pullRequest: new PullRequestTarget(
                    repository: new RepositoryTarget(
                        provider: TargetProvider::GitHub,
                        host: 'github.com',
                        fullName: 'owner/repo',
                    ),
                    number: 42,
                ),
            ),
        ),
    ));
    // targets: null で全対象をクリア。boundTargets 自体の null は不正。
    $session->rpc()->permissions()->configure(['boundTargets' => ['targets' => null]]);
}
// boundTargets は対象の情報であり、権限の付与ではない。
// 5項目はいずれも省略時は変更されず、再開後は再適用が必要。リモートセッションでは使用しない。
// authority / hostPolicyPermissionHandler / boundTargets は所有する非 extension 接続のみ設定可能。
// 文字数・件数、revision、対象の形式などの検証はランタイムが行う。

// 型付き権限付与を設定する（experimental）
// capabilities が true の場合のみ、所有ホストから発行した更新を送信する。
if ($capabilities->authorityGrants === true) {
    $session->rpc()->permissions()->configure(new PermissionsConfigureParams(
        authorityGrants: new AuthorityGrantsUpdate(
            revision: 1,
            grants: [
                new AuthorityGrant(
                    grantId: 'host-grant-1',
                    matcher: new GrantMatcher(
                        kind: 'tool_args',
                        toolName: 'create_pull_request',
                        exactArgs: [
                            'repository' => new ExactArgValue(kind: 'string', value: 'owner/repo'),
                        ],
                    ),
                    caveats: new GrantCaveats(
                        expiresAt: '2026-12-16T04:00:00Z',
                        maxUses: 1,
                    ),
                    effect: new GrantEffect(kind: 'allow'),
                ),
                new AuthorityGrant(
                    grantId: 'host-grant-2',
                    matcher: new GrantMatcher(
                        kind: 'bound_target',
                        targetKind: 'pullRequest',
                    ),
                    caveats: new GrantCaveats(expiresAt: '2026-12-16T04:00:00Z'),
                    effect: new GrantEffect(
                        kind: 'attest',
                        origin: AttestationOrigin::ExplicitUserUiAction,
                        actionLabel: 'ユーザーがPRを選択した',
                    ),
                ),
            ],
        ),
    ));

    // 空の grants 配列で現在の権限付与をすべて解除する（revision は単調増加）。
    $session->rpc()->permissions()->configure([
        'authorityGrants' => ['revision' => 2, 'grants' => []],
    ]);
}
// 1回の更新は grants 全体の置換スナップショット。revision は1〜2^53-1、
// 最大64件・直列化16KiB。expiresAt は未来かつ設定から24時間以内のRFC 3339。
// allow は対応するホスト所有アクションに限り judge を省略し、attest は検証済みの事実を judge に渡す。
// authorityGrants は authenticatedAuthority、rules、paths、urls、approveAllToolPermissionRequests、
// approveAllReadPermissionRequests、approveReadOnlyShellPermissionRequests、
// assistedApprovalContext と同じ configure 呼び出しでは併用できない。
// 所有する非 extension 接続のみ設定でき、セッション限定。切断・再起動・fork・セッション置換で消える。
// null は不正。省略は変更なし。
```

ツール側の `targetBinding` 宣言とハンドラーの義務は [ツール定義](../tools.md#ホスト紐付け対象の宣言-experimental) を参照してください。

```php
// true の場合のみ SessionConfig の hostPolicyPreCheck が有効になる。
// false ならコールバックは呼ばれず、通常の権限判定が続く。
// 既に登録済みのコールバックを持つセッションで、対応ランタイムの宣言を更新する
// $session は SessionConfig / ResumeSessionConfig でコールバック登録済みとする。
$policyRevision = 12; // 登録済みコールバックが参照するポリシースナップショットのrevision
if ($capabilities->hostPolicyPreCheck === true) {
    $session->rpc()->permissions()->configure(new PermissionsConfigureParams(
        hostPolicyPreCheck: new PermissionsConfigureHostPolicyPreCheck(
            enabled: true,
            policyRevision: $policyRevision,
        ),
    ));
}
// configure() はランタイムへの宣言だけを更新し、PHPコールバック自体は登録しない。
// $session の所有クライアントで SessionConfig / ResumeSessionConfig により
// 同じポリシースナップショット・revisionのコールバックを先に登録しておくこと。
// ポリシー更新時はコールバック側のスナップショットも更新し、新しいrevisionを指定する。
// 有効な権限昇格と起動時のベースラインを取得
$allowAll = $session->rpc()->permissions()->getAllowAll();
// $allowAll->active / $allowAll->baseline->tools
// 権限要求イベントが必須かを取得
$required = $session->rpc()->permissions()->getRequired();
// MCP サーバーの常駐 sampling 承認を確認（experimental）
$sampling = $session->rpc()->permissions()->checkSamplingApproval(
    new SessionPermissionsCheckSamplingApprovalRequest(serverName: 'example-server'),
);
// $sampling->approved: 現在の権限ポリシーで事前承認されているか
// サンドボックス限定の条件付き包括承認だけでは事前承認されない。
// 明示的なサーバー指定またはワイルドカードの sampling 許可は引き続き有効。
// 配列でも指定可能。sessionId は現在のセッションの値が使われる。
$session->rpc()->permissions()->checkSamplingApproval(['serverName' => 'example-server']);
// 管理ポリシーが指定した権限要求のレビューを必要とするかを取得
$reviewRequired = $session->rpc()->permissions()->managedReviewRequired(
    new SessionPermissionsManagedReviewRequiredRequest(request: ['kind' => 'tool', 'toolName' => 'bash'])
);
// モデルコンテキストに含まれる追加ディレクトリを取得
$additionalDirectories = $session->rpc()->permissions()->additionalDirectories()->list();
// セッションスコープの権限承認をリセット
$session->rpc()->permissions()->resetSessionApprovals();
// 現在pending中の権限リクエスト一覧を取得
$pending = $session->rpc()->permissions()->pendingRequests();
foreach ($pending->items as $request) {
    // いずれも任意。評価は status に応じた AssistedApprovalAssessment の各バリアント。
    dump($request->commandSummary, $request->assistedApprovalAssessment?->toArray(), $request->recoveryEpisodeId);
}
// 権限リクエストのイベントブリッジを有効化/無効化
$session->rpc()->permissions()->setRequired(new PermissionsSetRequiredRequest(required: true));
// 権限ルールを追加/削除
$session->rpc()->permissions()->modifyRules(new PermissionsModifyRulesParams(
    scope: PermissionsModifyRulesScope::SESSION,
    add: [['tool' => 'bash', 'decision' => 'allow']],
));
// 権限プロンプトを表示したことを通知
$session->rpc()->permissions()->notifyPromptShown(new PermissionPromptShownNotification(message: 'tool permission prompt'));
// 保留中の権限要求のプロンプトを表示したことを通知（experimental）
$result = $session->rpc()->permissions()->notifyPendingPromptShown(
    new SessionPermissionsNotifyPendingPromptShownRequest(requestId: '...'),
);
// ランタイムが保持するメッセージと元の通知オーナーで通知フックを発火する。
// 要求が既に存在しない場合は $result->success が false。
// 配列でも指定可能。sessionId は現在のセッションの値が使われる。
$session->rpc()->permissions()->notifyPendingPromptShown(['requestId' => '...']);
// 再開時に履歴から復元された権限昇格をメモリ内で解除
$result = $session->rpc()->permissions()->clearResumeEscalation();
// $result->success
// パス権限
$paths = $session->rpc()->permissions()->paths()->list();
$result = $session->rpc()->permissions()->paths()->add(new PermissionPathsAddParams(path: '/path/to/allow'));
// $result->directoryGranted - このリクエストで受け付けられた解決済みディレクトリ（任意、カタログ更新前）
$session->rpc()->permissions()->paths()->updatePrimary(new PermissionPathsUpdatePrimaryParams(path: '/path/to/allow'));
$session->rpc()->permissions()->paths()->isPathWithinAllowedDirectories(new PermissionPathsAllowedCheckParams(path: '/path/to/allow/file.txt'));
$session->rpc()->permissions()->paths()->isPathWithinWorkspace(new PermissionPathsWorkspaceCheckParams(path: '/path/to/allow/file.txt'));
// URL権限
$session->rpc()->permissions()->urls()->setUnrestrictedMode(
    new PermissionUrlsSetUnrestrictedModeParams(enabled: true)
);
// 作業ディレクトリの権限ロケーションを解決して、保存済みルールを適用
$location = $session->rpc()->permissions()->locations()->resolve(
    new PermissionLocationResolveParams(workingDirectory: '/path/to/repo')
);
$session->rpc()->permissions()->locations()->apply(
    new PermissionLocationApplyParams(workingDirectory: '/path/to/repo')
);
// ツール承認を権限ロケーションに永続化
$session->rpc()->permissions()->locations()->addToolApproval(
    new PermissionLocationAddToolApprovalParams(
        approval: new PermissionsLocationsAddToolApprovalDetailsCommands(commandIdentifiers: ['bash']),
        locationKey: $location->locationKey,
    )
);
// フォルダ信頼状態の確認と追加
$trusted = $session->rpc()->permissions()->folderTrust()->isTrusted(['path' => '/path/to/repo']);
$session->rpc()->permissions()->folderTrust()->addTrusted(new FolderTrustAddParams(path: '/path/to/repo'));
// 現在の作業ディレクトリだけをセッション内で信頼する (experimental)
// path は現在の作業ディレクトリと一致する必要があり、保存済みの信頼フォルダ一覧は変更しない
$result = $session->rpc()->permissions()->folderTrust()->addSessionTrusted(['path' => '/path/to/repo']);
// $result->success

// commands: セッションで利用可能なスラッシュコマンド一覧を取得
use Revolution\Copilot\Types\Rpc\CommandsListRequest;

$list = $session->rpc()->commands()->list();
// $list->commands - SlashCommandInfo の配列
// $list->commands[0]->name - コマンド名（スラッシュなし）
// $list->commands[0]->description - コマンド説明
// $list->commands[0]->kind - コマンドカテゴリ（builtin, skill, client）
// $list->commands[0]->allowDuringAgentExecution - エージェント実行中に使用可能かどうか

// フィルターを指定して一覧取得
$list = $session->rpc()->commands()->list(new CommandsListRequest(
    includeBuiltins: true,
    includeSkills: false,
));

// commands: スラッシュコマンドを呼び出す
use Revolution\Copilot\Types\Rpc\CommandsInvokeRequest;

$result = $session->rpc()->commands()->invoke(new CommandsInvokeRequest(
    name: 'help',
    input: 'optional input text',
));
// テキスト結果の場合、$result['directoryGranted'] はこの呼び出しで付与された解決済みディレクトリ（任意）。
// 他の呼び出し元による付与は含まず、リポジトリフックの信頼も付与しない。
// invoke() は配列を返す。テキスト結果は SlashCommandTextResult::fromArray($result) にも変換できる。

// commands: コマンド呼び出しイベントへの応答
$session->rpc()->commands()->handlePendingCommand(new CommandsHandlePendingCommandRequest(
    requestId: '...',
));

// commands: スラッシュコマンドを同期実行
use Revolution\Copilot\Types\Rpc\ExecuteCommandParams;

$result = $session->rpc()->commands()->execute(new ExecuteCommandParams(
    commandName: 'review',
    args: 'src/',
), timeout: 120.0); // CLI 応答の待機時間（秒）。省略時は30秒
// $result->error - 実行に失敗した場合のエラーメッセージ（成功時は null）

// commands: キューに入ったコマンドへの応答
$session->rpc()->commands()->respondToQueuedCommand(new CommandsRespondToQueuedCommandRequest(
    requestId: '...',
    result: new QueuedCommandResult(handled: true),
));

// ui: UIエリシテーションリクエストへの応答
$session->rpc()->ui()->elicitation(new UIElicitationRequest(
    message: 'ユーザーへの質問',
    requestedSchema: ['type' => 'object', 'properties' => [...]],
));

// ui: 保留中の一時プロンプトとサービス状態をまとめて取得
$snapshot = $session->rpc()->ui()->snapshot();
// $snapshot->pendingUserInputRequests、$snapshot->serviceTasks など

// ui: 会話履歴に追加しない一時的な問い合わせ
$result = $session->rpc()->ui()->ephemeralQuery(new UIEphemeralQueryRequest(
    question: 'これまでの会話の要点を教えてください。',
));
// $result->answer

// ui: 保留中のエリシテーションリクエストへの応答（elicitation.requestedイベント経由）
$session->rpc()->ui()->handlePendingElicitation(new UIHandlePendingElicitationRequest(
    requestId: '...',
    result: ['action' => 'accept', 'content' => ['name' => 'John']],
));

// ui: ブロードキャストイベント経由で保留中のリクエストに応答
use Revolution\Copilot\Enums\UIAutoModeSwitchResponse;
use Revolution\Copilot\Types\Rpc\UIExitPlanModeResponse;
use Revolution\Copilot\Types\Rpc\UIHandlePendingAutoModeSwitchRequest;
use Revolution\Copilot\Types\Rpc\UIHandlePendingExitPlanModeRequest;
use Revolution\Copilot\Types\Rpc\UIHandlePendingSamplingRequest;
use Revolution\Copilot\Types\Rpc\UIHandlePendingUserInputRequest;
use Revolution\Copilot\Types\Rpc\SessionUiRegisterDirectAutoModeSwitchHandlerRequest;
use Revolution\Copilot\Types\Rpc\UIUnregisterDirectAutoModeSwitchHandlerRequest;
use Revolution\Copilot\Types\Rpc\UIUserInputResponse;

$registration = $session->rpc()->ui()->registerDirectAutoModeSwitchHandler(
    new SessionUiRegisterDirectAutoModeSwitchHandlerRequest(autoModeRecovery: true),
);
// autoModeRecovery が true の場合、返された値が true であることを確認してから回復対応を有効にする。
// 実際のイベントリスナーは別途登録する。ハンドラーを削除する時は同じ handle を使って解除する。
$session->rpc()->ui()->unregisterDirectAutoModeSwitchHandler(
    new UIUnregisterDirectAutoModeSwitchHandlerRequest(handle: $registration->handle),
);

$result = $session->rpc()->ui()->handlePendingUserInput(new UIHandlePendingUserInputRequest(
    requestId: '...',
    response: new UIUserInputResponse(answer: 'blue', wasFreeform: false),
));

$result = $session->rpc()->ui()->handlePendingExitPlanMode(new UIHandlePendingExitPlanModeRequest(
    requestId: '...',
    response: new UIExitPlanModeResponse(approved: true, selectedAction: 'autopilot_fleet'),
));

$result = $session->rpc()->ui()->handlePendingAutoModeSwitch(new UIHandlePendingAutoModeSwitchRequest(
    requestId: '...',
    response: UIAutoModeSwitchResponse::Yes,
));

// auto_mode_recovery_consent.requested の data.requestId にも同じ RPC で応答する。
// 回復の再試行や巻き戻しはランタイムが行うため、アプリ側でプロンプトを再送しない。

$result = $session->rpc()->ui()->handlePendingSampling(new UIHandlePendingSamplingRequest(
    requestId: '...',
    response: ['result' => '...'],
));
// 各メソッドは UIHandlePendingResult を返す。$result->success で応答が受理されたか確認できる。

// SessionConfig の onExitPlanModeRequest / onAutoModeSwitchRequest は reverse-RPC で自動応答する。
// 同じリクエストをイベント経由で手動応答する場合は、両方の経路を重ねて使わないこと。
```

## ui Fusion feedback（Fusionへのフィードバック）

`SessionConfig`または`ResumeSessionConfig`の`fusionFeedback: true`で opt-in すると、`session.fusion_feedback_requested`イベントを受け取れます。UIで質問を表示できるクライアントだけが有効にしてください。セッション再開時にも再指定が必要です。`false`または未設定の場合、opt-in は送信されません。

イベントの`data.requestId`を使って評価を返します。negative 評価には最初の応答時に任意の詳細文を含められます。または、最初は詳細なしで応答し、後から`submitFusionFeedbackDetail()`で1回だけ追加できます。

```php
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Enums\FusionFeedbackResponse;
use Revolution\Copilot\Support\PermissionHandler;
use Revolution\Copilot\Types\ResumeSessionConfig;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\Rpc\SessionUiHandlePendingFusionFeedbackRequest;
use Revolution\Copilot\Types\Rpc\SessionUiSubmitFusionFeedbackDetailRequest;

$session = Copilot::client()->createSession(new SessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    fusionFeedback: true,
));

// 再開時にも ResumeSessionConfig で fusionFeedback を再指定する
$session = Copilot::client()->resumeSession($session->id(), new ResumeSessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    fusionFeedback: true,
));

// session.fusion_feedback_requested イベントの data.requestId を使う
$session->rpc()->ui()->handlePendingFusionFeedback(new SessionUiHandlePendingFusionFeedbackRequest(
    requestId: $requestId,
    response: FusionFeedbackResponse::Negative,
));

$session->rpc()->ui()->submitFusionFeedbackDetail(new SessionUiSubmitFusionFeedbackDetailRequest(
    requestId: $requestId,
    detail: '回答に必要な手順が含まれていませんでした。',
));
```

応答時に詳細文を添える場合は、`handlePendingFusionFeedback()`の`detail`に指定します。評価と詳細文の送信は experimental です。

`commandSummary` と `assistedApprovalAssessment` は experimental です。`onPermissionRequest` の第2引数 `$invocation` では、イベントに存在する場合のみそれぞれ `commandSummary`（文字列）と `assistedApprovalAssessment`（配列）として受け取れます。古いランタイムや直接のコールバックでは存在しない場合があります。

`commandSummary` は該当する対話的シェルプロンプトだけに含まれる、ヒューリスティックな表示専用の要約です。不完全な場合があり、安全性の判定や承認対象の識別に使ったり、プログラムで解析したりしないでください。評価の `status` は `unavailable`、`not-run`、`excluded`、`completed`、`failed` のいずれかで、`reason` には未知の文字列も含まれます。`completed` の `recommendation` は `approve` または `requireApproval` ですが、評価は参考情報であり、最終的な権限決定は `permission.completed` を参照してください。

## ui handlePendingSessionLimitsExhausted（上限到達時の確認への応答）

セッションのAIクレジット上限に到達したときのユーザーの選択は、`ui()->handlePendingSessionLimitsExhausted()`でランタイムに返します。`action`には`SessionLimitsExhaustedResponseAction`を指定します（`Add`: 上限へ指定クレジットを追加、`Set`: 上限を絶対値に変更、`Unset`: 上限を解除、`Cancel`: 上限を変更せずブロックされたリクエストをキャンセル）。

```php
use Revolution\Copilot\Enums\SessionLimitsExhaustedResponseAction;
use Revolution\Copilot\Types\Rpc\UIHandlePendingSessionLimitsExhaustedRequest;
use Revolution\Copilot\Types\Rpc\UISessionLimitsExhaustedResponse;

$session->rpc()->ui()->handlePendingSessionLimitsExhausted(
    new UIHandlePendingSessionLimitsExhaustedRequest(
        requestId: $requestId,
        response: new UISessionLimitsExhaustedResponse(
            action: SessionLimitsExhaustedResponseAction::Add,
            additionalAiCredits: 10.0,
        ),
    ),
);
```

詳細は [セッションのAIクレジット制限](../session-limits.md) を参照してください。

## commands enqueue（コマンドのキュー登録）

```php
use Revolution\Copilot\Types\Rpc\EnqueueCommandParams;

$session->rpc()->commands()->enqueue(new EnqueueCommandParams('/compact'));
```
