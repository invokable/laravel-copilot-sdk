# Build Your First Copilot-Powered Laravel App

In this tutorial, you'll use the Laravel Copilot SDK to build a command-line assistant. You'll start with the basics, add event handling, then add custom tools - giving Copilot the ability to call your code.

**What you'll build:**

```
You: What's a fun fact about Laravel?
Copilot: Let me look that up for you...
         Laravel is a web application framework with expressive, elegant syntax.
         It's one of the most popular PHP frameworks!
```

## Prerequisites

Before you begin, make sure you have:

- **GitHub Copilot CLI** installed and authenticated ([Installation guide](https://docs.github.com/en/copilot/how-tos/set-up/install-copilot-cli))
- **PHP** 8.4+
- **Laravel** 12.x+

Verify the CLI is working:

```bash
copilot --version
```

## Step 1: Install the SDK

Install the package via Composer:

```bash
composer require revolution/laravel-copilot-sdk
```

### Optional Configuration

```bash
# Publish config file (optional)
php artisan vendor:publish --tag=copilot-config
```

Add to your `.env` if needed:

```dotenv
COPILOT_CLI_PATH=copilot
```

For experimental installation reviews, pass an
`installation_confirmation_handler` when constructing the client. Return an
`InstallationDecision` explicitly; the PHP callback is synchronous and does
not receive the Node SDK's cancellation token. The client sends EOF before
forcing an SDK-owned stdio process to terminate.

## Step 2: Send Your First Message

The simplest way to use the SDK is with `Copilot::run()` - about 3 lines of code.

Create an Artisan command `app/Console/Commands/CopilotDemo.php`:

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Revolution\Copilot\Facades\Copilot;

class CopilotDemo extends Command
{
    protected $signature = 'copilot:demo';
    protected $description = 'Demo Copilot SDK';

    public function handle()
    {
        $response = Copilot::run(prompt: 'What is 2 + 2?');
        
        $this->info($response->content());
    }
}
```

Run it:

```bash
php artisan copilot:demo
```

**You should see:**

```
4
```

Congratulations! You just built your first Copilot-powered Laravel app.

## Step 3: Multiple Messages in a Session

For conversations with multiple prompts, use `Copilot::start()` to maintain context across messages:

```php
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Facades\Copilot;

public function handle()
{
    Copilot::start(function (CopilotSession $session) {
        $this->info('Session ID: ' . $session->id());

        $response = $session->sendAndWait(prompt: 'What is 2 + 2?');
        $this->info('Answer: ' . $response->content());

        // Follow-up question in the same session
        $response = $session->sendAndWait(prompt: 'Now multiply that by 3');
        $this->info('Answer: ' . $response->content());
    });
}
```

The session maintains conversation history, so Copilot understands "that" refers to the previous answer.

## Step 4: Handle Events

`sendAndWait()` returns only the final assistant message. To receive all events during the conversation, use the `on()` method to register an event handler:

```php
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Types\SessionEvent;

public function handle()
{
    Copilot::start(function (CopilotSession $session) {
        // Register event handler
        $session->on(function (SessionEvent $event): void {
            if ($event->isAssistantMessage()) {
                $this->info($event->content());
            } elseif ($event->failed()) {
                $this->error($event->errorMessage() ?? 'Unknown error');
            } else {
                $this->line('Event: ' . $event->type());
            }
        });

        // Events will be received by the handler above
        $response = $session->sendAndWait(prompt: 'Tell me a short joke');
        
        // The final response is also available from sendAndWait()
        // but the on() handler already displayed all messages
    });
}
```

This is useful for:
- Displaying intermediate messages
- Handling errors
- Debugging event flow

## Step 5: Add a Custom Tool

Now for the powerful part. Let's give Copilot the ability to call your code by defining a custom tool.

```php
use Illuminate\JsonSchema\JsonSchema;
use Revolution\Copilot\Enums\AskUserVariant;
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\Tool;
use Revolution\Copilot\Types\ToolResultObject;

public function handle()
{
    $facts = [
        'PHP' => 'A popular general-purpose scripting language that is especially suited to web development.',
        'Laravel' => 'A web application framework with expressive, elegant syntax.',
    ];

    // Define parameters using Laravel's JsonSchema
    $parameters = JsonSchema::object([
        'topic' => JsonSchema::string()
            ->description('Topic to look up (e.g., "PHP", "Laravel")')
            ->required(),
    ])->toArray();

    // Create session config with tools
    $config = new SessionConfig(
        askUserVariant: AskUserVariant::ELICITATION,
        tools: [
            Tool::define(
                name: 'lookup_fact',
                description: 'Returns a fun fact about a given topic.',
                parameters: $parameters,
                handler: function (array $params) use ($facts) {
                    $topic = $params['topic'] ?? '';
                    $fact = $facts[$topic] ?? "Sorry, I don't have a fact about {$topic}.";

                    return new ToolResultObject(
                        textResultForLlm: $fact,
                        resultType: 'success',
                        sessionLog: "lookup_fact: served {$topic}",
                        toolTelemetry: [],
                    );
                },
            ),
        ],
    );

    Copilot::start(function (CopilotSession $session) {
        $this->info('Session ID: ' . $session->id());

        $response = $session->sendAndWait(
            prompt: 'Use lookup_fact to tell me something about Laravel.'
        );

        $this->info($response->content());
    }, config: $config);
}
```

Run it and you'll see Copilot call your tool to get the fact, then respond with the results!

For sessions that use the built-in `ask_user` tool, pass
`askUserVariant: AskUserVariant::ELICITATION` to `SessionConfig` when your
client supports structured elicitation forms.

## Step 6: Build an Interactive Assistant

Let's put it all together into a useful interactive assistant using Laravel Prompts:

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\JsonSchema\JsonSchema;
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\SessionEvent;
use Revolution\Copilot\Types\Tool;
use Revolution\Copilot\Types\ToolResultObject;

use function Laravel\Prompts\info;
use function Laravel\Prompts\note;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\text;
use function Laravel\Prompts\error;

class CopilotAssistant extends Command
{
    protected $signature = 'copilot:assistant';
    protected $description = 'Interactive Copilot assistant';

    public function handle()
    {
        $facts = [
            'PHP' => 'A popular general-purpose scripting language for web development.',
            'Laravel' => 'A web application framework with expressive, elegant syntax.',
            'Composer' => 'Dependency manager for PHP.',
        ];

        $parameters = JsonSchema::object([
            'topic' => JsonSchema::string()
                ->description('Topic to look up')
                ->required(),
        ])->toArray();

        $config = new SessionConfig(
            tools: [
                Tool::define(
                    name: 'lookup_fact',
                    description: 'Returns a fun fact about a given topic.',
                    parameters: $parameters,
                    handler: function (array $params) use ($facts) {
                        $topic = $params['topic'] ?? '';
                        $fact = $facts[$topic] ?? "No fact available for {$topic}.";

                        return new ToolResultObject(
                            textResultForLlm: $fact,
                            resultType: 'success',
                            sessionLog: "lookup_fact: {$topic}",
                            toolTelemetry: [],
                        );
                    },
                ),
            ],
        );

        Copilot::start(function (CopilotSession $session) {
            info('🤖 Copilot Assistant (Ctrl+C to exit)');
            info("   Session: {$session->id()}");
            info("   Try: 'Use lookup_fact to tell me about Laravel'\n");

            // Handle intermediate events
            $session->on(function (SessionEvent $event): void {
                if ($event->isAssistantMessage()) {
                    note($event->content());
                } elseif ($event->failed()) {
                    error($event->errorMessage() ?? 'Unknown error');
                }
            });

            while (true) {
                $prompt = text(
                    label: 'You',
                    placeholder: 'Ask me anything...',
                    required: true,
                    hint: 'Ctrl+C to exit',
                );

                spin(
                    callback: fn () => $session->sendAndWait($prompt),
                    message: 'Thinking...',
                );

                echo "\n";
            }
        }, config: $config);
    }
}
```

Run it:

```bash
php artisan copilot:assistant
```

**Example session:**

```
🤖 Copilot Assistant (Ctrl+C to exit)
   Session: abc-123-def
   Try: 'Use lookup_fact to tell me about Laravel'

You: What can you tell me about Laravel?
Thinking...
Laravel is a web application framework with expressive, elegant syntax.
It's a great choice for building modern PHP applications!

You: How about PHP?
Thinking...
PHP is a popular general-purpose scripting language for web development.
It powers a significant portion of the web!
```

---

## How Tools Work

When you define a tool, you're telling Copilot:
1. **What the tool does** (description)
2. **What parameters it needs** (JSON schema)
3. **What code to run** (handler)

Copilot decides when to call your tool based on the user's question. When it does:
1. Copilot sends a tool call request with the parameters
2. The SDK runs your handler function
3. The result is sent back to Copilot
4. Copilot incorporates the result into its response

---

## What's Next?

Now that you've got the basics, here are more powerful features to explore:

### Request an image-generation watermark

Image generation must be opted into per session. The experimental `watermark` option requests a visible "Made with AI" label for generated or edited images:

```php
use Revolution\Copilot\Types\ImageGenerationConfig;
use Revolution\Copilot\Types\SessionConfig;

$config = new SessionConfig(
    imageGeneration: new ImageGenerationConfig(
        enabled: true,
        watermark: true,
    ),
);
```

`watermark` overrides the user's preference for this session. If omitted, the preference applies (defaulting to false). Re-supply the option after a cold resume. It does not enable image generation or enforce enterprise policy.

### Connect to MCP Servers

MCP (Model Context Protocol) servers provide pre-built tools. Connect to GitHub's MCP server to give Copilot access to repositories, issues, and pull requests:

```php
use Revolution\Copilot\Types\SessionConfig;

$config = new SessionConfig(
    mcpServers: [
        'github' => [
            'type' => 'http',
            'url' => 'https://api.githubcopilot.com/mcp/',
        ],
    ],
);
```

### Create Custom Agents

Define specialized AI personas for specific tasks:

```php
use Revolution\Copilot\Types\SessionConfig;

$config = new SessionConfig(
    customAgents: [
        [
            'name' => 'pr-reviewer',
            'displayName' => 'PR Reviewer',
            'description' => 'Reviews pull requests for best practices',
            'prompt' => 'You are an expert code reviewer. Focus on security, performance, and maintainability.',
        ],
    ],
);
```

> **Tip:** You can set `agent: 'pr-reviewer'` in `SessionConfig` to pre-select the agent from the start.

### Customize the System Message

Control the AI's behavior and personality by appending instructions:

```php
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\SystemMessageConfig;

$config = new SessionConfig(
    systemMessage: new SystemMessageConfig(
        content: 'You are a helpful assistant for our engineering team. Always be concise.',
    ),
);
```

For more fine-grained control, use `mode: 'customize'` to override individual sections of the system prompt while preserving the rest.

### Session-scoped skill and filesystem providers

For skills loaded from an application-owned source, configure callbacks on
`SessionConfig`. The callbacks belong to that session and are not serialized to
the Copilot runtime. Cloud sessions do not support custom skill providers.

```php
use Revolution\Copilot\Types\SessionConfig;
use Revolution\Copilot\Types\SkillProviderCallOptions;
use Revolution\Copilot\Support\PermissionHandler;

$config = new SessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    skillProvider: [
        'listSkills' => fn (SkillProviderCallOptions $options) => [
            ['name' => 'deployment', 'description' => 'Safe application deployments'],
        ],
        'readSkill' => fn (string $name, SkillProviderCallOptions $options) =>
            $name === 'deployment' ? '# Deployment checklist' : null,
    ],
);
```

`SkillProviderCallOptions::$signal` exposes the callback's cancellation token.
Providers can implement `Revolution\Copilot\Contracts\SkillProvider` instead of
using the callback array. Re-supply the callbacks in `ResumeSessionConfig` when
resuming; provider objects and closures are not persisted. Cancellation is
cooperative: callbacks should observe the signal and cancel pending work
themselves; the SDK cannot preempt synchronous blocking PHP code.

Session filesystem callbacks use the same session-scoped configuration. Text
callbacks are `readFile(path)` and `writeFile(path, content, mode)`. To support
binary files, provide both `readFileBytes(path)` and
`writeFileBytes(path, bytes, mode)`; those callbacks receive and return the
original bytes while the SDK handles base64 encoding on the JSON-RPC wire.
Alternatively, implement `SessionFsBinaryProvider`. Keep filesystem access
scoped to the paths your application intends to expose.

```php
use Illuminate\Support\Facades\Storage;
use Revolution\Copilot\Support\PermissionHandler;
use Revolution\Copilot\Types\SessionConfig;

$config = new SessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    sessionFsProvider: [
        'readFile' => fn (string $path) => Storage::disk('local')->get($path),
        'writeFile' => fn (string $path, string $content, ?int $mode = null) =>
            Storage::disk('local')->put($path, $content),
        'readFileBytes' => fn (string $path) => Storage::disk('local')->get($path),
        'writeFileBytes' => fn (string $path, string $bytes, ?int $mode = null) =>
            Storage::disk('local')->put($path, $bytes),
    ],
);
```

#### Delegating all session state with `sessionFs`

`sessionFsProvider` above only serves reads and writes. To move the whole
Copilot CLI session state (session-state files and the per-session SQLite
database) into your own storage, set the client option `sessionFs` (alias
`session_fs`, an array or `Revolution\Copilot\Types\SessionFsConfig`) and give
every session a `createSessionFsProvider` factory. `Client::start()` then sends
`sessionFs.setProvider` once with `initialCwd`, `sessionStatePath`,
`conventions` (`posix` or `windows`) and the optional `capabilities`
(`sqlite`, `binary`). Missing fields or an invalid `conventions` throw an
`InvalidArgumentException`, and a failing `setProvider` request fails startup.

```php
use Revolution\Copilot\Client;
use Revolution\Copilot\Contracts\CopilotSession;
use Revolution\Copilot\Support\PermissionHandler;
use Revolution\Copilot\Types\SessionConfig;

$client = new Client([
    'sessionFs' => [
        'initialCwd' => '/workspace',
        'sessionStatePath' => '/session-state',
        'conventions' => 'posix',
        'capabilities' => ['sqlite' => true],
    ],
]);
$client->start();

$session = $client->createSession(new SessionConfig(
    onPermissionRequest: PermissionHandler::approveAll(),
    createSessionFsProvider: fn (CopilotSession $session) => new S3SessionFsProvider($session->id()),
));
```

With `CopilotManager`/the facade, set `session_fs` in `config/copilot.php`.

The factory runs for both `createSession()` and `resumeSession()` before the
runtime request is sent, and is required whenever the client has `sessionFs`.
The provider it returns may be an array of callables or an object. Existing
two-method providers keep working: the extra operations are exposed through
separate optional interfaces, and calling an operation the provider does not
support returns an `UNKNOWN` error (SQLite calls fail as JSON-RPC errors).

| Interface | Adds |
|---|---|
| `SessionFsProvider` | `readFile`, `writeFile` |
| `SessionFsBinaryProvider` | `readFileBytes`, `writeFileBytes` (required by `capabilities.binary`) |
| `SessionFsFilesystemProvider` | `appendFile`, `exists`, `stat`, `mkdir`, `readdir`, `readdirWithTypes`, `rm`, `rename` |
| `SessionFsSqliteCapableProvider` | `sqlite()` returning a `SessionFsSqliteProvider` (`query`, `exists`); required by `capabilities.sqlite` |
| `SessionFsSqliteTransactionProvider` | `transaction()` on the SQLite provider |

Providers signal failures by throwing: an exception whose `code` is `ENOENT`
(or errno `2`) becomes `ENOENT`, anything else `UNKNOWN`. `exists()` returns
`false` on any exception, and `stat()` failures return zero values plus the
error. Throw `SessionFsSqliteTransactionFailure` from `transaction()` to report
an `errorClass` (`busyOrLocked`, `fatal`, `postCommitAmbiguous`); other
exceptions are reported as `fatal`. Array providers use the same method names as
keys, with SQLite under `sqlite => ['query' => ..., 'exists' => ..., 'transaction' => ...]`.

---

## Connecting to an External CLI Server

By default, the SDK automatically manages the Copilot CLI process lifecycle. You can also run the CLI separately in server mode and connect the SDK to it.

This is useful for:

- **Debugging**: Keep the CLI running between SDK restarts
- **Resource sharing**: Multiple SDK clients can connect to the same CLI server
- **Development**: Run the CLI with custom settings or in a different environment

### Running the CLI in Server Mode

```bash
copilot --headless --port 4321
```

### Connecting the SDK to the External Server

Set `COPILOT_URL` in your environment:

```dotenv
COPILOT_URL=tcp://127.0.0.1:4321
```

When `COPILOT_URL` is set, the SDK connects to the existing server instead of starting a new CLI process. (`tcp://` is explicit and recommended.)

---

## Telemetry & Observability

The SDK supports OpenTelemetry for distributed tracing. Add a `telemetry` configuration to enable trace export from the CLI process.

```php
// config/copilot.php
'telemetry' => [
    'otlpEndpoint' => 'http://localhost:4318',
],
```

Or configure it directly:

```php
use Revolution\Copilot\Facades\Copilot;
use Revolution\Copilot\Types\TelemetryConfig;

Copilot::useStdio([
    'telemetry' => new TelemetryConfig(
        otlpEndpoint: 'http://localhost:4318',
    ),
]);
```

---

## Learn More

Deep dives for the topics above and additional references:

- [Authentication](https://kawax.biz/en/packages/laravel-copilot-sdk/auth)
- [MCP](https://kawax.biz/en/packages/laravel-copilot-sdk/mcp)
- [Custom Providers](https://kawax.biz/en/packages/laravel-copilot-sdk/custom-providers)
- [Telemetry](https://kawax.biz/en/packages/laravel-copilot-sdk/telemetry)
- [SessionConfig](https://kawax.biz/en/packages/laravel-copilot-sdk/session-config)
- [SessionEvent](https://kawax.biz/en/packages/laravel-copilot-sdk/session-event)
- [Laravel Copilot SDK Documentation](https://kawax.biz/en/packages/laravel-copilot-sdk)
- [Official SDK Documentation](https://github.com/microsoft/copilot-sdk)

---

**You did it!** You've learned the core concepts of the Laravel Copilot SDK:
- ✅ Running single prompts with `Copilot::run()`
- ✅ Managing sessions with `Copilot::start()`
- ✅ Handling events with `on()`
- ✅ Defining custom tools that Copilot can call

Now go build something amazing! 🚀
