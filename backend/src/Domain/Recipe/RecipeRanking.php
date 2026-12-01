<?php

declare(strict_types=1);

namespace App\Domain\Recipe;

use App\Entity\Recipe;

/**
 * A recipe ranked against the current pantry: how well it is covered by
 * what's on hand, boosted when the matched ingredients are about to expire
 * (using them up avoids waste), and a ready-to-render per-ingredient
 * breakdown for the UI.
 */
final readonly class RecipeRanking
{
    /**
     * @param RecipeIngredientCoverage[] $ingredientCoverages
     */
    public function __construct(
        public Recipe $recipe,
        public array $ingredientCoverages,
        public float $overallCoverage,
        public ?\DateTimeImmutable $soonestExpiry,
        public float $score,
    ) {
    }

    public function isFullyAvailable(): bool
    {
        foreach ($this->ingredientCoverages as $coverage) {
            if (!$coverage->isSatisfied()) {
                return false;
            }
        }

        return [] !== $this->ingredientCoverages;
    }
}
