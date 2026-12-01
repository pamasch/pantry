<?php

declare(strict_types=1);

namespace App\Agent\Llm;

final readonly class ToolCall
{
    /** @param array<string, mixed> $input */
    public function __construct(
        public string $id,
        public string $name,
        public array $input,
    ) {
    }
}
