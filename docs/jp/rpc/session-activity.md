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

## account（experimental: セッションのアカウント）

`account()`ではセッションで選択中のアカウントを取得し、保存済みアカウントへの切り替えやログアウトを行います。アカウント一覧と認証プロバイダー一覧はServerRpcの`account()`から取得します。これらのRPCはexperimentalです。

```php
use Revolution\Copilot\Types\Rpc\AccountSetActiveRequest;

// account: セッションで選択中のアカウント
$account = $session->rpc()->account();
$active = $account->getActive();
// $active は選択中のAccount。選択されていない場合はnull

// セッションが推論に使う現在のアカウントのクォータ
$quota = $account->getQuota(['cachePolicy' => 'refresh']);
// cachePolicyは省略時または'default'で最近の値を再利用し、不足・期限切れ時は取得
// 'cacheOnly'はローカル観測値だけ、'refresh'はプロバイダーから最新値を取得
// $quota->meters は既知の許容量、$quota->details はprovider固有の詳細

// account()->list()で取得したaccountIdを使って切り替え
$account->setActive(new AccountSetActiveRequest(accountId: $accountId));
$errors = $account->lastErrors(); // 直近の認証試行の検証エラー

// 現在のセッションのアカウントからログアウト
$account->logout();
```

`getActive()`は選択状態を読むだけで、資格情報の発見や適用は行いません。`setActive()`には`account()->list()`で取得した不透明なアカウントIDを指定し、外部資格情報は選択しません。`logout()`は値を返さず、別のアカウントへ自動で切り替えません。別の保存済みアカウントのログアウトにはServerRpcの`account()->logout()`を使います。

`getQuota()`はセッションが推論に使用するアカウントのクォータを読みます。セッションだけが所有する資格情報も含みます。`meters`はProviderごとに報告される既知の許容量で、空配列は枯渇を意味しません。クォータ枯渇は`details`と警告イベントを確認してください。`details`が省略される場合は利用可能なprovider情報がありません。

`cacheOnly`で`meters`が空か`details`がない場合はローカル読取ミスであり、枯渇の証拠ではありません。`details->provider === 'copilot'`なら`details->snapshots`でGitHub Copilotの予算を確認し、`m365`なら`details->snapshot`や`details->admission`と`acquisitionStatus`を確認します。

これらのクォータRPCはexperimentalで、将来のSDKまたはCLIリリースで変更または削除される可能性があります。対話型ログインは[サーバー側の認証フロー](server-models.md#対話型ログインexperimental)を参照してください。
