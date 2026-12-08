# ログ・シェル・使用量・テレメトリ・認証

対象: SessionRpc（Session に紐づくセッション単位の操作）

RPC 全体の概要とページ一覧は [RPC](../rpc.md) を参照してください。

## eventLog（experimental）

`evict()`は永続化済みイベントのインメモリコピーの解放を試みます。履歴の削除やモデルコンテキストの変更は行いません。以後の履歴読み取りでは、再開したセッションと同じ削減されたペイロードが返ることがあります。

```php
// eventLog: 永続化済みイベントのインメモリコピーを解放
$session->rpc()->eventLog()->evict();
```

```php
// log: セッションタイムラインへのメッセージ記録
$session->rpc()->log()->log(new LogRequest(message: '処理を開始しました'));
$session->rpc()->log()->log(new LogRequest(message: 'ディスク使用量が多い', level: LogLevel::WARNING));
$session->rpc()->log()->log(new LogRequest(message: 'エラーが発生しました', level: LogLevel::ERROR));
$session->rpc()->log()->log(new LogRequest(message: 'デバッグ情報', ephemeral: true));

// shell: セッション内でシェルコマンドを実行
$result = $session->rpc()->shell()->exec(new ShellExecRequest(command: 'ls -la'));
// $result->processId でプロセスIDを取得してkillや出力追跡に使用

$session->rpc()->shell()->exec(new ShellExecRequest(
    command: 'npm test',
    cwd: '/path/to/project',
    timeout: 60000, // ミリ秒
));

// 実行中のシェルプロセスを停止
$session->rpc()->shell()->kill(new ShellKillRequest(
    processId: $result->processId,
    signal: 'SIGTERM', // SIGTERM（デフォルト）, SIGKILL, SIGINT
));

// ユーザーがリクエストしたシェルコマンドをキャンセル
use Revolution\Copilot\Types\Rpc\ShellExecuteUserRequestedRequest;
use Revolution\Copilot\Types\Rpc\ShellCancelUserRequestedRequest;

$execution = $session->rpc()->shell()->executeUserRequested(new ShellExecuteUserRequestedRequest(
    requestId: 'req-123',
    command: 'pwd',
), timeout: 120.0); // CLI 応答の待機時間（秒）。省略時は30秒
// $execution->toolCallId / success / output / exitCode / error
// 実行中に別の処理からキャンセルする場合は、同じ requestId を指定する

$cancelled = $session->rpc()->shell()->cancelUserRequested(
    new ShellCancelUserRequestedRequest(requestId: 'req-123')
);
// $cancelled->cancelled - キャンセルに成功したかどうか

// usage (experimental: セッション使用量メトリクス)
$metrics = $session->rpc()->usage()->getMetrics();
// $metrics->totalPremiumRequestCost - プレミアムリクエストの合計コスト
// $metrics->totalUserRequests - ユーザーリクエストの合計数
// $metrics->codeChanges - コード変更メトリクス（追加行数、削除行数、変更ファイル数）
// $metrics->modelMetrics - モデルごとのトークン使用量とリクエスト数
// $metrics->currentModel - 現在のモデル識別子

// telemetry (experimental: セッションテレメトリー)
use Revolution\Copilot\Types\Rpc\TelemetrySetFeatureOverridesRequest;

$telemetry = $session->rpc()->telemetry();
$engagement = $telemetry->getEngagementId();
// $engagement->engagementId - 利用可能な場合のエンゲージメントID。取得できない場合はnull

$telemetry->reload();
// セッションの設定ディレクトリから OpenTelemetry 設定を再読み込みします。

$telemetry->setFeatureOverrides(new TelemetrySetFeatureOverridesRequest(
    features: ['feature-key' => 'override-value'],
));
// 指定したoverrideは以後のテレメトリーイベントに付加され、以前のoverrideを置き換えます。
// SessionConfig::$enableSessionTelemetry（内部テレメトリーの有効化）とは別の機能です。

// auth: セッションの認証状態を取得
$status = $session->rpc()->gitHubAuth()->getStatus();
// $status->isAuthenticated - 認証済みかどうか
// $status->authType - 認証タイプ（AuthInfoType enum: gh-cli, token, env など）
// $status->login - GitHubログイン名
// $status->host - GitHubホスト
// $status->copilotPlan - Copilotプラン（individual, business など）
// $status->statusMessage - 認証状態のメッセージ
```

## accounts（experimental: セッションのアカウント）

`accounts()`ではセッションで選択中のアカウントを取得し、利用可能なアカウントへの切り替えやログアウトを行います。アカウント一覧と認証プロバイダー一覧はServerRpcの`account()`から取得します。これらのRPCはexperimentalです。

```php
use Revolution\Copilot\Types\Rpc\AccountsSetActiveRequest;

// accounts: セッションで選択中のアカウント
$accounts = $session->rpc()->accounts();
$active = $accounts->getActive();
// $active は選択中のAccount。選択されていない場合はnull

// account()->list()で取得したaccountIdを使って切り替え
$accounts->setActive(new AccountsSetActiveRequest(accountId: $accountId));

// 現在のセッションのアカウントからログアウト
$result = $accounts->logout();
```

`setActive()`にはアカウントIDを指定します。`logout()`は現在のセッションのアクティブアカウントをログアウトし、別のアカウントへ自動で切り替えません。認証方法の詳細は[認証方法](../auth.md)を参照してください。

## 対話型ログイン（experimental）

`begin()`でログインフローを開始し、返されたstepを処理しながら`advance()`を呼び出して進めます。ログイン開始時には通常のプロバイダー動作を使う`mode: 'default'`が利用できます。アカウント選択UIを明示的に表示する場合は`mode: 'selectAccount'`を使い、この場合は`accountId`を指定しません。保存済みのベースアカウントを再利用する場合に限り、ServerRpcの`account()->list()`から確認した対応する`accountId`を渡します。進行中のフローを中止する場合は`cancel()`を呼び出します。

```php
use Revolution\Copilot\Enums\AuthLoginMode;
use Revolution\Copilot\Enums\LoginProviderKind;
use Revolution\Copilot\Types\Rpc\AuthLoginAdvanceRequest;
use Revolution\Copilot\Types\Rpc\AuthLoginBeginRequest;
use Revolution\Copilot\Types\Rpc\AuthLoginCancelRequest;

$login = $accounts->begin(new AuthLoginBeginRequest(
    kind: LoginProviderKind::ENTRA,
    mode: AuthLoginMode::Default,
));
// $login->flowId はフローID、$login->step は最初のstep

$step = $accounts->advance(new AuthLoginAdvanceRequest(
    flowId: $login->flowId,
    input: $userInput, // 入力が必要なstepではユーザー入力。不要なら省略可能
));
// stepを処理して次へ進むときは、完了するまで同じflowIdでadvance()を繰り返す

// 進行中のフローを中止する場合
$accounts->cancel(new AuthLoginCancelRequest(flowId: $login->flowId));
```
