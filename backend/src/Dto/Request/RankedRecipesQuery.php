<?php

declare(strict_types=1);

namespace App\Dto\Request;

use App\Domain\Recipe\Diet;
use App\Domain\Recipe\RecipeFilter;
use Symfony\Component\Validator\Constraints as Assert;

/** Query string for GET /api/recipes/ranked, e.g. ?diet=vegetarian&maxMinutes=30 */
final class RankedRecipesQuery
{
    #[Assert\Choice(callback: [Diet::class, 'values'])]
    public ?string $diet = null;

    #[Assert\Positive]
    public ?int $maxMinutes = null;

    public function toFilter(): RecipeFilter
    {
        return new RecipeFilter(
            diet: null !== $this->diet ? Diet::from($this->diet) : null,
            maxMinutes: $this->maxMinutes,
        );
    }
}
