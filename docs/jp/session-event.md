# SessionEvent

Copilotからのメッセージはすべて `Revolution\Copilot\Types\SessionEvent` クラスです。最も使うことになるクラスなのでLaravel流の使い方ができるようにいろいろ追加しています。

## content()

一番重要なAIからの応答メッセージを取得します。

```php
$response = Copilot::run('1 + 1');
echo $response->content(); // '2'
// content()はnullなこともある
```

`__toString()`により強制的に型変換が行われた場合もメッセージ内容が返されます。

```php
echo (string) $response; // '2'
// nullにはならない。
```

## EventTypeの判定

`isAssistantMessage()`, `isUserMessage()`, `isIdle()`、`isAssistantMessageDelta()`は用意しています。他にもよく使うものがあれば追加します。

`is()`で任意のEventTypeを判定できます。

```php
if ($response->is(SessionEventType::HOOK_START)) {
    // フック開始イベントの場合の処理
}
```

`type()`はSessionEventType enumの値のstringを返します。

```php
echo $response->type()// 'assistant.message'
```

## `session.autopilot_stopped`

Autopilotが特定のリクエストの継続を停止した時に発生します。`$event->data['requestId']`で対象のメッセージID、`$event->data['reason']`で停止理由を確認できます。セッション全体がidleになったことを意味するイベントではありません。

## その他のセッションイベント

以下のイベントも `SessionEventType` で判別できます。ペイロードは他のイベントと同様に `$event->data` から取得します。

| イベント | 内容 |
|---|---|
| `session.autopilot_objective_changed` | Autopilotの目標状態ファイルの操作による変更 |
| `session.escalated` | より強いモデルまたはFusionプランへのエスカレーション |
| `session.escalation_reset` | 固定されたエスカレーションの解除 |
| `session.feedback_nudge` | 不満の兆候を受けた、セッション共有フィードバックのライブ限定の提案 |
| `session.fusion_feedback_requested` | Fusion評価のライブ限定の依頼。クライアントでの表示を保証しない |
| `session.fusion_feedback_completed` | 元の依頼のコンテキストを伴う、受理済みFusion評価のライブ通知 |
| `session.fusion_feedback_detail_submitted` | 受理済みの否定的なFusion評価に添えられた詳細。保存・再生されない |
| `session.journal_link` | 再生ヘッドと先行する番号付きジャーナルアーカイブの関連付け |
| `session.permissions_changed` | 権限モードの遷移 |
| `session.sandbox_state_changed` | ポリシー遷移後のライブセッションの読み取り専用サンドボックス状態 |
| `session.sensitivity_label_observation` | モデルリクエスト単位のプロバイダー報告による感度ラベルの観測。セッション全体のラベル設定ではない |
| `session.service_tier_changed` | セッションのサービスティア設定の変更。再開時に復元される |
| `assistant.service_tier_wait` | サービスティアの容量拒否後、モデルリクエストを再試行するまでの一時的な待機 |
| `hook.progress` | 実行中のフックプロセスからの一時的な進捗通知 |
| `ide.add_file_reference` | ファイルまたは選択範囲をcomposerに添付するIDEからの要求 |
| `ide.connection_changed` | IDEのライブ接続状態の変更 |
| `ide.elicitation_complete` | IDEからのelicitation完了通知 |
| `ide.selection_changed` | ライブIDEからの検証済みの選択または選択解除 |
| `mcp.oauth_recovery_completed` | ランタイム管理MCP OAuth回復の最終結果 |
| `next_action_prediction.changed` | メモリー内のみの現在の提案。`(epoch, revision)` が最大のスナップショットを保持 |

## failed() / successful()

`SESSION_ERROR`イベントタイプの場合にfailedになります。successfulは反対です。  
元は`isError()`でしたがLaravel流に変更しました。  

## throw()

LaravelのHttpやProcess同様に例外が発生するエラーでも保留しておき`throw()`メソッドで例外をスローします。エラーではない時は何もしないので以下のように書けます。

```php
$content = $response->throw()->content();
```

`SESSION_ERROR`イベントなら`Revolution\Copilot\Exceptions\SessionErrorException`, タイムアウト時は`Revolution\Copilot\Exceptions\SessionTimeoutException`がスローされる。

JSON-RPCのエラーでは`Revolution\Copilot\Exceptions\JsonRpcException`。

例外の一覧と捕捉方法は[例外・エラー処理](exceptions.md)を参照してください。

## Conditionable

`when()`や`unless()`メソッドが使えます。

```php
$response->when($response->isAssistantMessage(), function (SessionEvent $event) {
    // アシスタントメッセージの場合の処理
});
```

## Dumpable

`dump()`や`dd()`メソッドが使えます。

