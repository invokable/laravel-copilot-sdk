# 認証

Copilot SDKは複数の認証方法をサポートします。用途に合わせて選択してください。

## 認証方法

| 方法                       | 主な用途         | Copilotサブスクリプション | 備考                        |
|--------------------------|--------------|------------------|---------------------------|
| GitHubログイン（CLI）          | 開発・手動実行      | 必要               | `copilot` CLIのログイン情報を利用   |
| OAuth GitHub App / PAT   | ユーザーごとのトークン  | 必要               | `github_token`で指定         |
| 環境変数                     | CI/CD・サーバー運用 | 必要               | `COPILOT_GITHUB_TOKEN` など |
| BYOK（Bring Your Own Key） | 自前のモデルプロバイダー | 不要               | カスタムプロバイダー設定              |
| Microsoft Entra ID       | 組み込みサインイン    | Entraアプリ登録が必要 | `entra.clientId`でホストアプリを指定 |

BYOKは [custom-providers.md](./custom-providers.md) を参照。

## ホストアプリのGitHub OAuthアプリ

ランタイム管理のGitHubサインイン（ブラウザ、Entra/EMU交換、デバイスサインイン）でホストアプリ自身のGitHub.com OAuthアプリを使うには、クライアントIDを指定します。ブラウザサインインには対応するクライアントシークレットも指定してください。Entra/EMU交換とデバイスサインインではシークレットは不要です。両方を省略すると組み込みアプリが使われます。

```php
use Revolution\Copilot\Facades\Copilot;

Copilot::useStdio([
    'github_client_id' => config('services.github.client_id'),
    'github_client_secret' => config('services.github.client_secret'),
])->run(prompt: 'Hello');
Copilot::stop();
```

`githubClientId` / `githubClientSecret`でも指定できます。シークレットだけの指定や、空文字列・空白だけの値は受け付けません。これはユーザーのアクセストークンを指定する`github_token`とは別の設定です。TCP接続でも利用できますが、`connect`に対応しない古いランタイムでは例外が発生します。

シークレットは安全な設定ストアで管理し、JSON-RPCの送信イベントを記録する場合は`connect`の`githubClientSecret`を除外してください。

## Microsoft Entra ID

組み込みのMicrosoft Entraサインインとトークン更新には、ホストアプリの登録情報をクライアントに設定します。`clientId`にはEntraアプリ登録のアプリケーション（クライアント）IDを指定してください。型または配列で指定でき、空文字列と空白だけの値は受け付けません。

```php
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Types\EntraAuthConfig;

Copilot::useStdio([
    'entra' => new EntraAuthConfig(
        clientId: config('services.entra.client_id'),
        matsAppName: 'my-app',
        oneAuthApplicationId: 'my-oneauth-application-id',
    ),
])->run(prompt: 'Hello');
Copilot::stop();
```

配列で指定することもできます。

```php
Copilot::useStdio([
    'entra' => [
        'clientId' => config('services.entra.client_id'),
        'matsAppName' => 'my-app',
        'oneAuthApplicationId' => 'my-oneauth-application-id',
    ],
])->run(prompt: 'Hello');
Copilot::stop();
```

`matsAppName`と`oneAuthApplicationId`はどちらも任意の実験的な設定です。

- `matsAppName`はOneAuthがMicrosoft Auth Telemetry System（MATS）に報告するアプリケーション名です。省略または空白の場合、認証は無効にならずMATSテレメトリのみが無効になります。OneAuthは名前を正規化し、アプリを共有イベントテーブルにまとめる場合があります。
- `oneAuthApplicationId`はネイティブOneAuthのアプリケーション記述子IDです。省略または空白の場合は`clientId`が使われます。OAuthクライアントIDは変わらず、他アプリとのアカウント分離も行いません。

設定は`server.connect`ハンドシェイクでランタイムに渡されます。省略した任意項目は送信されず、空白文字列はそのまま送信されます。Entra設定を指定した場合、`connect`に対応しない古いランタイムでは設定を黙って破棄せず、`This runtime does not support Entra client configuration.`例外を送出します。`tokenProvider`を指定した場合も、ランタイムがハンドシェイクで有効を明示しなければ例外になります。ランタイムを更新してください。他の認証方法は引き続き利用できます。

