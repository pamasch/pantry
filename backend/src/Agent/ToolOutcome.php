<?php

declare(strict_types=1);

namespace App\Agent;

final readonly class ToolOutcome
{
    /** @param array<string, mixed> $result */
    private function __construct(
        public array $result,
        public bool $isError,
        public bool $endsRun,
    ) {
    }

    /** @param array<string, mixed> $result */
    public static function ok(array $result): self
    {
        return new self($result, false, false);
    }

    /** @param array<string, mixed> $result */
    public static function final(array $result): self
    {
        return new self($result, false, true);
    }

    /** Returned to the model so it can correct itself; never thrown. */
    public static function error(string $message): self
    {
        return new self(['error' => $message], true, false);
    }
}
