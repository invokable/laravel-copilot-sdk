# Session Hooks

`hooks` を使うと、Copilot セッションの各ライフサイクルで処理を差し込めます。  
ツール実行制御、監査ログ、プロンプト補強、エラーハンドリングなどを、コア実装を変更せずに追加できます。
これはカスタムエージェント定義内の宣言型 `hooks` や、ファイルベースフック読み込みとは別の機能です。エージェント単位の設定は[カスタムエージェント](./custom-agents.md#エージェント単位の宣言型フック)を参照してください。

## ファイルベースフックの検出

`hookDirectories` には、ファイルベースフックを検出する明示的なルートを指定できます。これは検出専用で、エージェントに一般的なファイルアクセス権限を付与しません。`enableConfigDiscovery` や `enableFileHooks` が無効でも明示ルートは利用でき、相対パスは指定時の有効な `workingDirectory` を基準に一度だけ解決されます。省略または `null` は他の検出元を変更せず、`[]` は明示したSDKルートだけをクリアします。フックのソース無効化設定や Managed Settings は引き続き適用されます。

`enableFileHooks` はリポジトリ由来のファイルフック（`.github/hooks/` や信頼されたリポジトリ設定のルート）を制御します。明示的な `hookDirectories` やPHPコールバックの `hooks` は無効化しません。

ユーザー／プラグイン由来のフックは `enableHostHooks` で別に制御できます。セッション終了フックのタイミングを含む詳細は[ホストフックとセッション終了タイミング](./session-config.md#ホストフックとセッション終了タイミング)を参照してください。

```php
use Revolution\Copilot\Types\SessionConfig;

$config = new SessionConfig(
    workingDirectory: '/workspace/project',
    enableFileHooks: false,
    hookDirectories: ['../shared-hooks'],
);
```

## フックの流れ

```mermaid
flowchart LR
    A[Session starts] -->|onSessionStart| B[User prompt]
    B -->|onUserPromptSubmitted| C[Pre tool]
    C -->|onUserPromptTransformed| C
    C -->|onPreToolUse| D[Tool execution]
    D -->|onPostToolUse| E{Continue?}
    E -->|yes| C
    E -->|no| F[Session ends]
    F -->|onSessionEnd| G((Done))
    C -. error .-> H[onErrorOccurred]
    D -. error .-> H
    D -.MCP call.-> I[onPreMcpToolCall]
```

## 基本的な使い方

```php
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Types\SessionHooks;
use Revolution\Copilot\Types\Hooks\ErrorOccurredHookInput;
use Revolution\Copilot\Types\Hooks\ErrorOccurredHookOutput;
use Revolution\Copilot\Types\Hooks\PostToolUseHookInput;
use Revolution\Copilot\Types\Hooks\PostToolUseHookOutput;
use Revolution\Copilot\Types\Hooks\PreMcpToolCallHookInput;
use Revolution\Copilot\Types\Hooks\PreMcpToolCallHookOutput;
use Revolution\Copilot\Types\Hooks\PreToolUseHookInput;
use Revolution\Copilot\Types\Hooks\PreToolUseHookOutput;
use Revolution\Copilot\Types\Hooks\SessionEndHookInput;
use Revolution\Copilot\Types\Hooks\SessionEndHookOutput;
use Revolution\Copilot\Types\Hooks\SessionStartHookInput;
use Revolution\Copilot\Types\Hooks\SessionStartHookOutput;
use Revolution\Copilot\Types\Hooks\UserPromptSubmittedHookInput;
use Revolution\Copilot\Types\Hooks\UserPromptSubmittedHookOutput;
use Revolution\Copilot\Types\Hooks\UserPromptTransformedHookInput;
use Revolution\Copilot\Types\Hooks\UserPromptTransformedHookOutput;

Copilot::start(function (CopilotSession $session) {
    $response = $session->sendAndWait(prompt: 'READMEの要点をまとめて');
    dump($response->content());
}, config: [
    'model' => 'gpt-5',
    'hooks' => new SessionHooks(
        onSessionStart: function (SessionStartHookInput $input): ?SessionStartHookOutput {
            return new SessionStartHookOutput(
                additionalContext: "Project root: {$input->cwd}",
            );
        },

        onUserPromptSubmitted: function (UserPromptSubmittedHookInput $input): ?UserPromptSubmittedHookOutput {
            if (str_starts_with($input->prompt, '/fix')) {
                return new UserPromptSubmittedHookOutput(
                    modifiedPrompt: '現在のエラーを修正して、変更点を要約して。',
                );
            }

            return null;
        },

        // 生成コンテキスト適用後、履歴保存前の変換済みプロンプトを調整
        onUserPromptTransformed: function (UserPromptTransformedHookInput $input): ?UserPromptTransformedHookOutput {
            return new UserPromptTransformedHookOutput(
                modifiedTransformedPrompt: trim($input->transformedPrompt),
            );
        },

        onPreToolUse: function (PreToolUseHookInput $input): ?PreToolUseHookOutput {
            $blocked = ['bash', 'shell', 'delete_file'];

            if (in_array($input->toolName, $blocked, true)) {
                return new PreToolUseHookOutput(
                    permissionDecision: 'deny',
                    permissionDecisionReason: "{$input->toolName} はこの環境では許可されていません",
                );
            }

            return new PreToolUseHookOutput(permissionDecision: 'allow');
        },

        onPostToolUse: function (PostToolUseHookInput $input): ?PostToolUseHookOutput {
            if ($input->toolName === 'read_file') {
                return new PostToolUseHookOutput(
                    additionalContext: '必要なら関連ファイルも探索して比較してください。',
                );
            }

            return null;
        },

        onErrorOccurred: function (ErrorOccurredHookInput $input): ?ErrorOccurredHookOutput {
            if ($input->errorContext === 'model_call' && $input->recoverable) {
                return new ErrorOccurredHookOutput(
                    errorHandling: 'retry',
                    retryCount: 2,
                    userNotification: '一時的なモデルエラーのためリトライします。',
                );
            }

            return null;
        },

        onSessionEnd: function (SessionEndHookInput $input): ?SessionEndHookOutput {
            if ($input->reason !== 'complete') {
                return new SessionEndHookOutput(
                    sessionSummary: "Session ended with reason: {$input->reason}",
                );
            }

            return null;
        },
    ),
]);
```

## 利用可能なフック

| Hook | 発火タイミング | 主な用途 |
|---|---|---|
| `onSessionStart` | セッション開始（new/resume/startup） | 初期コンテキスト注入、設定上書き |
| `onUserPromptSubmitted` | ユーザープロンプト送信時 | プロンプト補強、テンプレート展開、入力フィルタ |
| `onUserPromptTransformed` | ランタイムによる変換後、履歴保存前 | 変換済みプロンプトの最終調整 |
| `onPreToolUse` | ツール実行前 | 許可/拒否/要確認、引数改変、出力抑制 |
| `onPostToolUse` | ツール実行後 | 結果改変、機密情報マスク、監査ログ |
| `onPreMcpToolCall` | MCPツール実行直前 | MCPメタデータの検査・設定・削除 |
| `onErrorOccurred` | セッション内エラー発生時 | リトライ、通知、エラー分類処理 |
| `onSessionEnd` | セッション終了時 | クリーンアップ、メトリクス記録、終了サマリ |
| `onAgentStop` | トップレベルエージェントが自然に停止した時 | `decision: 'block'` で継続実行させ、`reason` をフォローアップメッセージとして投入 |
| `onSubagentStart` | サブエージェントの最初のターン開始前 | `additionalContext` を子エージェントの初期プロンプトに追加 |
| `onSubagentStop` | サブエージェントのターン完了後 | 継続指示を返すか、親に報告する応答を置換 |

`null` を返すとデフォルト動作が継続されます。

単独セッションは、プロンプトへの応答が完了しても終了しません。`onSessionEnd` はプロンプトごとではなく、セッションが切断・破棄されるときに実行されます。

`onUserPromptSubmitted`は`decision: 'block'`を返してプロンプトを拒否できます。拒否された場合、モデルターンは開始されず、ユーザーメッセージも記録されません。`reason`を指定すると、その内容が`warningType: "policy_blocked"`の一時的な`session.warning`イベントに含まれます。

```php
onUserPromptSubmitted: function (UserPromptSubmittedHookInput $input): ?UserPromptSubmittedHookOutput {
    if (str_contains($input->prompt, 'restricted')) {
        return new UserPromptSubmittedHookOutput(
            decision: 'block',
            reason: 'このプロンプトは許可されていません。',
        );
    }

    return null;
},
```

## 代表的なユースケース

### 1) Permission Control（実行制御）

- `onPreToolUse` で許可ツールを allow-list 方式にする
- 破壊的操作は `permissionDecision: 'ask'` で人間承認
- `permissionDecisionReason` で拒否理由を明示
- `toolName` の候補は [Tools](./tools.md) の一覧で確認する（例: `view`, `glob`, `bash`）

### 2) Auditing / Compliance（監査）

- `onSessionStart` / `onUserPromptSubmitted` / `onPreToolUse` / `onPostToolUse` / `onSessionEnd` を組み合わせて監査イベントを収集
- 収集データはセッションID単位で永続化

### 3) Prompt Enrichment（入力補強）

- `onSessionStart` でプロジェクト情報（言語、FW、規約）を `additionalContext` に追加
- `onUserPromptSubmitted` でショートカット（`/fix`, `/test`）を展開

### 4) Result Filtering（結果整形）

- `onPostToolUse` で API key / token / password などをマスク
- 長すぎる結果は要約化し、必要時のみ詳細を返す

### 5) Error Recovery（障害復旧）

- `onErrorOccurred` で `model_call` かつ `recoverable=true` のときだけ `retry`
- 非回復系は `userNotification` で利用者向けに簡潔に通知

### 6) Session Metrics（計測）

- `onSessionStart` で開始時刻を記録
- `onPreToolUse` / `onUserPromptSubmitted` でカウンタ更新
- `onSessionEnd` で所要時間・ツール回数・終了理由を出力

## Hook Input / Output 型

### 共通入力（`BaseHookInput`）

| プロパティ | 型 | 説明 |
|---|---|---|
| `sessionId` | `string` | 関連するランタイムセッションID。子ツールのフックでは子セッション、サブエージェントの開始/停止フックでは親セッションID |
| `timestamp` | `int` | フック発火時刻（Unix ms） |
| `cwd` | `string` | 現在の作業ディレクトリ |
| `agentId` | `?string` | フックを実行するサブエージェントのアクターID |
| `agentType` | `?string` | サブエージェントの種類 |
| `parentAgentId` | `?string` | 直近の親アクターID |

これらのフィールドはサブエージェントがアクターとなるフックで利用できます。ルートエージェントのフックには含まれず、古いランタイムでは情報がない場合にフィールド自体が省略されます。そのため、いずれも `null` になることがあります。

### `PreToolUseHookInput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `toolName` | `string` | 実行予定ツール名 |
| `toolArgs` | `mixed` | 実行予定引数 |

### `PreToolUseHookOutput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `permissionDecision` | `?string` | `allow` / `deny` / `ask` |
| `permissionDecisionReason` | `?string` | 拒否/確認時の理由 |
| `modifiedArgs` | `mixed` | 上書き後の引数 |
| `additionalContext` | `?string` | 追加コンテキスト |
| `suppressOutput` | `?bool` | ツール出力を抑制 |

### `PostToolUseHookInput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `toolName` | `string` | 実行済みツール名 |
| `toolArgs` | `mixed` | 実行時引数 |
| `toolResult` | `ToolResultObject\|array` | ツール結果 |

### `PostToolUseHookOutput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `modifiedResult` | `ToolResultObject\|array\|null` | 改変後の結果 |
| `additionalContext` | `?string` | 追加コンテキスト |
| `suppressOutput` | `?bool` | ツール結果表示を抑制 |

### `UserPromptSubmittedHookInput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `prompt` | `string` | ユーザー入力プロンプト |

### `UserPromptSubmittedHookOutput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `modifiedPrompt` | `?string` | 改変後プロンプト |
| `additionalContext` | `?string` | 補足コンテキスト |
| `suppressOutput` | `?bool` | 応答表示の抑制 |
| `decision` | `?string` | `block`でプロンプトを拒否し、モデルターンとユーザーメッセージの記録を抑止 |
| `reason` | `?string` | 拒否理由。`session.warning`イベントに含まれる |

### `UserPromptTransformedHookInput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `prompt` | `string` | ユーザーが送信した元のプロンプト |
| `transformedPrompt` | `string` | ランタイムのコンテキスト変換後プロンプト |

### `UserPromptTransformedHookOutput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `modifiedTransformedPrompt` | `?string` | 最終的に保存・送信する変換済みプロンプト |

### `SessionStartHookInput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `source` | `string` | `startup` / `resume` / `new` |
| `initialPrompt` | `?string` | 初期プロンプト |

### `SessionStartHookOutput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `additionalContext` | `?string` | セッション初期コンテキスト |
| `modifiedConfig` | `?array` | セッション設定の部分上書き |

### `SessionEndHookInput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `reason` | `string` | `complete` / `error` / `abort` / `timeout` / `user_exit` |
| `finalMessage` | `?string` | 最終メッセージ |
| `error` | `?string` | 終了時エラー。ランタイムがエラーオブジェクトを渡す場合、`message` が文字列ならその値、そうでなければオブジェクトのJSON文字列 |

### `SessionEndHookOutput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `suppressOutput` | `?bool` | 最終出力の抑制 |
| `cleanupActions` | `?array` | 実行したクリーンアップ情報 |
| `sessionSummary` | `?string` | セッション要約 |

### `ErrorOccurredHookInput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `error` | `string` | エラーメッセージ。ランタイムがエラーオブジェクトを渡す場合、`message` が文字列ならその値、そうでなければオブジェクトのJSON文字列 |
| `errorContext` | `string` | `model_call` / `tool_execution` / `system` / `user_input` |
| `recoverable` | `bool` | 回復可能か |

### `ErrorOccurredHookOutput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `suppressOutput` | `?bool` | エラー表示の抑制 |
| `errorHandling` | `?string` | `retry` / `skip` / `abort` |
| `retryCount` | `?int` | リトライ回数 |
| `userNotification` | `?string` | 利用者への通知文 |

### `AgentStopHookInput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `stopReason` | `?string` | 停止理由（例: `"end_turn"`） |
| `transcriptPath` | `?string` | セッショントランスクリプトのパス（存在する場合） |
| `stopHookActive` | `?bool` | 直前の `block` 決定による再入かどうか |

### `AgentStopHookOutput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `decision` | `?string` | `"block"` を返すとエージェントの停止をキャンセルして継続 |
| `reason` | `?string` | 継続時にフォローアップメッセージとして投入される理由 |

### `SubagentStartHookInput`

`onSubagentStart` には `SubagentStartHookInput` が渡されます。`transcriptPath` と `agentName` は必須で、`agentDisplayName` と `agentDescription` は任意です。

### `SubagentStartHookOutput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `additionalContext` | `?string` | サブエージェントの初期プロンプトに追加するコンテキスト |

### `SubagentStopHookInput`

`onSubagentStop` には `SubagentStopHookInput` が渡されます。`agentType`、`stopReason`（`end_turn`）、`response` に加えて開始フックの情報を含みます。

### `SubagentStopHookOutput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `decision` | `?string` | `block` で子エージェントを継続。`allow` または省略で応答を受け入れる |
| `reason` | `?string` | `block` を返す場合の継続理由 |
| `modifiedResponse` | `?string` | 親へ報告する応答の置換内容。`block` と併用した場合は有効な block が優先 |

```php
use Revolution\Copilot\Types\Hooks\SubagentStartHookInput;
use Revolution\Copilot\Types\Hooks\SubagentStartHookOutput;
use Revolution\Copilot\Types\Hooks\SubagentStopHookInput;
use Revolution\Copilot\Types\Hooks\SubagentStopHookOutput;
use Revolution\Copilot\Types\SessionHooks;

$hooks = new SessionHooks(
    onSubagentStart: function (SubagentStartHookInput $input): ?SubagentStartHookOutput {
        return new SubagentStartHookOutput(
            additionalContext: "Review {$input->agentName} using the repository conventions.",
        );
    },
    onSubagentStop: function (SubagentStopHookInput $input): ?SubagentStopHookOutput {
        if (str_contains($input->response, 'TODO')) {
            return new SubagentStopHookOutput(
                decision: 'block',
                reason: 'Resolve the remaining TODO before finishing.',
            );
        }

        return null;
    },
);
```

### `PreMcpToolCallHookInput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `sessionId` | `string` | フックを発火させたセッションのランタイムID |
| `timestamp` | `int` | フック発火時刻（Unix ms） |
| `workingDirectory` | `string` | 現在の作業ディレクトリ |
| `serverName` | `string` | MCPサーバー名 |
| `toolName` | `string` | 実行予定MCPツール名 |
| `arguments` | `mixed` | ツールに渡す引数 |
| `toolCallId` | `?string` | ツール呼び出しID（オプション） |
| `_meta` | `?array<string, mixed>` | ツール呼び出しメタデータ（オプション） |

### `PreMcpToolCallHookOutput`

| プロパティ | 型 | 説明 |
|---|---|---|
| `metaToUse` | `?array<string, mixed>` | 使用するメタデータ（null: 現在の_metaを保持、空配列[]: _metaを削除、配列: _metaを置換） |

**`metaToUse` の動作:**
- プロパティが設定されていない（`null`）: 現在のリクエストの `_meta` を保持
- 空配列 `[]`: リクエストから `_meta` を削除
- 配列データ: この配列を `_meta` として使用

**使用例:**

```php
// MCPツールコールのメタデータを監視・変更
onPreMcpToolCall: function (PreMcpToolCallHookInput $input): ?PreMcpToolCallHookOutput {
    // 特定のサーバーにtraceIDを追加
    if ($input->serverName === 'github' && $input->_meta === null) {
        return new PreMcpToolCallHookOutput(
            metaToUse: ['traceId' => uniqid('trace_', true)],
        );
    }
    
    // 機密情報を含むメタデータを削除
    if ($input->_meta && isset($input->_meta['authToken'])) {
        return new PreMcpToolCallHookOutput(
            metaToUse: [], // メタデータを削除
        );
    }
    
    return null; // デフォルト動作（メタデータをそのまま保持）
},
```

## ToolResultObject

ツール実行結果の標準オブジェクトです。

| プロパティ | 型 | 説明 |
|---|---|---|
| `textResultForLlm` | `?string` | LLM に渡すテキスト結果 |
| `resultType` | `?string` | `success` / `failure` / `rejected` / `denied` |
| `resultForAssistant` | `?array` | アシスタント向け結果データ |

## ベストプラクティス

1. 重い処理（DB書き込み・外部HTTP）はフック内で直実行せず、必要なら非同期化する。  
2. 変更が不要なときは `null` を返してデフォルト動作に任せる。  
3. `permissionDecision` は可能な限り明示する。  
4. クリティカルエラーは抑制しすぎず、必ずログ/通知経路を持つ。  
5. セッション単位の状態は session id ベースで管理し、`onSessionEnd` で掃除する。

## 参考

- [SessionConfig](./session-config.md)
- [SessionEvent](./session-event.md)
- [Session Lifecycle Event](./session-lifecycle-event.md)
- [Tools](./tools.md)
