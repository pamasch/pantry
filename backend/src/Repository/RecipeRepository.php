<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Recipe\Diet;
use App\Domain\Recipe\RecipeFilter;
use App\Entity\PantryItem;
use App\Entity\Recipe;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Recipe>
 */
class RecipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Recipe::class);
    }

    /**
     * Coarse, pantry-presence-based ranking candidates, computed entirely in
     * one DQL query: for every recipe, how many of its required ingredients
     * exist in the pantry at all (regardless of quantity), out of how many
     * are required, and the earliest best-before date among the pantry
     * items that cover them.
     *
     * This intentionally does NOT do unit-aware quantity math in SQL -
     * converting "200 g" against "1 kg" belongs in the Quantity value
     * object, not in a database engine. RecipeRankingService combines this
     * coarse candidate list with that precise, per-ingredient scoring.
     *
     * Hard constraints ($filter: diet, maximum cooking time) are applied
     * here too, so recipes that can't be served are never scored at all.
     *
     * @return list<array{recipeId: int, totalIngredients: int, matchedIngredients: int, soonestExpiry: ?string}>
     */
    public function findRankingCandidates(RecipeFilter $filter = new RecipeFilter()): array
    {
        $qb = $this->createQueryBuilder('r')
            ->select('r.id AS recipeId')
            ->addSelect('COUNT(DISTINCT ri.id) AS totalIngredients')
            ->addSelect('COUNT(DISTINCT CASE WHEN pi.id IS NOT NULL THEN ri.id ELSE NULL END) AS matchedIngredients')
            ->addSelect('MIN(pi.bestBeforeDate) AS soonestExpiry')
            ->innerJoin('r.recipeIngredients', 'ri')
            ->leftJoin(
                PantryItem::class,
                'pi',
                Join::WITH,
                'pi.ingredient = ri.ingredient',
            )
            ->groupBy('r.id')
            ->orderBy('matchedIngredients', 'DESC')
            ->addOrderBy('soonestExpiry', 'ASC');

        if (null !== $filter->diet) {
            $qb->andWhere('r.diet IN (:diets)')
                ->setParameter('diets', array_map(static fn (Diet $diet): string => $diet->value, Diet::satisfying($filter->diet)));
        }
        if (null !== $filter->maxMinutes) {
            $qb->andWhere('r.cookingMinutes IS NOT NULL AND r.cookingMinutes <= :maxMinutes')
                ->setParameter('maxMinutes', $filter->maxMinutes);
        }

        /** @var list<array{recipeId: int|string, totalIngredients: int|string, matchedIngredients: int|string, soonestExpiry: ?string}> $rows */
        $rows = $qb->getQuery()->getArrayResult();

        // Doctrine returns aggregate scalars as strings; normalize to int.
        return array_map(
            static fn (array $row): array => [
                'recipeId' => (int) $row['recipeId'],
                'totalIngredients' => (int) $row['totalIngredients'],
                'matchedIngredients' => (int) $row['matchedIngredients'],
                'soonestExpiry' => $row['soonestExpiry'],
            ],
            $rows,
        );
    }
}