### ホスト側トークンプロバイダー（実験的）

ホストアプリでEntraのアカウント選択とリソーストークン取得を管理する場合は、`entra.tokenProvider`コールバックを指定します。`entra.clientId`は引き続き必須です。コールバックには型付きの`EntraTokenAcquireRequest`と`CancellationToken`が渡され、`EntraTokenAcquireResult`または同等の配列を返します。

```php
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Support\CancellationToken;
use Revolution\Copilot\Types\Rpc\EntraTokenAcquireRequest;

// $entraAuth はホスト側の認証サービス
$entra = [
    'clientId' => config('services.entra.client_id'),
    'tokenProvider' => function (EntraTokenAcquireRequest $request, CancellationToken $signal) use ($entraAuth): array {
        if ($signal->isCancellationRequested()) {
            return ['kind' => 'cancelled'];
        }

        if ($request->kind === 'identity') {
            $identity = $entraAuth->selectIdentity(
                clientId: $request->clientId,
                reason: $request->reason,
                accountId: $request->accountId,
                signal: $signal,
            );

            if ($identity === null) {
                return ['kind' => 'unavailable'];
            }

            return [
                'kind' => 'identity',
                'accountId' => $identity->accountId,
                'tenantId' => $identity->tenantId,
            ];
        }

        $accessToken = $entraAuth->acquireTokenSilently(
            clientId: $request->clientId,
            accountId: $request->accountId,
            scopes: $request->scopes,
            audience: $request->audience,
            tenant: $request->tenant,
            skipCachedAccessToken: $request->skipCachedAccessToken ?? false,
            signal: $signal,
        );

        if ($accessToken === null) {
            return ['kind' => 'unavailable'];
        }

        return [
            'kind' => 'token',
            'accountId' => $request->accountId,
            'accessToken' => $accessToken,
        ];
    },
];

Copilot::useStdio([
    'entra' => $entra,
])->run(prompt: 'Hello');
Copilot::stop();
```

`identity`要求ではホスト側のアカウントを選択または再検証し、`token`要求では指定された`accountId`とスコープに対するトークンを取得します。`accountId`はランタイムのアカウントIDとは別の、不透明で安定したホスト側IDです。要求に`accountId`が含まれる場合、応答でも必ず同じIDを返してください。別アカウントへの切り替えはできません。

`reason`は`signIn`、`renewal`、`forceInteractive`のいずれかです。`renewal`は常にサイレントに処理し、対話を要求したり別アカウントを選んだりしないでください。`unavailable`または`cancelled`を返した場合は認証処理が終了し、ランタイムの組み込みサインインや別の認証手段にはフォールバックしません。渡された`CancellationToken`は要求または元の接続が終了したときにキャンセルされるため、ホスト側の処理にも伝播してください。このコールバック機能と関連型は実験的です。

## ネットワークコールバック

`network`設定で、ランタイムのプロキシ解決とKerberos Negotiate認証、Basic認証をホスト側のコールバックに委譲できます。利用するCopilotランタイムは`network.setProvider` RPCをサポートしている必要があります。未対応の場合、クライアント起動時にランタイムの更新を案内する例外が発生します。コールバックにはリクエスト型と、キャンセルを確認できる`CancellationToken`が渡されます。

```php
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Support\CancellationToken;
use Revolution\Copilot\Types\Rpc\NetworkAuthenticateBasicRequest;
use Revolution\Copilot\Types\Rpc\NetworkAuthenticateBasicResult;
use Revolution\Copilot\Types\Rpc\NetworkAuthenticateNegotiateRequest;
use Revolution\Copilot\Types\Rpc\NetworkResolveProxyRequest;

Copilot::useStdio([
    'network' => [
        'scope' => 'runtime',
        'resolveProxy' => function (NetworkResolveProxyRequest $request, CancellationToken $signal) use ($proxyResolver): ?string {
            return $proxyResolver->resolve($request->url, $signal);
        },
        'authenticateNegotiate' => function (NetworkAuthenticateNegotiateRequest $request, CancellationToken $signal) use ($credentials): ?string {
            return $credentials->acquire($request->spn, $signal);
        },
        'authenticateBasic' => function (NetworkAuthenticateBasicRequest $request, CancellationToken $signal) use ($credentials): ?NetworkAuthenticateBasicResult {
            return $credentials->forProxy($request->proxy, $request->previousRejected, $signal);
        },
    ],
])->run(prompt: 'Hello');
Copilot::stop();
```

