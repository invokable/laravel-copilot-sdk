# Plugins・Extensions

対象: SessionRpc（Session に紐づくセッション単位の操作）

RPC 全体の概要とページ一覧は [RPC](../rpc.md) を参照してください。

```php
// plugins (experimental: プラグインの一覧)
$pluginList = $session->rpc()->plugins()->list();
// $pluginList->plugins[0]->displayName はマニフェスト由来の表示名（取得できない場合は null）
// 同名の直接インストールを指定する場合、list() の directSourceId を names に渡す
$session->rpc()->plugins()->enable(['names' => ['opaque-direct-source-id']]);
$session->rpc()->plugins()->disable(['names' => ['opaque-direct-source-id']]);
// キャッシュ済みカタログとバージョンを比較（checkoutの取得・更新やインストールは行わない）
use Revolution\Copilot\Types\Rpc\SessionPluginsCheckUpdateRequest;

$update = $session->rpc()->plugins()->checkUpdate(new SessionPluginsCheckUpdateRequest(
    name: 'eslint',
    marketplace: 'official',
)); // SessionPluginsCheckUpdateResult
// $update->updateAvailable が true の場合のみ更新あり
// plugin marketplaces (experimental: マーケットプレイスの更新確認・検索)
use Revolution\Copilot\Types\Rpc\PluginMarketplaceCheckUpdateRequest;
use Revolution\Copilot\Types\Rpc\PluginMarketplaceSearchRequest;

$marketplaceUpdate = $session->rpc()->plugins()->marketplaces()->checkUpdate(
    new PluginMarketplaceCheckUpdateRequest(name: 'official'),
); // MarketplaceCheckUpdateResult
// 利用可否が不明なマーケットプレイスはエラー。checkout の取得・更新は行わない
$search = $session->rpc()->plugins()->marketplaces()->search(
    new PluginMarketplaceSearchRequest(query: 'lint', forceRefresh: true),
); // PluginMarketplaceSearchResult
// $search->plugins は一致したプラグイン、$search->errors はマーケットプレイスごとの部分エラー
// Agent Finder ではなく、設定済みマーケットプレイス全体を検索する
// プラグインをリロード
$session->rpc()->plugins()->reload();
// オプションを指定してリロード
use Revolution\Copilot\Types\Rpc\PluginsReloadRequest;

$session->rpc()->plugins()->reload(new PluginsReloadRequest(
    reloadMcp: true,      // MCPサーバー設定を再読み込み
    reloadHooks: true,    // フックを再読み込み
    reloadCustomAgents: false, // カスタムエージェントを再読み込みしない
));
// セッションのソフトなプラグイン既定値を取得（設定の永続化やインストールは行わない）
$defaults = $session->rpc()->plugins()->getDefaults(); // SessionPluginDefaults
// $defaults->defaultEnabledPlugins はマネージド既定値がTeam既定値を上書きした結果
// $defaults->teamDefaultEnabledPlugins はTeamのみの既定値
// $defaults->extraKnownMarketplaces はインストール時のフォールバック

// extensions (experimental: エクステンションの管理)
$policy = $session->rpc()->extensions()->getPolicy(); // ExtensionManagedPolicy
// $policy->standalone は allowed / plugin_only / pending
// ポリシーはスナップショットであり、起動許可のトークンではありません。実際の起動判断には使わないでください
$session->rpc()->extensions()->list();
$session->rpc()->extensions()->enable(new ExtensionsEnableRequest(id: 'project:my-ext'));
$session->rpc()->extensions()->disable(new ExtensionsDisableRequest(id: 'project:my-ext'));
use Revolution\Copilot\Types\Rpc\ExtensionsSetDisabledRequest;

$disabled = $session->rpc()->extensions()->setDisabled(
    new ExtensionsSetDisabledRequest(ids: ['user:my-ext']),
); // ExtensionList
// セッション単位の上書きであり永続化されません。全体の無効化とmanaged policyが優先されます
// コールド再開時は再指定してください。空配列はこのセッションの上書きだけを消します
$session->rpc()->extensions()->reconcile(); // host-only: 実効membershipを再同期し、settled listを返す
$session->rpc()->extensions()->reload();
```
