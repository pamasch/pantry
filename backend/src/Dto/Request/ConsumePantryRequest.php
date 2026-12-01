<?php

declare(strict_types=1);

namespace App\Dto\Request;

use Symfony\Component\Validator\Constraints as Assert;

/** Body of POST /api/pantry-items/consume: what was used, e.g. after cooking. */
final class ConsumePantryRequest
{
    /**
     * Same line shape as a recipe ingredient: ingredientId + amount + unit.
     *
     * @var RecipeIngredientRequest[]
     */
    #[Assert\Valid]
    #[Assert\Count(min: 1, minMessage: 'Name at least one item to use up.')]
    public array $items = [];
}
