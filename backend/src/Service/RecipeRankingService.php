<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Recipe\RecipeFilter;
use App\Domain\Recipe\RecipeIngredientCoverage;
use App\Domain\Recipe\RecipeRanking;
use App\Repository\RecipeRepository;

/**
 * Ranks recipes by how well the current pantry covers them, weighted so
 * that recipes using soon-to-expire ingredients are promoted (use it before
 * you lose it).
 *
 * Two-step design, deliberately split across the DQL and domain layers:
 *
 * 1. RecipeRepository::findRankingCandidates() does the relational
 *    heavy-lifting in one DQL query - joining recipe_ingredient to
 *    pantry_item and aggregating presence counts and the soonest expiry per
 *    recipe. This is the "custom QueryBuilder/DQL" piece: it is cheap to run
 *    for every recipe up front, even with thousands of rows, and decides
 *    which recipes are even worth re-hydrating.
 * 2. For the ingredient-coverage ratios actually shown to the user, this
 *    service asks PantryCoverageCalculator to do unit-aware math (summing
 *    multiple pantry lots of the same ingredient, converting kg<->g, etc)
 *    on just those candidate recipes. That conversion logic does not belong
 *    in SQL, so it stays in the domain layer.
 */
final class RecipeRankingService
{
    private const float EXPIRY_URGENCY_WINDOW_DAYS = 7.0;
    private const float EXPIRY_URGENCY_MAX_BONUS = 0.5;

    public function __construct(
        private readonly RecipeRepository $recipeRepository,
        private readonly PantryCoverageCalculatorInterface $coverageCalculator,
    ) {
    }

    /**
     * @return RecipeRanking[] ranked best (highest score) first
     */
    public function rank(?\DateTimeImmutable $asOf = null, int $limit = 20, ?RecipeFilter $filter = null): array
    {
        $asOf ??= new \DateTimeImmutable();
        $candidates = $this->recipeRepository->findRankingCandidates($filter ?? RecipeFilter::none());

        $rankings = [];
        foreach ($candidates as $candidate) {
            $recipe = $this->recipeRepository->find($candidate['recipeId']);
            if (null === $recipe) {
                continue;
            }

            $coverages = $this->coverageCalculator->coveragesFor($recipe);
            $overallCoverage = $this->averageCoverage($coverages);
            $soonestExpiry = null !== $candidate['soonestExpiry']
                ? new \DateTimeImmutable($candidate['soonestExpiry'])
                : null;

            $rankings[] = new RecipeRanking(
                recipe: $recipe,
                ingredientCoverages: $coverages,
                overallCoverage: $overallCoverage,
                soonestExpiry: $soonestExpiry,
                score: $overallCoverage * $this->expiryWeight($soonestExpiry, $asOf),
            );
        }

        usort($rankings, static fn (RecipeRanking $a, RecipeRanking $b): int => $b->score <=> $a->score);

        return array_slice($rankings, 0, $limit);
    }

    /**
     * @param RecipeIngredientCoverage[] $coverages
     */
    private function averageCoverage(array $coverages): float
    {
        if ([] === $coverages) {
            return 0.0;
        }

        $sum = array_sum(array_map(
            static fn (RecipeIngredientCoverage $c): float => min(1.0, $c->coverageRatio),
            $coverages,
        ));

        return $sum / count($coverages);
    }

    /**
     * 1.0 with no known expiry; up to +50% the closer the soonest matched
     * ingredient is to expiring (already-expired items get the max bonus
     * too, since using them is moot but they still signal urgency to clear
     * the pantry).
     */
    private function expiryWeight(?\DateTimeImmutable $soonestExpiry, \DateTimeImmutable $asOf): float
    {
        if (null === $soonestExpiry) {
            return 1.0;
        }

        $daysUntil = (float) $asOf->setTime(0, 0)->diff($soonestExpiry->setTime(0, 0))->format('%r%a');

        if ($daysUntil <= 0.0) {
            return 1.0 + self::EXPIRY_URGENCY_MAX_BONUS;
        }

        $urgency = max(0.0, (self::EXPIRY_URGENCY_WINDOW_DAYS - $daysUntil) / self::EXPIRY_URGENCY_WINDOW_DAYS);

        return 1.0 + $urgency * self::EXPIRY_URGENCY_MAX_BONUS;
    }
}
