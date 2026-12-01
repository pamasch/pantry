<?php

declare(strict_types=1);

namespace App\Agent\Llm;

final readonly class LlmTurn
{
    public const string STOP_TOOL_USE = 'tool_use';
    public const string STOP_END_TURN = 'end_turn';
    public const string STOP_REFUSAL = 'refusal';
    public const string STOP_MAX_TOKENS = 'max_tokens';

    /**
     * @param list<ToolCall> $toolCalls
     * @param mixed          $assistantContent the model's content blocks exactly as received
     *                                         (including thinking blocks), to be sent back
     *                                         unchanged as the assistant turn
     */
    public function __construct(
        public string $stopReason,
        public ?string $text,
        public array $toolCalls,
        public int $inputTokens,
        public int $outputTokens,
        public mixed $assistantContent,
    ) {
    }
}
