<?php

declare(strict_types=1);

namespace App\Agent\Llm;

/**
 * The agent loop's only view of the model. AnthropicLlmClient is the one
 * implementation that touches the SDK; tests script a fake, so the loop is
 * tested without network access or an API key.
 */
interface LlmClient
{
    /** False when no API key is configured: the agent is switched off. */
    public function isConfigured(): bool;

    /**
     * One model turn.
     *
     * @param list<array<string, mixed>> $tools    tool definitions (name, description, inputSchema)
     * @param list<array<string, mixed>> $messages conversation so far; assistant turns carry
     *                                             LlmTurn::$assistantContent back unchanged
     *
     * @throws LlmUnavailableException on network or API errors
     */
    public function complete(string $system, array $tools, array $messages): LlmTurn;
}
