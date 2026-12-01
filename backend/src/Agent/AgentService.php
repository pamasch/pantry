<?php

declare(strict_types=1);

namespace App\Agent;

use App\Agent\Llm\LlmClient;
use App\Agent\Llm\LlmTurn;
use App\Agent\Llm\LlmUnavailableException;
use App\Entity\AgentRun;
use App\Entity\AgentStep;

/**
 * The agent loop: ask the model, run the tools it calls, feed the results
 * back, repeat - until it answers, proposes a plan, or hits a guardrail.
 * Every model call and tool call is recorded as an AgentStep.
 *
 * Guardrails live here, not in the prompt: tools outside AgentToolbox are
 * refused, and a run stops after MAX_MODEL_CALLS model calls or once it has
 * used TOKEN_BUDGET tokens. The caller persists and flushes the run.
 */
final class AgentService
{
    public const int MAX_MODEL_CALLS = 8;
    public const int TOKEN_BUDGET = 200_000;

    private const string SYSTEM_PROMPT = <<<'PROMPT'
        You help one person plan meals from their own pantry and recipe collection.

        Use the tools to see what is in the pantry and which recipes fit. Recipes the person
        can mostly cook already, and recipes that use ingredients expiring soon, are better
        choices: rank_recipes already scores both, so prefer its order unless the request
        says otherwise. Apply the person's constraints (diet, cooking time) through
        rank_recipes' filters rather than guessing from titles.

        Only plan with recipes that exist in their collection. When you have a plan, call
        propose_plan once; the person approves it and gets a shopping list for whatever is
        missing. If nothing fits, don't propose anything: say briefly why and what would help
        (for example, adding a recipe or loosening a constraint).
        PROMPT;

    public function __construct(
        private readonly LlmClient $llm,
        private readonly AgentToolbox $toolbox,
    ) {
    }

    public function isAvailable(): bool
    {
        return $this->llm->isConfigured();
    }

    public function run(string $prompt): AgentRun
    {
        $run = new AgentRun($prompt);
        $messages = [['role' => 'user', 'content' => $prompt]];
        $tools = $this->toolbox->definitions();

        for ($call = 1; $call <= self::MAX_MODEL_CALLS; ++$call) {
            $started = hrtime(true);
            try {
                $turn = $this->llm->complete(self::SYSTEM_PROMPT, $tools, $messages);
            } catch (LlmUnavailableException $e) {
                $run->fail($e->getMessage());

                return $run;
            }

            $run->recordStep(
                AgentStep::KIND_MODEL,
                null,
                [],
                ['stopReason' => $turn->stopReason, 'text' => $turn->text, 'toolCalls' => array_map(static fn ($c) => $c->name, $turn->toolCalls)],
                $turn->inputTokens,
                $turn->outputTokens,
                self::elapsedMs($started),
            );

            if (LlmTurn::STOP_REFUSAL === $turn->stopReason) {
                $run->fail('The model declined this request.');

                return $run;
            }
            if (LlmTurn::STOP_TOOL_USE !== $turn->stopReason || [] === $turn->toolCalls) {
                $run->complete($turn->text);

                return $run;
            }

            $messages[] = ['role' => 'assistant', 'content' => $turn->assistantContent];
            $results = [];
            $endsRun = false;
            foreach ($turn->toolCalls as $toolCall) {
                $started = hrtime(true);
                $outcome = $this->toolbox->execute($toolCall->name, $toolCall->input, $run);
                $run->recordStep(AgentStep::KIND_TOOL, $toolCall->name, $toolCall->input, $outcome->result, 0, 0, self::elapsedMs($started));

                // Every tool_use needs its tool_result, all in one user message.
                $results[] = [
                    'type' => 'tool_result',
                    'toolUseID' => $toolCall->id,
                    'content' => json_encode($outcome->result, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE),
                    'isError' => $outcome->isError,
                ];
                $endsRun = $endsRun || $outcome->endsRun;
            }

            if ($endsRun) {
                $run->complete($turn->text);

                return $run;
            }
            if ($run->totalTokens() >= self::TOKEN_BUDGET) {
                $run->fail(sprintf('Stopped after using %d tokens (budget: %d).', $run->totalTokens(), self::TOKEN_BUDGET));

                return $run;
            }

            $messages[] = ['role' => 'user', 'content' => $results];
        }

        $run->fail(sprintf('Stopped after %d model calls without a result.', self::MAX_MODEL_CALLS));

        return $run;
    }

    private static function elapsedMs(int|float $started): int
    {
        return (int) round((hrtime(true) - $started) / 1_000_000);
    }
}
