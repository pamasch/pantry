<?php

declare(strict_types=1);

namespace App\Dto\Request;

use App\Domain\Measurement\Unit;
use Symfony\Component\Validator\Constraints as Assert;

final class CreatePantryItemRequest
{
    #[Assert\NotNull]
    #[Assert\Positive]
    public int $ingredientId = 0;

    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^\d+(\.\d+)?$/', message: 'amount must be a positive decimal number')]
    public string $amount = '0';

    #[Assert\NotNull]
    public Unit $unit = Unit::PIECE;

    public ?\DateTimeImmutable $bestBeforeDate = null;

    public ?\DateTimeImmutable $purchasedAt = null;
}
