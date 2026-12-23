# SessionRpc 概要

対象: SessionRpc（Session に紐づくセッション単位の操作）

RPC 全体の概要とページ一覧は [RPC](../rpc.md) を参照してください。

SessionRpc のメソッドをカテゴリー別にまとめた概要です。使用例は rpc.md の索引から機能別ページを参照してください。

## モデル・モード・名前・プラン

`model()`で現在のモデル確認や切り替え、reasoning effort・Auto tier・許可モデルの設定、キャッシュ済みモデル選択ポリシーの取得を行えます。`model()->setServiceTier()`はモデルを変えずにサービスティアを設定します（experimental）。`mode()`はモード、`name()`はセッション名、`plan()`はプラン本文とSQLite todoの読み書きを扱います。

`escalate()`は現在または直近のAuto/Fusionターンをより強いモデル／プランへ引き継ぎます（experimental）。

## ワークスペース・インストラクション・LSP

`workspaces()`はファイルの一覧・読み取り・書き込み・移動・削除やディレクトリ操作を提供します。`index()->request()`はセッションのリポジトリのインデックスを明示的に依頼します（experimental）。`instructions()`でインストラクションの取得・再読み込み・探索、`lsp()`で言語サーバー設定の初期化・一覧取得・起動・停止・診断・有効状態の切り替えを行えます。

使用例は [ワークスペース・Agent・Fleet・Skills](session-workspace.md) を参照してください。

## Autopilot objective

`autopilotObjective()->getState()`はセッションの現在のAutopilot objective状態を型付きで返します。objectiveが存在しない場合、`state`は`null`です。Workspaceに保存されたobjectiveの有無を確認する`workspaces()->autopilotObjectiveExists()`とは異なるAPIです。

使用例は [ワークスペース・Agent・Fleet・Skills](session-workspace.md) を参照してください。

## エージェント・Fleet・バックグラウンドタスク

`agent()`でエージェントの一覧・選択・再読み込み、`fleet()`でFleetを開始します。`skills()->getDefinitions()`はローカルスキルの定義と診断を取得し、`skills()->getDiagnostics()`は直近の読み込み診断を再読み込みなしで取得します（experimental）。`tasks()`ではバックグラウンドエージェントやクライアント所有タスクの登録、進捗取得・更新、移行、メッセージ送信、キャンセル、削除を扱います。

## MCP・Plugins・Extensions・Workflow

`mcp()`はサーバーの一覧・起動・停止・再読み込み、ツール・プロンプト・リソース、OAuth、sampling、動的ヘッダーの更新を扱います。`mcp()->getThirdPartyPolicy()`はサードパーティ製MCPサーバーの許可ポリシーを読み取り、`mcp()->callTool()`はサーバーの許可ポリシーを通してツールを直接呼び出します（experimental）。`plugins()->checkUpdate()`では、インストール済みプラグインの更新有無をキャッシュ済みカタログと比較できます。`plugins()->marketplaces()->checkUpdate()`はマーケットプレイスの更新有無を確認し、`search()`は設定済みマーケットプレイスを横断してプラグインを検索します。`extensions()->setDisabled()`はセッション単位の無効化リストを置き換えます（experimental）。`plugins()`と`extensions()`はセッション内の状態を管理し、`customizations()`はカスタマイズの再読み込みを行います。`workflow()`でワークフローを実行・照会し、`diagnostics()`と`connectors()`で診断情報やコネクターを取得できます。

## Tools・Permissions・Commands・UI

`tools()`と`permissions()`はイベントで届いた保留中リクエストへの応答や設定を扱います。権限の読み取りには`getAllowAll()`、`getRequired()`、`managedReviewRequired()`、`additionalDirectories()->list()`を利用できます。`permissions()->clearResumeEscalation()`は再開時に履歴から復元された権限昇格をメモリ内で解除し、成否を型付きで返します。`commands()`はコマンド一覧・実行・イベント応答、`ui()`はユーザー入力・elicitation・プラン承認などの要求への応答を提供します。Fusionフィードバックは`fusionFeedback: true`で opt-in し、`handlePendingFusionFeedback()`で評価を返した後、negative 評価に`submitFusionFeedbackDetail()`で詳細文を1回追加できます。`ui()->snapshot()`は保留中の要求、サービスやバックグラウンドエージェント、プラグイン有効化状態をまとめて取得します。`completions()`は入力候補を取得します。

`tools()->reportProgress()`は保留中の外部ツール呼び出しの進捗を報告します（experimental）。

`tools()->getBuiltinDescriptors()`はシェル設定などを指定して組み込みツールの定義を取得します。`taskCompleteEventData()`は`task_complete`の引数と実行結果からイベント用の完了データを取得します（いずれもexperimental）。

`permissions()->notifyPendingPromptShown()`は保留中の権限プロンプトの表示をランタイムへ通知します（experimental）。

