<?php

declare(strict_types=1);

namespace App\Agent\Llm;

use Anthropic\Beta\Messages\BetaTextBlock;
use Anthropic\Beta\Messages\BetaToolUseBlock;
use Anthropic\Client;
use Anthropic\Core\Exceptions\APIException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The Claude Messages API through the official PHP SDK. The only class
 * that knows about the SDK; everything else sees LlmClient.
 *
 * Uses the beta endpoint only for server-side fallbacks: if the model
 * declines a request for policy reasons, the API retries it on its
 * default fallback model instead of returning a refusal.
 */
final class AnthropicLlmClient implements LlmClient
{
    private ?Client $client = null;

    public function __construct(
        #[Autowire(env: 'ANTHROPIC_API_KEY')]
        private readonly string $apiKey,
        #[Autowire(env: 'AGENT_MODEL')]
        private readonly string $model,
    ) {
    }

    public function isConfigured(): bool
    {
        return '' !== trim($this->apiKey);
    }

    public function complete(string $system, array $tools, array $messages): LlmTurn
    {
        if (!$this->isConfigured()) {
            throw new LlmUnavailableException('ANTHROPIC_API_KEY is not set.');
        }
        $this->client ??= new Client(apiKey: $this->apiKey);

        try {
            // The SDK types every message and tool shape precisely; ours are
            // plain arrays built in the SDK's documented camelCase format.
            // This class is the one boundary where they meet.
            $message = $this->client->beta->messages->create(
                maxTokens: 16000,
                messages: $messages, // @phpstan-ignore argument.type
                model: $this->model,
                // Planning a few dinners is routine work; medium is the model's default.
                outputConfig: ['effort' => 'medium'],
                system: $system,
                tools: $tools, // @phpstan-ignore argument.type
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (APIException $e) {
            throw new LlmUnavailableException('The model API request failed: '.$e->getMessage(), previous: $e);
        }

        $text = null;
        $toolCalls = [];
        foreach ($message->content as $block) {
            if ($block instanceof BetaToolUseBlock) {
                /** @var array<string, mixed> $input */
                $input = $block->input;
                $toolCalls[] = new ToolCall($block->id, $block->name, $input);
            } elseif ($block instanceof BetaTextBlock) {
                $text = null === $text ? $block->text : $text."\n".$block->text;
            }
        }

        return new LlmTurn(
            stopReason: $message->stopReason ?? LlmTurn::STOP_END_TURN,
            text: $text,
            toolCalls: $toolCalls,
            inputTokens: $message->usage->inputTokens,
            outputTokens: $message->usage->outputTokens,
            assistantContent: $message->content,
        );
    }
}
