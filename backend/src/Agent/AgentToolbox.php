<?php

declare(strict_types=1);

namespace App\Agent;

use App\Domain\Recipe\Diet;
use App\Domain\Recipe\RecipeFilter;
use App\Domain\Recipe\RecipeIngredientCoverage;
use App\Entity\AgentRun;
use App\Entity\PantryItem;
use App\Entity\Recipe;
use App\Repository\PantryItemRepository;
use App\Repository\RecipeRepository;
use App\Service\RecipeRankingService;

/**
 * The tools the agent may call: the allowlist. Every tool wraps an existing,
 * tested service; the model only decides which to call. Read tools have no
 * side effects. propose_plan only stores a proposal on the run - nothing is
 * written to the pantry or a shopping list until a person approves it.
 *
 * Tool input comes from the model and is validated here like any other
 * untrusted input; problems go back to the model as tool errors.
 */
final class AgentToolbox
{
    public const int MAX_PLAN_RECIPES = 7;

    public function __construct(
        private readonly PantryItemRepository $pantryItemRepository,
        private readonly RecipeRepository $recipeRepository,
        private readonly RecipeRankingService $rankingService,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function definitions(): array
    {
        return [
            [
                'name' => 'list_pantry_items',
                'description' => 'List everything in the pantry with quantity, best-before date and expiry state (fresh, expiring_soon, expired, unknown), soonest-expiring first.',
                'inputSchema' => ['type' => 'object', 'properties' => new \stdClass()],
            ],
            [
                'name' => 'rank_recipes',
                'description' => 'Recipes ranked by how much of each the pantry already covers, boosted when they use ingredients that expire soon. Optional hard filters: diet (vegan also counts as vegetarian) and maximum cooking time; recipes with no known time are excluded when maxMinutes is set. Returns each recipe\'s coverage and what is missing.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'diet' => ['type' => 'string', 'enum' => Diet::values()],
                        'maxMinutes' => ['type' => 'integer', 'minimum' => 1],
                        'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 20, 'description' => 'Default 10.'],
                    ],
                ],
            ],
            [
                'name' => 'get_recipe',
                'description' => 'Full details of one recipe: ingredients with quantities, instructions, servings, time and diet.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => ['recipeId' => ['type' => 'integer']],
                    'required' => ['recipeId'],
                ],
            ],
            [
                'name' => 'propose_plan',
                'description' => 'Propose the final meal plan to the user. This ends your work: the user then approves or rejects it, and approval generates a shopping list for whatever is missing. Call it once, with recipes from rank_recipes.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'recipeIds' => ['type' => 'array', 'items' => ['type' => 'integer'], 'minItems' => 1, 'maxItems' => self::MAX_PLAN_RECIPES],
                        'note' => ['type' => 'string', 'description' => 'One or two sentences for the user: why these recipes, in which order to cook them.'],
                    ],
                    'required' => ['recipeIds', 'note'],
                ],
            ],
        ];
    }

    /** @param array<string, mixed> $input */
    public function execute(string $name, array $input, AgentRun $run): ToolOutcome
    {
        return match ($name) {
            'list_pantry_items' => $this->listPantryItems(),
            'rank_recipes' => $this->rankRecipes($input),
            'get_recipe' => $this->getRecipe($input),
            'propose_plan' => $this->proposePlan($input, $run),
            default => ToolOutcome::error(sprintf('Unknown tool "%s". Available: list_pantry_items, rank_recipes, get_recipe, propose_plan.', $name)),
        };
    }

    private function listPantryItems(): ToolOutcome
    {
        $asOf = new \DateTimeImmutable();
        $items = array_map(
            static fn (PantryItem $item): array => [
                'ingredient' => $item->getIngredient()->getName(),
                'quantity' => (string) $item->getQuantity(),
                'bestBefore' => $item->getBestBeforeDate()?->format('Y-m-d'),
                'expiryState' => $item->expiryState($asOf)->value,
            ],
            $this->pantryItemRepository->findBy([], ['bestBeforeDate' => 'ASC']),
        );

        return ToolOutcome::ok(['today' => $asOf->format('Y-m-d'), 'items' => $items]);
    }

    /** @param array<string, mixed> $input */
    private function rankRecipes(array $input): ToolOutcome
    {
        $diet = null;
        if (isset($input['diet'])) {
            $diet = is_string($input['diet']) ? Diet::tryFrom($input['diet']) : null;
            if (null === $diet) {
                return ToolOutcome::error('diet must be one of: '.implode(', ', Diet::values()).'.');
            }
        }
        $maxMinutes = $input['maxMinutes'] ?? null;
        if (null !== $maxMinutes && (!is_int($maxMinutes) || $maxMinutes < 1)) {
            return ToolOutcome::error('maxMinutes must be a positive integer.');
        }
        $limit = $input['limit'] ?? 10;
        if (!is_int($limit) || $limit < 1 || $limit > 20) {
            return ToolOutcome::error('limit must be an integer from 1 to 20.');
        }

        $rankings = $this->rankingService->rank(limit: $limit, filter: new RecipeFilter($diet, $maxMinutes));
        $recipes = [];
        foreach ($rankings as $ranking) {
            $recipes[] = [
                'id' => $ranking->recipe->getId(),
                'title' => $ranking->recipe->getTitle(),
                'cookingMinutes' => $ranking->recipe->getCookingMinutes(),
                'diet' => $ranking->recipe->getDiet()->value,
                'coveragePercent' => (int) round(min(1.0, $ranking->overallCoverage) * 100),
                'soonestExpiringIngredient' => $ranking->soonestExpiry?->format('Y-m-d'),
                'missing' => array_values(array_map(
                    static fn (RecipeIngredientCoverage $c): string => sprintf('%s: need %s, have %s', $c->ingredient->getName(), $c->required, $c->available),
                    array_filter($ranking->ingredientCoverages, static fn (RecipeIngredientCoverage $c): bool => !$c->isSatisfied()),
                )),
            ];
        }

        return ToolOutcome::ok(['recipes' => $recipes]);
    }

    /** @param array<string, mixed> $input */
    private function getRecipe(array $input): ToolOutcome
    {
        $recipe = $this->findRecipe($input['recipeId'] ?? null);
        if (null === $recipe) {
            return ToolOutcome::error('No recipe with that recipeId. Use an id from rank_recipes.');
        }

        $ingredients = [];
        foreach ($recipe->getRecipeIngredients() as $line) {
            $ingredients[] = sprintf('%s %s', $line->getQuantity(), $line->getIngredient()->getName());
        }

        return ToolOutcome::ok([
            'id' => $recipe->getId(),
            'title' => $recipe->getTitle(),
            'servings' => $recipe->getServings(),
            'cookingMinutes' => $recipe->getCookingMinutes(),
            'diet' => $recipe->getDiet()->value,
            'ingredients' => $ingredients,
            'instructions' => $recipe->getInstructions(),
        ]);
    }

    /** @param array<string, mixed> $input */
    private function proposePlan(array $input, AgentRun $run): ToolOutcome
    {
        $ids = $input['recipeIds'] ?? null;
        $note = $input['note'] ?? null;
        if (!is_array($ids) || [] === $ids || count($ids) > self::MAX_PLAN_RECIPES || !is_string($note) || '' === trim($note)) {
            return ToolOutcome::error(sprintf('propose_plan needs recipeIds (1 to %d ids) and a non-empty note.', self::MAX_PLAN_RECIPES));
        }

        $recipeIds = [];
        foreach ($ids as $id) {
            if (!is_int($id) || null === $this->findRecipe($id)) {
                return ToolOutcome::error(sprintf('Recipe id %s does not exist. Use ids from rank_recipes.', is_scalar($id) ? (string) $id : '?'));
            }
            $recipeIds[] = $id;
        }

        $run->propose(array_values(array_unique($recipeIds)), trim($note));

        return ToolOutcome::final(['proposed' => true, 'message' => 'Plan sent to the user for approval.']);
    }

    private function findRecipe(mixed $id): ?Recipe
    {
        return is_int($id) ? $this->recipeRepository->find($id) : null;
    }
}
