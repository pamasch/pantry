<?php

declare(strict_types=1);

namespace App\Domain\Recipe;

use App\Domain\Measurement\Quantity;
use App\Entity\Ingredient;

/**
 * How much of one required ingredient a recipe already has covered by the
 * pantry, in the units the recipe asks for.
 */
final readonly class RecipeIngredientCoverage
{
    public function __construct(
        public Ingredient $ingredient,
        public Quantity $required,
        public Quantity $available,
        public float $coverageRatio,
    ) {
    }

    public function isSatisfied(): bool
    {
        return $this->coverageRatio >= 1.0;
    }

    public function missing(): Quantity
    {
        return $this->required->subtract($this->available);
    }
}
