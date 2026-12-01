<?php

declare(strict_types=1);

namespace App\Tests\Agent;

use App\Agent\Llm\LlmClient;
use App\Agent\Llm\LlmTurn;
use App\Agent\Llm\LlmUnavailableException;
use App\Agent\Llm\ToolCall;

/**
 * A scripted model for tests: returns the queued turns in order and records
 * every request, so tests pin down the loop without calling the API.
 * Registered in place of AnthropicLlmClient in the test environment.
 */
final class FakeLlmClient implements LlmClient
{
    /** @var list<LlmTurn|LlmUnavailableException> */
    private array $script = [];

    /** @var list<array{system: string, tools: list<array<string, mixed>>, messages: list<array<string, mixed>>}> */
    public array $requests = [];

    public bool $configured = true;

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    /** @param array<string, mixed> $input */
    public function willCallTool(string $name, array $input = [], int $tokens = 100): self
    {
        $call = new ToolCall('toolu_'.(count($this->script) + 1), $name, $input);
        $this->script[] = new LlmTurn(LlmTurn::STOP_TOOL_USE, null, [$call], $tokens, $tokens, [['type' => 'tool_use', 'id' => $call->id, 'name' => $name, 'input' => $input]]);

        return $this;
    }

    public function willAnswer(string $text, string $stopReason = LlmTurn::STOP_END_TURN): self
    {
        $this->script[] = new LlmTurn($stopReason, $text, [], 50, 50, [['type' => 'text', 'text' => $text]]);

        return $this;
    }

    public function willFail(string $message): self
    {
        $this->script[] = new LlmUnavailableException($message);

        return $this;
    }

    public function complete(string $system, array $tools, array $messages): LlmTurn
    {
        $this->requests[] = ['system' => $system, 'tools' => $tools, 'messages' => $messages];
        $next = array_shift($this->script) ?? throw new \LogicException('FakeLlmClient: the script ran out of turns.');
        if ($next instanceof LlmUnavailableException) {
            throw $next;
        }

        return $next;
    }
}