`permissions()->configure()`では読み取り専用シェルの自動承認と、対応セッションへの委譲ユーザーメッセージを別々に設定できます（experimental）。

`permissions()->checkSamplingApproval()`は指定したMCPサーバーの常駐sampling承認を現在の権限ポリシーに照らして確認します（experimental）。

`permissions()->folderTrust()->addSessionTrusted()`は保存済みの信頼フォルダ一覧を変更せず、現在の作業ディレクトリをセッション内で信頼します（experimental）。

使用例は [Tools・Permissions・Commands・UI](session-tools.md) を参照してください。

## Account・認証・Providers

`account()`はセッションで選択中のアカウントを`getActive()`で取得し、`setActive()`で選択、`logout()`でログアウトします。`lastErrors()`は直近の認証試行で発生した検証エラーを取得します。アカウント一覧、認証プロバイダー一覧、対話型ログインはServerRpcの`account()->list()`、`account()->authProvider()->list()`、`account()->authenticate()`から利用します。これらのRPCはexperimentalです。

`gitHubAuth()`はセッションの認証状態と`setCredentials()`による資格情報の設定を、`provider()`と`providers()`はモデル接続先やプロバイダーアダプター、`connectors()`はセッションのコネクター接続を扱います。使用例は [ログ・シェル・使用量・テレメトリ・認証](session-activity.md) を参照してください。

`providers()->models()->listDiscovered()`は、カタログ探索で登録されたモデルの selection ID を取得します（experimental）。使用例は [プロバイダー（BYOK）](session-provider.md) を参照してください。

## 履歴・キュー・ログ・使用量

`history()`は会話の圧縮（圧縮設定を含む）・中断・引き継ぎ要約・切り詰め、`queue()`は保留項目の挿入・移動・編集・削除・即時送信を提供します。`log()`、`eventLog()`、`usage()`、`limitPrediction()`でログやイベント、使用量と上限予測を扱います。`account()->getQuota()`はセッションの現在のアカウントのクォータを読み、クォータ警告は`session.warning`イベントで取得できます。これらのクォータRPCはexperimentalで変更または削除される可能性があります。`schedule()`ではスケジュール済みプロンプトを確認・停止できます。

`eventLog()->evict()`は履歴やモデルコンテキストを変更せず、永続化済みイベントのインメモリコピーの解放を試みます（experimental）。使用例は [ログ・シェル・使用量・テレメトリ・認証](session-activity.md#eventlogexperimental) を参照してください。

`history()->importConversation()`は外部の会話イベントを順番に履歴へ取り込みます（experimental）。使用例は [管理設定・debug・履歴](session-settings.md#history-会話履歴の取り込み-experimental) を参照してください。

## セッションメモリ

`memory()->importRecord()`は、ユーザーが明示的に指定した1件のメモリをセッションのクラウドメモリサービスに取り込みます（experimental）。使用例とポリシーについては [セッションメモリ](session-memory.md) を参照してください。

## Next Action Prediction

`nextActionPrediction()`は、`suggest()`で提案を要求し、提案に対する操作を`reportInteraction()`、入力欄の状態を`updateInput()`、外部セッションの一覧を`reportSessions()`で報告します（experimental）。使用例は [Next Action Prediction](session-next-action-prediction.md) を参照してください。

## ライフサイクル・リモート・ホスト連携

`sendMessages()`は複数メッセージを1ターンで実行し、対応するホストからの`system` / `developer`指示やターン限りの指示も扱います（experimental）。使用条件と使用例は [キュー・スケジュール・タスク](session-queue-tasks.md#複数メッセージの送信experimental) を参照してください。`suspend()`・`shutdown()`でセッションを停止します。`interruptMainTurn()`はメインターン、`cancelAllBackgroundAgents()`はバックグラウンドエージェントを個別に制御します。`remote()`と`visibility()`はリモート公開・共有状態、`sandbox()`はセッションのサンドボックス、`managedSettings()`はセッションスコープの管理設定、`contentExclusion()`はパス判定、`metadata()`はクライアント所有メタデータ、`canvas()`はCanvas連携を扱います。

`remote()->getFrontendUrl()`は Mission Control のタスク URL を取得します。アタッチがない場合は結果の `frontendUrl` が `null` になります。使用例は [リモート・サンドボックス](session-remote.md) を参照してください。

`sandbox()->getState()`は実効設定と一時的な選択を取得し、`resetSessionChoices()`は一時的な選択をクリアして保存済み設定を管理ポリシーの下で採用します。`grantPathWithoutRerunForRequest()`はブロックされた shell command を再実行せずにパス許可を適用し、完了済み手順の副作用が繰り返されるのを防ぎます。使用例は [リモート・サンドボックス](session-remote.md) を参照してください。

`managedSettings()->refresh()`は管理設定を再取得し、追跡中のポリシー適用を待ちます。使用例は [管理設定・debug・履歴](session-settings.md) を参照してください。
