# 7. Pantry Agent: an LLM plans, the deterministic core decides

## Status

Accepted

## Context

A request like "plan 4 dinners, use what expires first, vegetarian, max
30 minutes" spans several steps: read the pantry, rank recipes with
filters, look at candidates, and put together a plan and shopping list.
Each step already exists as tested domain code (the ranking query, the
coverage calculator, the shopping-list generator). What's missing is
something that chooses which steps to take for a free-text request.

## Decision

- **Our own agent loop in Symfony** (`AgentService`) on the Claude
  Messages API through the official PHP SDK (`anthropic-ai/sdk`), with
  model `claude-opus-5-5`. Not an MCP server driven by an external
  client, and not a hosted agent: the loop, its guardrails and its audit
  log are the engineering this project is meant to show.
- **Tools wrap existing services, nothing more.** `list_pantry_items`,
  `rank_recipes` (with the diet and time filters) and `get_recipe` read
  data. Ranking, unit math and expiry logic stay in tested PHP; the model
  only decides what to call and how to combine the results.
- **Writes are proposals.** The only tool with a side effect,
  `propose_plan`, stores a proposal on the run and stops the loop. A
  person approves or rejects it in the UI; only approval generates the
  shopping list, through the same `ShoppingListGenerator` the app already
  uses.
- **Guardrails in code, not in the prompt:** a tool allowlist (unknown
  tool names are returned to the model as errors, never executed), a
  step limit, and a token budget per run.
- **Audit log:** `AgentRun` 1:n `AgentStep`, one step per model call or
  tool call, with input, output, token counts and latency.
- **Testable without the API:** the loop talks to an `LlmClient`
  interface. `AnthropicLlmClient` is the only class that touches the SDK;
  tests use a scripted `FakeLlmClient`, so PHPUnit never calls the API
  or needs a key.
- **Off by default.** Without `ANTHROPIC_API_KEY` the app runs exactly as
  before and the agent endpoints answer `503` with an explanation.

## Consequences

- One new runtime dependency (`anthropic-ai/sdk`) and a paid API key for
  anyone who wants to use the agent.
- PHP's built-in server handles one request at a time (ADR 0004), so a
  run executes synchronously within its request and the UI waits for it.
  Live streaming of steps would need php-fpm or FrankenPHP first.
- Model output is not deterministic. Tests pin down the loop, the
  guardrails and the approval flow with fixed scripts; they don't (and
  can't) assert what the real model will plan.
