# Tools

Copilot CLIのビルトインツールはデフォルトで有効です。ここで指定できるのはカスタムツールです。

## 基本的な使い方

SessionConfigの `tools` にツールの定義を指定します。

`Tool::define()`は他言語版の`defineTool`と同様のヘルパーです。  
parametersにはLaravel自身がLaravel MCPで使っているJsonSchemaを使用可能です。JsonSchemaを使わず直接配列を指定も可能です。

`title` でツールの表示名を指定できます。`idempotent: true` は、そのツールに副作用がないことをランタイムに伝えます。どちらも省略可能です。

```php
use Illuminate\Support\Facades\Artisan;
use Illuminate\JsonSchema\JsonSchema;
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\Tool;
use Revolution\Copilot\Types\ToolResultObject;

use function Laravel\Prompts\{info, note, spin, warning};

Artisan::command('copilot:tools', function () {
    $facts = [
        'PHP' => 'A popular general-purpose scripting language that is especially suited to web development.',
        'Laravel' => 'A web application framework with expressive, elegant syntax.',
    ];

    $parameters = JsonSchema::object(
        properties: [
            'topic' => JsonSchema::string()
                ->description('Topic to look up (e.g., "PHP", "Laravel")')
                ->required(),
        ],
    )->toArray();

    $config = new SessionConfig(
        tools: [
            Tool::define(
                name: 'lookup_fact',
                description: 'Returns a fun fact about a given topic.',
                parameters: $parameters,
                handler: function (array $params, array $invocation) use ($facts): array {
                    $topic = $params['topic'] ?? '';

                    $fact = $facts[$topic] ?? null;

                    if (! $fact) {
                        return new ToolResultObject(
                            textResultForLlm: "No fact stored for {$topic}.",
                            resultType: 'failure',
                            sessionLog: "lookup_fact: missing topic {$topic}",
                            toolTelemetry: [],
                        );
                    }

                    return new ToolResultObject(
                        textResultForLlm: $fact,
                        resultType: 'success',
                        sessionLog: "lookup_fact: served {$topic}",
                        toolTelemetry: [],
                    );
                },
                overridesBuiltInTool: false,
                skipPermission: false, // trueにするとパーミッションプロンプトなしで実行
                defer: 'auto', // ツールを常にプリロードするのではなく、遅延ロード（ツール検索による遅延ロード）するかどうかを制御します。`"auto"` の場合、ツールは遅延ロードされ、ツール検索によって表示されます。`"never"` の場合、ツールは常にプリロードされます。オプション。デフォルトは `"auto" です。
                isTerminal: false, // trueにすると成功した呼び出しで現在のエージェントターンを終了
                title: 'Fact lookup',
                idempotent: true,
            ),
        ],
    );

    Copilot::start(function (CopilotSession $session) {
        info('Starting Copilot with tools: '.$session->id());

        $prompt = 'You can call the lookup_fact tool. Use lookup_fact to tell me something about Laravel.';

        warning($prompt);

        $response = spin(
            callback: fn () => $session->sendAndWait($prompt),
            message: 'Copilot thinking...',
        );

        note($response->content());
    }, config: $config);
});
```

## skipPermission

`skipPermission: true` を指定すると、そのツールはパーミッションプロンプトなしで実行できます。

```php
Tool::define(
    name: 'read_only_lookup',
    description: 'Read-only data lookup.',
    parameters: $parameters,
    handler: fn ($params) => ['result' => 'data'],
    skipPermission: true,
),
```

## ツールの公開とビルトインツールの置換

`exposure` はエージェントへの公開方法を指定します。省略時の `"automatic"` は通常のツール選択、`"explicit"` は `tools` リストで名前を指定したカスタムエージェントにのみ公開します。実行権限の設定ではありません。

`onlyOverridesBuiltInTool: true` は、同名のビルトインツールが有効な場合にのみ置換し、一致しない場合は通常の外部ツールとして扱いません。`overridesBuiltInTool` より優先され、併用する必要はありません。後者は一致しない場合に通常の外部ツールとして扱います。

## ホスト紐付け対象の宣言 (experimental)

`targetBinding` は、ツールがセッションのホスト紐付け対象で動作することを宣言し、Assisted Permissions の judge に対象を伝えます。現在の `target` は `"pullRequest"` のみです。`arguments.repository` と `arguments.number` は、別の対象を明示するツール入力スキーマのプロパティ名です。

宣言したハンドラーは、引数が別の対象を明示しない限り紐付け対象だけに作用し、別の対象に属する識別子（レビュースレッド ID など）を拒否する必要があります。宣言自体は権限の付与でも、この制約の自動実施でもありません。

`$session->rpc()->permissions()->getCapabilities()->boundTargets` が `true` の場合のみ宣言を送信し、対象自体は [permissions.configure](rpc/session-tools.md) で設定してください。例えば、対応状況を確認済みのセッションでツールを置き換える場合:

```php
use Revolution\Copilot\Types\Tool;
use Revolution\Copilot\Types\ToolTargetArguments;
use Revolution\Copilot\Types\ToolTargetBinding;

