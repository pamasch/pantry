<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Measurement\Quantity;
use App\Domain\Measurement\Unit;
use App\Domain\Recipe\RecipeIngredientCoverage;
use App\Entity\Ingredient;
use App\Entity\Recipe;

interface PantryCoverageCalculatorInterface
{
    /**
     * @return RecipeIngredientCoverage[]
     */
    public function coveragesFor(Recipe $recipe): array;

    public function totalAvailable(Ingredient $ingredient, Unit $unit): Quantity;
}
