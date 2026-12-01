<?php

declare(strict_types=1);

namespace App\Domain\Recipe;

/**
 * What a recipe is suitable for. The levels are nested: a vegan recipe is
 * also vegetarian, and every recipe suits an omnivore. "Omnivore" is the
 * default because an untagged recipe can't be promised to be meat-free.
 */
enum Diet: string
{
    case OMNIVORE = 'omnivore';
    case VEGETARIAN = 'vegetarian';
    case VEGAN = 'vegan';

    /** True if a recipe tagged with this diet may be served to someone who requires $requirement. */
    public function satisfies(self $requirement): bool
    {
        return $this->strictness() >= $requirement->strictness();
    }

    /**
     * Every diet that satisfies $requirement, e.g. vegetarian -> [vegetarian, vegan].
     * Used to turn a requirement into a SQL `IN (...)` filter.
     *
     * @return list<self>
     */
    public static function satisfying(self $requirement): array
    {
        return array_values(array_filter(self::cases(), static fn (self $diet): bool => $diet->satisfies($requirement)));
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $diet): string => $diet->value, self::cases());
    }

    private function strictness(): int
    {
        return match ($this) {
            self::OMNIVORE => 0,
            self::VEGETARIAN => 1,
            self::VEGAN => 2,
        };
    }
}