if ($session->rpc()->permissions()->getCapabilities()->boundTargets === true) {
    $session->setTools([
        Tool::define(
            name: 'review_pull_request',
            description: 'Review a pull request.',
            parameters: $parameters, // repository と number を含む入力スキーマ
            handler: $reviewHandler, // 上記の対象制約を実施するハンドラー
            exposure: 'explicit',
            targetBinding: new ToolTargetBinding(
                target: 'pullRequest',
                arguments: new ToolTargetArguments(repository: 'repository', number: 'number'),
            ),
        ),
    ]);
}
```

`targetBinding` と `arguments` は配列でも指定できます。対応状況を確認できている場合は、同じツール定義をセッション作成・再開時の `tools` にも指定できます。

## isTerminal

`isTerminal: true` を指定すると、ツールが成功した時点で現在のエージェントターンを終了します。

## 名前空間によるツールのグループ化 (experimental)

`namespace` を指定すると、関連するツールをモデルのツール検索でグループ化できます。対応するモデルとプロバイダーで、遅延ロード対象のツールをまとめて提示します。それ以外の環境や常時ロードされるツールでは、従来どおり個別のツールとして扱われます。

```php
Tool::define(
    name: 'lookup_fruit',
    description: 'Looks up a fruit.',
    parameters: $parameters,
    handler: fn (array $params) => $facts[$params['name']] ?? 'Not found',
    namespace: ['name' => 'fruit', 'description' => 'Fruit lookups'],
);
```

`name` は1〜64文字のASCII英数字、アンダースコア、ハイフンで指定します。`description` は省略できます。名前空間はツール名を変更しないため、ハンドラーは引き続き `lookup_fruit` で呼び出されます。実験的な機能で、無効な名前空間は警告され、名前空間なしで扱われます。

## $invocation

ツールハンドラの第2引数 `$invocation` には以下のフィールドが渡されます。

```php
[
    'sessionId'  => '...',
    'toolCallId' => '...',
    'toolName'   => 'lookup_fact',
    'arguments'  => [...], // ツール引数（$params と同じ内容）
    // OpenTelemetryが有効な場合のみ含まれる
    'traceparent' => '...', // W3C Trace Context traceparent
    'tracestate'  => '...', // W3C Trace Context tracestate
]
```

## プロトコルの詳細

Protocol v3（現在のデフォルト）では、ツール呼び出しはJSON-RPCリクエストではなくセッションイベント（`external_tool.requested`）としてブロードキャストされます。SDKはこのイベントを内部的に処理して `session.tools.handlePendingToolCall` RPCで応答します。

**`SessionConfig` の使い方は変わりません。** `tools` に定義を渡すだけで、プロトコルの違いはSDKが吸収します。

## セッション中のツール置換 (experimental)

`setTools()` を使うと、この接続が提供する外部ツール一式をセッション中に置き換えられます。既存のローカルハンドラーは、CLIがRPCを受理した後にだけ更新されます。呼び出しに失敗した場合は以前のハンドラーが維持されます。

```php
$session->setTools([
    Tool::define(
        name: 'lookup_fact',
        description: 'Returns a fact.',
        parameters: $parameters,
        handler: fn (array $params) => $facts[$params['topic']] ?? 'Not found',
    ),
]);

// この接続のツールをすべて解除
$session->setTools([]);
```

これは外部ツールのみを置き換え、ビルトイン/MCP/プラグインツールや他の接続が提供するツールには影響しません。進行中のモデル要求は旧ツールを使っている場合があるため、実行中ターンが解除対象ツールを呼ぶ可能性がある場合はアイドル時に更新してください。

## MCP CallToolResult の変換

MCPサーバーのツール結果（`CallToolResult`）をCopilot SDKの`ToolResultObject`に変換するには`McpCallToolResult::convert()`を使います。
MCPツールの結果はtext・image・resourceなどの`content`ブロック配列ですが、Copilot SDKは`ToolResultObject`形式を期待するため変換が必要です。

```php
use Revolution\Copilot\Support\McpCallToolResult;

// MCP CallToolResult形式
$mcpResult = [
    'content' => [
        ['type' => 'text', 'text' => 'File contents here'],
        ['type' => 'image', 'data' => 'base64...', 'mimeType' => 'image/png'],
    ],
    'isError' => false,
];

// Copilot SDK ToolResultObject形式に変換
$toolResult = McpCallToolResult::convert($mcpResult);
// $toolResult->textResultForLlm => 'File contents here'
// $toolResult->resultType => 'success'
// $toolResult->binaryResultsForLlm => [['data' => 'base64...', 'mimeType' => 'image/png', 'type' => 'image']]
```