`resolveProxy`は`PROXY proxy.example:8080; DIRECT`のようなPAC形式の文字列、または直接接続する`DIRECT`を返します。`null`はランタイム自身にプロキシを解決させます。`authenticateNegotiate`は`Negotiate `プレフィックスを含まない、単回使用のbase64 SPNEGOトークンを返し、資格情報がなければ`null`を返します。コールバックが例外を投げた場合はRPCが失敗し、直接接続にはフォールバックしません。SPNは資格情報を発行する前に検証してください。

`authenticateBasic`は実験的機能で、`https` / `wss`のトンネル接続に適用されます。`NetworkAuthenticateBasicResult`または`username` / `password`を持つ配列を返し、資格情報がなければ`null`を返します。ランタイムは回答をプロキシごとに記憶し、拒否されると`previousRejected`を`true`にして再度問い合わせます。別の資格情報か`null`を返してください。`realm`はプロキシ由来の未信頼テキストです。空のユーザー名は未供給扱いで、ユーザー名にコロンは使えず、ユーザー名とパスワードに制御文字は使えません。パスワードの省略は空パスワードを意味します。NegotiateとBasicの両方が提示された場合はNegotiateが優先され、利用できないか拒否された場合にBasicが使われます。

資格情報をログや永続ストレージに保存しないでください。JSON-RPCの送信イベントを監視する場合も、Basic認証の応答に資格情報が含まれるため記録しないでください。

`scope`は省略すると`connection`です。`connection`はこのクライアントが作成または再開したセッションのリクエストだけを対象にします。`runtime`は共有のバックグラウンド通信も対象にしますが、同時にこのscopeを保持できる接続は1つだけです。

## GitHubログイン（CLI）

`copilot` もしくは `gh` CLIでログイン済みの場合は、何も指定しなければ保存済みの認証情報が使われます。

```php
use Revolution\Copilot\Facades\Copilot;

$response = Copilot::run(prompt: 'Hello');
```

## OAuth GitHub App / PAT

OAuthフローで取得したユーザーアクセストークン、またはFine-grained PATを`github_token`に渡します。

- `gho_` / `ghu_` / `github_pat_` を想定
- `ghp_`（Classic PAT）は非推奨

```php
use Revolution\Copilot\Facades\Copilot;

$config = array_merge(config('copilot'), [
    'github_token' => $user->github_token,
]);

$response = Copilot::useStdio($config)->run(prompt: '...');
Copilot::stop();
```

`github_token`を指定すると`use_logged_in_user`は自動で`false`になります。明示的に切り替えたい場合は次の通り。

```php
$config = [
    'github_token' => $user->github_token,
    'use_logged_in_user' => true,
];
```

詳細は [github-token.md](./github-token.md) を参照。
`github_token`と`use_logged_in_user`はstdioモード専用です。TCPモードではCopilot CLI側で認証済みである必要があります。

## セッションごとのトークンプロバイダー

ユーザーごとに短命トークンを取得する場合は、`SessionConfig`の
`gitHubTokenProvider`にコールバックを指定できます。コールバックには`host`、
`sessionId`、`reason`（`initial`または`refresh`）が渡され、`token`を含む配列を返します。

```php
use Revolution\Copilot\Support\PermissionHandler;
use Revolution\Copilot\Types\SessionConfig;

$session = Copilot::client()->createSession(new SessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    gitHubTokenProvider: fn (array $request) => [
        'kind' => 'token',
        'accessToken' => $user->github_token,
        'expiresIn' => 3600,
    ],
));
```

