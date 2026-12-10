# Git・GitHub

対象: ServerRpc（Client に紐づくサーバー全体の操作）

RPC 全体の概要とページ一覧は [RPC](../rpc.md) を参照してください。

## gitHubRepository

`gitHubRepository()->getById()`はGitHubリポジトリIDからowner/nameを解決し、`lookupBranchPullRequest()`は指定したhead ownerとブランチを、優先順に指定したリポジトリで検索します。どちらも`authInfo`をそのまま渡します。`getById()`の結果は`repository`にowner/nameを含み、見つからない場合は`null`です。Pull Request検索の`status`は`found`、`no-token`、`no-pr`、`lookup-failed`のいずれかで、未知の値は文字列のまま保持されるため例外になりません。`pullRequest`は見つかった場合の連想配列で、それ以外は`null`です。

```php
use Revolution\Copilot\Facades\Copilot;

$repository = Copilot::client()->rpc()->gitHubRepository();

$resolved = $repository->getById([
    'authInfo' => $authInfo,
    'repositoryId' => 12345,
]);

$lookup = $repository->lookupBranchPullRequest([
    'authInfo' => $authInfo,
    'headOwner' => 'octo',
    'baseRepositories' => [
        ['owner' => 'octo', 'name' => 'demo'],
        ['owner' => 'upstream', 'name' => 'demo'],
    ],
    'branch' => 'feature',
    'includeClosed' => false,
]);
```

## gitHubRelease

`gitHubRelease()->lookup()`でリリースを検索し、結果の`releaseJson`に含まれるアセットの`browser_download_url`を`downloadAsset()`に渡せます。各操作には`allocateRequestId()`で取得した別々のIDが必要です。このAPIは実験的です。

```php
use Revolution\Copilot\Enums\GitHubReleaseDownloadKind;
use Revolution\Copilot\Enums\GitHubReleaseLookupKind;
use Revolution\Copilot\Facades\Copilot;

// gitHubRelease
$release = Copilot::client()->rpc()->gitHubRelease();
$lookup = $release->lookup([
    'requestId' => $release->allocateRequestId()->requestId,
    'query' => 'tag',
    'value' => 'v1.2.3',
    'connectionAccount' => true,
]);

if ($lookup->kind === GitHubReleaseLookupKind::Found && $lookup->releaseJson !== null) {
    $data = json_decode($lookup->releaseJson, true, flags: JSON_THROW_ON_ERROR);
    $assetUrl = $data['assets'][0]['browser_download_url'] ?? null;

    if ($assetUrl !== null) {
        $download = $release->downloadAsset([
            'requestId' => $release->allocateRequestId()->requestId,
            'assetUrl' => $assetUrl,
            'connectionAccount' => true,
        ]);

        if ($download->kind === GitHubReleaseDownloadKind::Downloaded && $download->path !== null) {
            // ダウンロードしたファイルを使用し、不要になったら削除する
            unlink($download->path);
        }
    }
}
```

`connectionAccount: true`は`getSnapshot()`と同様に、この接続で選択中のアカウントを`authInfo`の代わりに使います。`authInfo`とは排他で、ダウンロードでは`snapshotRequestId`とも排他です。Laravel SDKはこれらをローカルで検証せず、そのままランタイムへ渡します。

ログイン拒否や失効などでアカウントを取得できない場合、検索は標準の環境トークンを使い、それもなければ認証なしで続行します。ダウンロードは匿名で続行します。アカウントの取得後に失効した場合、ダウンロードはフォールバックせず失敗します。省略時は従来どおりの動作で、公開リリースの検索・ダウンロードは匿名でも可能です。ダウンロード先は対応するリポジトリのHTTPSリリースURLである必要があり、完了したファイルは呼び出し側で削除してください。
