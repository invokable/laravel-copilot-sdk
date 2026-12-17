# モデル・ツール・アカウント

対象: ServerRpc（Client に紐づくサーバー全体の操作）

RPC 全体の概要とページ一覧は [RPC](../rpc.md) を参照してください。

```php
Copilot::client()->rpc()->ping();

// models
Copilot::client()->rpc()->models()->list();
// セッションごとのGitHubトークンで取得
Copilot::client()->rpc()->models()->list(new ModelsListRequest(gitHubToken: $token));
// モデルのトークン価格の単位を取得。models.listと同じアカウント選択情報を渡す
$priceUnits = Copilot::client()->rpc()->models()->listTokenPriceUnits(
    new ModelsListTokenPriceUnitsRequest(gitHubToken: $token),
);
// $priceUnits->units は modelId と TokenPriceUnit|string の unit を持つ
foreach ($priceUnits->units as $priceUnit) {
    if ($priceUnit->unit === TokenPriceUnit::NanoAiu) {
        // nano-AIU を AI Credits に換算する場合は 1,000,000,000 で割る
    }
}
// 組み込みモデルカタログ
Copilot::client()->rpc()->models()->getBuiltInCatalog();

// tools
Copilot::client()->rpc()->tools()->list();

// account
$accounts = Copilot::client()->rpc()->account()->list();
$authProviders = Copilot::client()->rpc()->account()->authProvider()->list();

// authInfoは資格情報を含まないAuthIdentity（未認証時はnull）
$currentAuth = Copilot::client()->rpc()->account()->getCurrentAuth();
$users = Copilot::client()->rpc()->account()->getAllUsers();
if ($currentAuth->authInfo !== null) {
    Copilot::client()->rpc()->account()->logout([
        'authInfo' => $currentAuth->authInfo->toArray(),
    ]);
}
// getAllUsersの各要素はauthInfoとは別にtokenを持つ場合がある

Copilot::client()->rpc()->account()->getQuota();
// セッションごとのGitHubトークンで取得
Copilot::client()->rpc()->account()->getQuota(new AccountGetQuotaRequest(gitHubToken: $token));

// 設定されたGitHubホスト名から絶対URLを解決（認証不要）
$hostUrl = Copilot::client()->rpc()->account()->getHostUrl([
    'copilotGhHost' => 'github.example.com',
])->url;

// 認証済みの資格情報を含まないidentityをCopilot Freeに登録
$enrollment = Copilot::client()->rpc()->account()->subscribeCopilotFree([
    'identity' => [
        'type' => 'token',
        'host' => 'https://github.com',
        'login' => 'octocat',
    ],
]);
// $enrollment->kind / $enrollment->status / $enrollment->message

// 現在のCopilot管理アカウントからサインアウト（experimental）
$signedOut = Copilot::client()->rpc()->account()->logoutCurrent();
// サインアウトした場合はtrue、対象アカウントがない場合はfalse

// tools largeOutput (experimental: 期限切れの大きなツール出力の整理)
Copilot::client()->rpc()->tools()->largeOutput()->cleanup();
```

## Decision models（experimental）

`listDecisionModels()`は`DecisionModelInfo`の配列を返します。decision modelは会話セッション用ではなく、通常の`listModels()`には含まれません。機能が無効な場合や利用可能なモデルがない場合は空配列です。`listModelsUsing()`のカスタムハンドラーを設定していても、decision model一覧はランタイムから取得します。

```php
use Revolution\Copilot\Enums\DecisionErrorKind;
use Revolution\Copilot\Exceptions\DecisionError;
use Revolution\Copilot\Facades\Copilot;

// decision models
$models = Copilot::client()->listDecisionModels();

try {
    $result = Copilot::client()->rpc()->decisions()->ask([
        'context' => ['kind' => 'text', 'text' => 'The service is failing.'],
        'questions' => [[
            'kind' => 'boolean',
            'name' => 'isUrgent',
            'instructions' => 'Is this urgent?',
        ]],
    ]);
    $answers = $result->answers;
} catch (DecisionError $error) {
    if ($error->kind === DecisionErrorKind::RateLimited) {
        $retryAfterMs = $error->data->retryAfterMs;
    }
    // 元のJSON-RPCエラーは$error->getPrevious()
}
```

`DecisionError`の`kind`は既知の`DecisionErrorKind`または未知の文字列です。`data`には必要に応じて`violations`、`statusCode`、`retryAfterMs`が含まれます。変換対象でないエラーはそのまま送出されます。

## 対話型ログイン（experimental）

`account()->authenticate()`は接続所有の認証フローです。`begin()`はプロバイダーに接続せず、アカウントも選択しません。`advance()`で返されたstepを処理して進め、完了するとアカウントが保存されますが、有効化や既定設定はされません。

```php
// account.authenticate: GitHubのデバイスコード認証
$authenticate = Copilot::client()->rpc()->account()->authenticate();
$flow = $authenticate->begin(['kind' => 'gitHub', 'method' => 'device-code']);
$step = $authenticate->advance(['flowId' => $flow->flowId]);

// stepのkindに応じてURLを開く、デバイスコードを表示するなどして、
// completedまたはfailedになるまで同じflowIdでadvance()を呼ぶ
// plaintext-consent-requiredの後はユーザーの判断をallowPlaintextに明示する
if ($step->toArray()['kind'] === 'plaintext-consent-required') {
    $step = $authenticate->advance([
        'flowId' => $flow->flowId,
        'allowPlaintext' => $userConsent,
    ]);
}

// 進行中のフローを中止する場合（保存済みアカウントは取り消されない）
$authenticate->cancel($flow);
```

`allowPlaintext`は`plaintext-consent-required`の後にのみ指定してください。`open-url`、`device-code`、`plaintext-consent-required`、`completed`、`failed`の各stepを処理します。`completed`には`account`、`failed`には`reason`と`message`が含まれます。`entraEmu`と`microsoft365Copilot`では、`account()->list()`で確認した保存済みの`baseAccountId`を指定します。認証完了後にセッションで使うには、[セッションのaccount](session-activity.md)で明示的に選択します。