```php
$response->dump();
```

## Tappable

`tap()`メソッドが使えます。

```php
return $response->tap(function (SessionEvent $event) {
    // 何か処理
    info($event->content());
});
```

## InteractsWithData

これだけはSessionEventの`$data`プロパティに対する機能なので注意してください。  

`all()`, `has()`, `only()`, `collect()`などよく見るメソッドが揃っています。  
https://kawax.biz/jp/advanced/interacts-with-data

SessionEventはEventTypeによって`$data`プロパティの中身が異なるので、EventTypeに応じたデータアクセスを行う場合に便利です。

`content()`も実際にはInteractsWithDataのメソッドを使用しています。
```php
return $this->data('content', $default);

// よってdefaultを指定すればnullにはならない
echo $response->content('');
```

## toArray() / toJson()

SessionEvent全体を配列やJSONに変換できます。

```php
$array = $response->toArray();
$json = $response->toJson();
```

`collect()`も用意しようとしましたが、InteractsWithDataにあるので全体版はありません。必要な場合は通常の`collect()`ヘルパーを使います。
```php
$collect = collect($response->toArray());
```

## broadcast() / broadcastNow()

Laravel AI SDKの`StreamEvent`と同じインターフェースでブロードキャストできます。AI SDKではストリーミング時の機能ですが、SessionEventではどのEventTypeでも使用可能です。

```php
use Illuminate\Broadcasting\Channel;

$event->broadcast(new Channel('channel-name'));
```

`broadcastNow()`はキューを経由せず即時にブロードキャストします。

```php
$event->broadcastNow(new Channel('channel-name'));
```

ストリーミング時の使用例:

```php
use Illuminate\Broadcasting\Channel;
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\SessionEvent;

Copilot::start(function (CopilotSession $session) {
    $session->on(function (SessionEvent $event): void {
        if ($event->isAssistantMessageDelta()) {
            $event->broadcastNow(new Channel('copilot'));
        }
    });

    $session->sendAndWait(prompt: 'Tell me something about Laravel.');
}, config: new SessionConfig(streaming: true));
```

## agentId

サブエージェントのインスタンス識別子。ルート（メイン）エージェントおよびセッションレベルのイベントでは `null` になります。  
サブエージェントからのイベントには `agentId` が設定されています。

```php
if ($event->agentId !== null) {
    // サブエージェントからのイベント
    info("Sub-agent event: {$event->agentId}");
}
```

サブエージェントのストリーミングイベントの受信は `SessionConfig` の `includeSubAgentStreamingEvents` で制御できます。


## 実験的機能: Canvas runtime support (v1.0.0-beta.7+)

v1.0.0-beta.7以降、Canvas runtime supportが追加されました。以下の新しいイベントタイプが利用可能です：

- `SESSION_CANVAS_OPENED`: キャンバスが開かれた時
- `SESSION_CANVAS_REGISTRY_CHANGED`: キャンバスレジストリが変更された時
- `MCP_APP_TOOL_CALL_COMPLETE`: MCPアプリツール呼び出しが完了した時

これらのイベントは実験的機能のため、将来変更される可能性があります。

## v1.0.2 追加イベント

### `session.todos_changed`

プランモードのSQLite todoリストが変更された時に発生するイベント。`$data`にはtodoの変更内容が含まれます。

```php
if ($event->is(SessionEventType::SESSION_TODOS_CHANGED)) {
    // todoリストが変更された場合の処理
}
```

### `session.binary_asset`

バイナリアセット（画像など）がセッションに追加された時に発生するイベント。

```php
if ($event->is(SessionEventType::SESSION_BINARY_ASSET)) {
    // バイナリアセットが追加された場合の処理
}
```

## Auto tier ルーティング関連イベント

Auto tier switching（experimental）に伴い、以下の新しいイベントタイプが追加されました：

- `SESSION_AUTO_TIER_SWITCH_FAILED`: `session.auto_tier_switch_failed` - Auto routing preferenceの切り替えに失敗した時
- `SESSION_COMPLETION_RECEIPT`: `session.completion_receipt` (experimental) - 完了レシートが発行された時
- `SESSION_MCP_SERVER_REMOVED`: `session.mcp_server_removed` - MCPサーバーが削除された時
- `SESSION_MCP_SERVER_NEEDS_RECONNECT`: `session.mcp_server_needs_reconnect` - MCPサーバーの再接続が必要な時
- `SESSION_MCP_SERVER_TOOLS_LOADED`: `session.mcp_server_tools_loaded` - MCPサーバーのツール一覧が利用可能になった時
- `ASSISTANT_FUSION_PHASE_ACTIVITY`: `assistant.fusion_phase_activity` (experimental) - フュージョンフェーズのアクティビティが発生した時

