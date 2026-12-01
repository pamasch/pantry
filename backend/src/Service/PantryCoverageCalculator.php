<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Measurement\Quantity;
use App\Domain\Recipe\RecipeIngredientCoverage;
use App\Entity\Ingredient;
use App\Entity\PantryItem;
use App\Entity\Recipe;
use App\Repository\PantryItemRepository;

/**
 * Shared unit-aware coverage math, used by both RecipeRankingService (to
 * score and display coverage) and ShoppingListGenerator (to know exactly
 * what's missing). Kept as its own service so neither has to duplicate the
 * "sum every pantry lot of an ingredient, converting units as needed" logic.
 */
final class PantryCoverageCalculator implements PantryCoverageCalculatorInterface
{
    public function __construct(
        private readonly PantryItemRepository $pantryItemRepository,
    ) {
    }

    /**
     * @return RecipeIngredientCoverage[]
     */
    public function coveragesFor(Recipe $recipe): array
    {
        $coverages = [];
        foreach ($recipe->getRecipeIngredients() as $recipeIngredient) {
            $ingredient = $recipeIngredient->getIngredient();
            $required = $recipeIngredient->getQuantity();
            $available = $this->totalAvailable($ingredient, $required->unit());

            $coverages[] = new RecipeIngredientCoverage(
                ingredient: $ingredient,
                required: $required,
                available: $available,
                coverageRatio: $required->coverageRatio($available),
            );
        }

        return $coverages;
    }

    /**
     * Sum every pantry lot of $ingredient, converted into $unit (e.g. three
     * lots of 200 g, 1 kg and 0.5 kg all become grams before being added).
     */
    public function totalAvailable(Ingredient $ingredient, \App\Domain\Measurement\Unit $unit): Quantity
    {
        $total = Quantity::zero($unit);
        if (null === $ingredient->getId()) {
            return $total;
        }

        /** @var PantryItem[] $pantryItems */
        $pantryItems = $this->pantryItemRepository->findByIngredientOrderedByExpiry($ingredient);
        foreach ($pantryItems as $pantryItem) {
            $total = $total->add($pantryItem->getQuantity());
        }

        return $total;
    }
}