`gitHubToken`と`gitHubTokenProvider`は同時に指定できません。

## ホスト生成シークレットのマスキング

MCP OAuthなどでホスト側が動的に取得したトークンを、Copilot CLIのredaction filterに登録できます。登録した値はsession logsやexportsでマスクされます。

```php
use Revolution\Copilot\Facades\Copilot;

$accessToken = $oauthProvider->getAccessToken();

Copilot::client()->rpc()->secrets()->addFilterValues([
    'values' => [$accessToken],
]);
```

これは`onMcpAuthRequest`によるトークン取得・受け渡しとは別の操作です。トークンを取得した後に明示的に呼び出してください。SDKは値を永続化したり、このRPCのために別途ログ出力したりしません。

## 環境変数

環境変数でトークンを渡す場合は、CLIが自動的に検出します。優先順位は上から順です。

1. `COPILOT_GITHUB_TOKEN`
2. `GH_TOKEN`
3. `GITHUB_TOKEN`

```dotenv
COPILOT_GITHUB_TOKEN=github_pat_xxx
```

```php
use Revolution\Copilot\Facades\Copilot;

$response = Copilot::run(prompt: 'Hello');
```

TCPモードではCLIサーバー側の環境変数を設定してください。

## 認証の優先順位

SDKは以下の順で認証情報を解決します。

1. `github_token`（明示指定）
2. 環境変数トークン（`COPILOT_GITHUB_TOKEN` → `GH_TOKEN` → `GITHUB_TOKEN`）
3. CLIに保存されたOAuth認証情報
4. `gh` CLIの認証情報

## 自動ログインを無効化

保存済みの認証情報を使いたくない場合は`use_logged_in_user`を`false`にします。

`false`にすると、認証に使われるのは明示的に指定したトークン（`github_token`）だけで、環境変数トークン（`COPILOT_GITHUB_TOKEN`、`GH_TOKEN`、`GITHUB_TOKEN`）は無視されます。

```php
use Revolution\Copilot\Facades\Copilot;

$response = Copilot::useStdio([
    'use_logged_in_user' => false,
])->run(prompt: 'Hello');
```

`github_token`と同様にstdioモードのみ対応です。TCPモードではCopilot CLI側で認証済みである必要があります。

## 認証状態の確認

`auth.getStatus`の結果を取得して確認できます。

```php
use Revolution\Copilot\Facades\Copilot;

$status = Copilot::client()->getAuthStatus();

if (! $status->isAuthenticated) {
    // 未認証
}
```

## アカウント一覧と対話型ログイン

```php
use Revolution\Copilot\Facades\Copilot;

$accounts = Copilot::client()->rpc()->account()->list();
foreach ($accounts as $account) {
    // $account->accountId / host / kind / login
}
```

ServerRpcの`account()->list()`は、接続で利用可能なアカウントを資格情報を含めずに返します。保存済みのIDや現在利用できない認証情報のアカウントも含まれる場合があります。`accountId`は不透明な識別子です。`entraEmu`または`microsoft365Copilot`の認証では、一覧で確認したベースアカウントのIDを`baseAccountId`に指定します。

```php
$authenticate = Copilot::client()->rpc()->account()->authenticate();
$flow = $authenticate->begin(['kind' => 'entra']);
$step = $authenticate->advance(['flowId' => $flow->flowId]);
// stepを処理しながら、同じflowIdでadvance()を繰り返す
// 進行中のフローを中止する場合: $authenticate->cancel($flow);
```

`begin()`はフローだけを作成し、`advance()`で返されるstepに応じてURLやデバイスコードを表示します。平文保存への同意を求められた場合のみ、次の`advance()`にユーザーの判断を渡します。認証完了時はアカウントが保存されますが、選択や既定設定はされません。詳細なRPC例は[モデル・ツール・アカウント](rpc/server-models.md#対話型ログインexperimental)と[ログ・シェル・使用量・テレメトリ・認証](rpc/session-activity.md)を参照してください。
