# Next Action Prediction

対象: SessionRpc（Session に紐づくセッション単位の操作）

RPC 全体の概要とページ一覧は [RPC](../rpc.md) を参照してください。

## 提案の要求（experimental）

`suggest()`はその場で提案を要求します。先に`updateInput()`で入力状態を報告してください。

```php
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Facades\Copilot;

Copilot::start(function (CopilotSession $session): void {
    // nextActionPrediction
    $prediction = $session->rpc()->nextActionPrediction();
    $prediction->updateInput([
        'inputId' => 'composer',
        'version' => 1,
        'text' => '',
        'length' => 0,
        'focused' => true,
    ]);

    $result = $prediction->suggest();
    $suggestionId = $result->suggestionId;
    $reason = $result->reason;
});
```

結果は提案がある場合に`suggestionId`、ない場合に`reason`のどちらか一方を持ちます。理由は`disabled`、`ineligible`、`declined`、`failed`、`cancelled`のいずれかです。提案自体は`next_action_prediction.changed`イベントでも通知されます。

## 提案への操作・入力状態・外部セッション（experimental）

ホストクライアントは、提案への操作、入力中の状態、ランタイムが管理していない外部セッションを報告できます。3 メソッドの返り値はありません。

```php
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Enums\NextActionInteractionAction;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Types\Rpc\NextActionPredictionReportInteractionRequest;

Copilot::start(function (CopilotSession $session): void {
    // nextActionPrediction
    $prediction = $session->rpc()->nextActionPrediction();
    $prediction->reportInteraction(new NextActionPredictionReportInteractionRequest(
        suggestionId: 'suggestion-id',
        action: NextActionInteractionAction::Dismissed,
        reason: '不要な提案',
    ));

    $prediction->updateInput([
        'inputId' => 'composer',
        'version' => 1,
        'text' => '',
        'length' => 0,
        'focused' => true,
    ]);

    $prediction->reportSessions([
        'sessions' => [[
            'id' => 'external-session-id',
            'title' => '外部セッション',
            'updatedAt' => 1735689600000,
            'turns' => [[
                'at' => 1735689500000,
                'userMessage' => '質問',
                'assistantResponse' => '回答',
            ]],
        ]],
    ]);
});
```

`reportInteraction()`の`action`は`shown`（表示）、`accepted`（入力欄にコピー。送信は意味しない）、`dismissed`（却下）、`applied`（送信または回答）です。`applied`では、質問やプランの完了済み`requestId`、または通常の送信の`messageId`のいずれか一方を指定します。`messageId`は`user.message`イベントの後に報告します。

`updateInput()`の`version`は変更ごとに増やし、約 0.4 秒にデバウンスします。質問の回答欄では`requestId`と`questionId`も指定できます。秘密の入力欄では`text`を省略します。上流の指定コミットでは`length`と`focused`は必須です。

`reportSessions()`は直近 7 日間に活動した外部セッションの一覧を前回の一覧と置き換えます。時刻は Unix epoch からのミリ秒で、`turns`には最初のターンと最新のターンを古い順に指定します。データは置き換え時またはセッション終了までメモリ内に保持されます。外部会話や入力を送信する前に、機密情報の取り扱いを確認してください。

`NextActionPredictionOptions`はポリシー用の型です。`suggestReplies`（返信）、`suggestSteers`（実行中のステア）、`suggestRedrafts`（入力停止時の返信の書き直し）、`suggestAnswers`（`ask_user`への回答）、`suggestPlanReviews`（プランレビューへの応答）は自動提案の切り替えで、いずれも既定は`true`です。これらの切り替えは明示的な`suggest()`には影響しません。`session.options.update`への組み込みはこの機能の対象外です。
