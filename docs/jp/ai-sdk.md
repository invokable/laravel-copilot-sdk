# Laravel AI SDK Integration

- 実験的な実装
- テキスト生成とClassificationに対応しています。他の機能は対応していません。

Laravel AI SDKをインストールしている時のみ有効化されるオプトイン機能です。

```shell
composer require laravel/ai
php artisan vendor:publish --provider="Laravel\Ai\AiServiceProvider"
```

`config/ai.php`に設定を追加

```php
// config/ai.php
    'default' => 'copilot',

    'providers' => [
        'copilot' => [
            'driver' => 'copilot',
            'key' => '',
        ],
    ],
```

`agent()`ヘルパーでの使い方。

```php
use function Laravel\Ai\agent;

$response = agent(
    instructions: 'You are an expert at software development.',
)->prompt('Tell me about Laravel');

echo $response->text;
```

ストリーミングも対応しています。`TextDelta`以外は未実装です。

```php
use Laravel\Ai\Streaming\Events\TextDelta;

use function Laravel\Ai\agent;

$stream = agent(
    instructions: 'You are an expert at software development.',
)->stream('Tell me about Laravel');

foreach ($stream as $event) {
    if ($event instanceof TextDelta) {
        echo $event->delta;
    }
}
```

Agentクラスを作る通常のLaravel AI SDKの使い方も可能ですが一部の機能にしか対応していません。

## Classification

Copilotのdecision modelを使い、共通のテキストまたは配列の状態について複数の質問に回答できます。decision modelおよびこの連携は **@experimental** であり、APIは変更される可能性があります。

```php
use Laravel\Ai\Classification;
use Laravel\Ai\Classification\Boolean;
use Laravel\Ai\Classification\Choice;
use Laravel\Ai\Classification\Score;

$response = Classification::of(['message' => 'サービスに障害が発生'])
    ->questions([
        'urgent' => new Boolean('緊急ですか？'),
        'team' => new Choice('担当チームは？', ['platform' => '基盤', 'product' => '製品']),
        'severity' => new Score('重大度は？', ['低', '中', '高']),
    ])
    ->classify(provider: 'copilot');

$urgent = $response['urgent']->probability;
$team = $response['team']->choice;
$severity = $response['severity']->score;
```

既定モデルは `gpt-6-luna-decisions` です。`config/ai.php` の `providers.copilot.models.classification.default` で変更できます。添付ファイルには対応していません。拒否された質問の回答は結果に含まれません。

`withProviderOptions()` の `purpose`、`selectionId`、`gitHubToken` は `decisions.ask` に渡されます。タイムアウトは `timeout()` で秒単位で指定します。質問数などのモデル制限違反は `DecisionError` として伝播します。
