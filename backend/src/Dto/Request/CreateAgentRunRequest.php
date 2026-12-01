<?php

declare(strict_types=1);

namespace App\Dto\Request;

use Symfony\Component\Validator\Constraints as Assert;

/** Body of POST /api/agent/runs, e.g. "Plan 4 dinners, vegetarian, max 30 minutes". */
final class CreateAgentRunRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 1000)]
    public string $prompt = '';
}
