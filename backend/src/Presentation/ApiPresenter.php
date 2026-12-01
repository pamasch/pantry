<?php

declare(strict_types=1);

namespace App\Presentation;

use App\Domain\Measurement\Quantity;
use App\Domain\Recipe\RecipeRanking;
use App\Entity\AgentRun;
use App\Entity\AgentStep;
use App\Entity\Ingredient;
use App\Entity\PantryItem;
use App\Entity\Recipe;
use App\Entity\ShoppingList;

/**
 * Hand-rolled entity -> array mapping for API responses, instead of
 * serializing entities directly. This keeps the wire format explicit and
 * stable, and avoids the circular-reference / serialization-group ceremony
 * that comes with normalizing Doctrine entity graphs straight off the ORM.
 */
final class ApiPresenter
{
    /** @return array<string, mixed> */
    public static function ingredient(Ingredient $ingredient): array
    {
        return [
            'id' => $ingredient->getId(),
            'name' => $ingredient->getName(),
            'category' => $ingredient->getCategory(),
        ];
    }

    /** @return array<string, mixed> */
    public static function quantity(Quantity $quantity): array
    {
        return [
            'amount' => $quantity->amount(),
            'unit' => $quantity->unit()->value,
        ];
    }

    /** @return array<string, mixed> */
    public static function pantryItem(PantryItem $item, ?\DateTimeImmutable $asOf = null): array
    {
        return [
            'id' => $item->getId(),
            'ingredient' => self::ingredient($item->getIngredient()),
            'quantity' => self::quantity($item->getQuantity()),
            'bestBeforeDate' => $item->getBestBeforeDate()?->format('Y-m-d'),
            'purchasedAt' => $item->getPurchasedAt()->format('Y-m-d'),
            'expiryState' => $item->expiryState($asOf)->value,
        ];
    }

    /** @return array<string, mixed> */
    public static function recipe(Recipe $recipe): array
    {
        return [
            'id' => $recipe->getId(),
            'title' => $recipe->getTitle(),
            'servings' => $recipe->getServings(),
            'cookingMinutes' => $recipe->getCookingMinutes(),
            'diet' => $recipe->getDiet()->value,
            'instructions' => $recipe->getInstructions(),
            'ingredients' => array_map(
                static fn ($ri) => [
                    'ingredient' => self::ingredient($ri->getIngredient()),
                    'quantity' => self::quantity($ri->getQuantity()),
                ],
                $recipe->getRecipeIngredients()->toArray(),
            ),
        ];
    }

    /** @return array<string, mixed> */
    public static function recipeRanking(RecipeRanking $ranking): array
    {
        return [
            'recipe' => self::recipe($ranking->recipe),
            'score' => round($ranking->score, 4),
            'overallCoverage' => round($ranking->overallCoverage, 4),
            'isFullyAvailable' => $ranking->isFullyAvailable(),
            'soonestExpiry' => $ranking->soonestExpiry?->format('Y-m-d'),
            'ingredients' => array_map(
                static fn ($coverage) => [
                    'ingredient' => self::ingredient($coverage->ingredient),
                    'required' => self::quantity($coverage->required),
                    'available' => self::quantity($coverage->available),
                    'coverageRatio' => round($coverage->coverageRatio, 4),
                    'isSatisfied' => $coverage->isSatisfied(),
                ],
                $ranking->ingredientCoverages,
            ),
        ];
    }

    /** @return array<string, mixed> */
    public static function shoppingList(ShoppingList $shoppingList): array
    {
        return [
            'id' => $shoppingList->getId(),
            'name' => $shoppingList->getName(),
            'createdAt' => $shoppingList->getCreatedAt()->format('Y-m-d\TH:i:sP'),
            'items' => array_map(
                static fn ($item) => [
                    'id' => $item->getId(),
                    'ingredient' => self::ingredient($item->getIngredient()),
                    'quantity' => self::quantity($item->getQuantity()),
                    'checked' => $item->isChecked(),
                ],
                $shoppingList->getItems()->toArray(),
            ),
        ];
    }

    /** @return array<string, mixed> */
    public static function agentRun(AgentRun $run): array
    {
        return [
            'id' => $run->getId(),
            'prompt' => $run->getPrompt(),
            'status' => $run->getStatus()->value,
            'summary' => $run->getSummary(),
            'proposal' => $run->getProposal(),
            'shoppingList' => null !== $run->getShoppingList() ? self::shoppingList($run->getShoppingList()) : null,
            'usage' => ['inputTokens' => $run->getInputTokens(), 'outputTokens' => $run->getOutputTokens()],
            'createdAt' => $run->getCreatedAt()->format('Y-m-d\TH:i:sP'),
            'steps' => array_map(
                static fn (AgentStep $step): array => [
                    'position' => $step->getPosition(),
                    'kind' => $step->getKind(),
                    'tool' => $step->getTool(),
                    'input' => $step->getInput(),
                    'output' => $step->getOutput(),
                    'inputTokens' => $step->getInputTokens(),
                    'outputTokens' => $step->getOutputTokens(),
                    'latencyMs' => $step->getLatencyMs(),
                ],
                $run->getSteps()->toArray(),
            ),
        ];
    }
}
