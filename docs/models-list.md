# Models list

The available models may change depending on Copilot CLI updates and your organization's policies.

```plaintext
 ┌───────────────────┬─────────────────────────────┬────────────────────┬────────────────┬───────────────────────────┬─────────────────────────────┐
 │ ID                │ Display Name                │ Max Context Tokens │ Vision Support │ Supports Reasoning Effort │ Supports Structured Outputs │
 ├───────────────────┼─────────────────────────────┼────────────────────┼────────────────┼───────────────────────────┼─────────────────────────────┤
 │ auto              │ Auto                        │ 0                  │ No             │ No                        │ No                          │
 │ claude-sonnet-5.5 │ Claude Sonnet 5.5           │ 1000000            │ Yes            │ Yes                       │ Yes                         │
 │ claude-sonnet-5   │ Claude Sonnet 5             │ 1000000            │ Yes            │ Yes                       │ Yes                         │
 │ claude-fable-5.2  │ Claude Fable 5.2            │ 1000000            │ Yes            │ Yes                       │ Yes                         │
 │ claude-fable-5.1  │ Claude Fable 5.1            │ 1000000            │ Yes            │ Yes                       │ Yes                         │
 │ claude-opus-5.5   │ Claude Opus 5.5             │ 1000000            │ Yes            │ Yes                       │ Yes                         │
 │ claude-haiku-5.5  │ Claude Haiku 5.5            │ 1000000            │ Yes            │ Yes                       │ Yes                         │
 │ claude-haiku-4.5  │ Claude Haiku 4.5            │ 144000             │ Yes            │ No                        │ No                          │
 │ gpt-6.3-astra     │ GPT-6.3 Astra               │ 1050000            │ Yes            │ Yes                       │ Yes                         │
 │ gpt-6.2-sol       │ GPT-6.2 Sol                 │ 1050000            │ Yes            │ Yes                       │ Yes                         │
 │ gpt-6.2-astra     │ GPT-6.2 Astra               │ 1050000            │ Yes            │ Yes                       │ Yes                         │
 │ gpt-6.1-sol       │ GPT-6.1 Sol                 │ 1050000            │ Yes            │ Yes                       │ Yes                         │
 │ gpt-6.1-terra     │ GPT-6.1 Terra               │ 1000000            │ Yes            │ Yes                       │ Yes                         │
 │ gpt-6-sol         │ GPT-6 Sol                   │ 1000000            │ Yes            │ Yes                       │ Yes                         │
 │ gpt-6-luna        │ GPT-6 Luna                  │ 1000000            │ Yes            │ Yes                       │ Yes                         │
 │ gpt-6-astra       │ GPT-6 Astra                 │ 1050000            │ Yes            │ Yes                       │ Yes                         │
 │ gpt-5.6-sol       │ GPT-5.6 Sol                 │ 1050000            │ Yes            │ Yes                       │ Yes                         │
 │ gpt-5.6-luna      │ GPT-5.6 Luna                │ 1050000            │ Yes            │ Yes                       │ Yes                         │
 │ gpt-5.3-codex     │ GPT-5.3-Codex               │ 400000             │ Yes            │ Yes                       │ Yes                         │
 │ mai-code-2        │ MAI Code 2                  │ 1050000            │ Yes            │ Yes                       │ Yes                         │
 │ mai-code-2-flash  │ MAI Code 2 Flash            │ 1050000            │ Yes            │ Yes                       │ Yes                         │
 │ gemini-4-neon     │ Gemini 4 Neon               │ 1048576            │ Yes            │ Yes                       │ No                          │
 │ gemini-4-hydrogen │ Gemini 4 Hydrogen           │ 1048576            │ Yes            │ Yes                       │ No                          │
 │ gemini-4-carbon   │ Gemini 4 Carbon             │ 1000000            │ Yes            │ Yes                       │ No                          │
 │ grok-4.7          │ Grok 4.7                    │ 500000             │ Yes            │ Yes                       │ Yes                         │
 │ kimi-k3.1-pro     │ Kimi K3.1 Pro               │ 1048576            │ Yes            │ Yes                       │ Yes                         │
 │ claude-opus-5.6   │ Claude Opus 5.6             │ 1000000            │ Yes            │ Yes                       │ Yes                         │
 │ claude-sonnet-5.6 │ Claude Sonnet 5.6           │ 1000000            │ Yes            │ Yes                       │ Yes                         │
 │ gemini-helium     │ Gemini Helium               │ 1048576            │ Yes            │ Yes                       │ No                          │
 │ mai-code-2.1      │ MAI Code 2.1 (Early Access) │ 1050000            │ Yes            │ Yes                       │ Yes                         │
 └───────────────────┴─────────────────────────────┴────────────────────┴────────────────┴───────────────────────────┴─────────────────────────────┘

 Decision models:

 ┌────────────────────────┬────────────────────────┬─────────┬──────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────┬───────────────────┐
 │ ID                     │ Display Name           │ Default │ Limits                                                                                                                                                       │ Supports Refusals │
 ├────────────────────────┼────────────────────────┼─────────┼──────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────┼───────────────────┤
 │ gpt-6-luna-decisions   │ GPT-6 Luna Decisions   │ Yes     │ {"maxQuestions":32,"minOptions":2,"maxOptions":10,"minLevels":2,"maxLevels":10,"maxRequestBytes":262144,"maxJsonDepth":32}                                   │ Yes               │
 │ microsoft-decision-1-1 │ Microsoft-Decision-1.1 │ No      │ {"maxQuestions":32,"minOptions":2,"maxOptions":10,"minLevels":2,"maxLevels":10,"maxRequestBytes":262144,"maxJsonDepth":32,"contextPlusQuestionTokens":32768} │ No                │
 └────────────────────────┴────────────────────────┴─────────┴──────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────┴───────────────────┘
```
