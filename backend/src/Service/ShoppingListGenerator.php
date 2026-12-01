<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Recipe;
use App\Entity\ShoppingList;

/**
 * Builds a ShoppingList of exactly what's missing to cook a recipe (or set
 * of recipes), reusing PantryCoverageCalculator so "missing" means the same
 * thing here as it does in the recipe ranking's coverage display.
 */
final class ShoppingListGenerator
{
    public function __construct(
        private readonly PantryCoverageCalculatorInterface $coverageCalculator,
    ) {
    }

    /**
     * @param Recipe[] $recipes
     */
    public function generateForRecipes(array $recipes, string $name): ShoppingList
    {
        $shoppingList = new ShoppingList($name);

        // Merge missing amounts across recipes, per ingredient, so cooking
        // two recipes that both need onions produces one shopping-list line.
        $missingByIngredientId = [];
        foreach ($recipes as $recipe) {
            foreach ($this->coverageCalculator->coveragesFor($recipe) as $coverage) {
                if ($coverage->isSatisfied()) {
                    continue;
                }

                $ingredientId = $coverage->ingredient->getId();
                $missing = $coverage->missing();

                $missingByIngredientId[$ingredientId] = isset($missingByIngredientId[$ingredientId])
                    ? $missingByIngredientId[$ingredientId]->add($missing)
                    : $missing;
            }
        }

        foreach ($recipes as $recipe) {
            foreach ($recipe->getRecipeIngredients() as $recipeIngredient) {
                $ingredientId = $recipeIngredient->getIngredient()->getId();
                if (!isset($missingByIngredientId[$ingredientId])) {
                    continue;
                }

                $shoppingList->addItem($recipeIngredient->getIngredient(), $missingByIngredientId[$ingredientId]);
                unset($missingByIngredientId[$ingredientId]); // one line per ingredient, even across recipes
            }
        }

        return $shoppingList;
    }

    public function generateForRecipe(Recipe $recipe, ?string $name = null): ShoppingList
    {
        return $this->generateForRecipes([$recipe], $name ?? sprintf('Missing for %s', $recipe->getTitle()));
    }
}