`session.mcp_server_tools_loaded` は接続ごとに一度発生する一時イベントで、`data.serverName` と `data.toolCount` を含みます。永続化されません。`connected` になっただけではツールの読み込み完了を意味せず、接続状態を離れた後は次のこのイベントまで読み込み中として扱います。キャッシュ済みツールを使う場合は `connected` より先に届くことがあります。

```php
if ($event->is(SessionEventType::SESSION_AUTO_TIER_SWITCH_FAILED)) {
    // Auto tier切り替え失敗時の処理
}
```

これらのイベントは実験的機能を含むため、将来変更される可能性があります。

## Copilot CLI 1.0.93 追加イベント

### `tool.shell_output`

シェル実行中に出力チャンクごとに届く一時イベントです。`data.text` を追記し、`data.stream` (`stdout` / `stderr` / `terminal`) で出力元を判定できます。`data.sequence` はツール呼び出し内での配信順です。このイベントは永続化・再生されません。

従来の `tool.execution_partial_result` は統合済みの置換スナップショットであり、追記型のシェル出力には `tool.shell_output` を使います。

### `human_response.recorded`

ランタイムが管理する質問やプランレビューへの応答を記録する永続イベントです。`data.requestId` で元の要求に関連付けられ、`data.response` に回答内容が入ります。`data.actor` は応答の出所を示します。

## Copilot CLI 1.0.99 追加メタデータ

### Compactionイベント

`session.compaction_start` と `session.compaction_complete` の `data.compactionAttemptId` は、開始と完了を関連付けるIDです。モデル切り替えを伴う場合は `switchTargetModel`、切り替え先のプロンプトトークン予算が異なる場合は `targetPromptTokenLimit` も含まれます。

完了イベントには `initialModel`、`model`、`outcome`、`outcomeReason`、`failureReason`、`tokenAccountingBasis` などが含まれることがあります。`outcome` や理由は将来追加される値を含む文字列なので、固定のEnumとして扱わず、未知の値もそのまま保持してください。これらのフィールドがない場合は値が提供されていないことを表し、既定値を推測しないでください。

`session.compaction_summarized` は、バックグラウンド圧縮の要約処理が完了したが、まだ会話に適用されていないことを示すイベントです（`data.applyPending` は常に `true`）。適用または破棄の結果は後続の `session.compaction_complete` が正式な結果になります。

### ツール実行の使用量

`tool.execution_complete` の `data.toolUsage` は、ランタイムが所有するツール操作についてプロバイダーから報告された使用量です。会話モデルの `assistant.usage` とは別の使用量であり、ツール実行が失敗しても報告済みの使用量が含まれることがあります。`toolUsage.model` はツール操作で要求されたモデルで、会話モデルを示すものではありません。

トークン数や課金情報は一部だけ提供されることがあります。フィールドがない場合は利用不可であり、0トークンを意味しません。

```php
$usage = $event->data['toolUsage'] ?? null;
$inputTokens = $usage['inputTokens'] ?? null;
$imageTokens = $usage['inputTokensDetails']['imageTokens'] ?? null;
```

`inputTokensDetails` と `outputTokensDetails` のモダリティ別トークン数は、それぞれの合計値に含まれる内訳です。合計値に加算しないでください。`toolUsage.requestId` はランタイムによる重複配信・再生の排除用IDであり、上流の課金識別子ではありません。

`session.usage_checkpoint` と `session.shutdown` の `data.toolUsageRequestIds` も、会計スナップショットに含まれたツール操作を識別するランタイム内部の重複排除メタデータです。上流の課金IDとして扱わないでください。

### Fusion解決イベント

`session.fusion_resolved` の `data.selectedRuleId` は、サーバー側のルーティングによりローカルのルールとは異なるワークフローが選ばれた場合に、そのサーバールールを識別します。置き換えがない場合は省略されます。

## Copilot CLI 1.0.103 追加イベント

### `instruction.update`

ランタイムが権威ある開発者向け指示を更新した時に発生します。`data.content` が指示本文、`data.authority` が更新元（`runtime`、`host`、`managedPolicy`）、`data.boundary` が適用境界、`data.fallback` がプロバイダー非対応時の動作、`data.lifetime` が有効期間を示します。`data.name` は任意の診断用名称です。

```php
if ($event->is(SessionEventType::INSTRUCTION_UPDATE)) {
    $instruction = $event->data['content'];
}
```

`persistent` の更新はイベント順に保持され、再生・再開・巻き戻し・フォーク・圧縮後にも復元されます。`turn` の更新は一時的で、`ephemeral` が `true` になります。値は汎用配列として保持されるため、未知の列挙値もそのまま扱えます。
