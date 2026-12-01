<?php

declare(strict_types=1);

namespace App\Domain\Recipe;

/**
 * Hard constraints on which recipes are considered at all, applied in the
 * ranking candidate query (SQL), before any scoring. A null field means
 * "no constraint".
 */
final readonly class RecipeFilter
{
    public function __construct(
        public ?Diet $diet = null,
        /** Recipes with no known cooking time are excluded when this is set. */
        public ?int $maxMinutes = null,
    ) {
    }

    public static function none(): self
    {
        return new self();
    }
}
