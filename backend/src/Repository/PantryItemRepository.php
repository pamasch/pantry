<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Ingredient;
use App\Entity\PantryItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PantryItem>
 */
class PantryItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PantryItem::class);
    }

    /**
     * All pantry items for a given ingredient, soonest-expiring first
     * (nulls, i.e. no best-before date, last).
     *
     * @return PantryItem[]
     */
    public function findByIngredientOrderedByExpiry(Ingredient $ingredient): array
    {
        return $this->createQueryBuilder('pi')
            ->andWhere('pi.ingredient = :ingredient')
            ->setParameter('ingredient', $ingredient)
            ->orderBy('CASE WHEN pi.bestBeforeDate IS NULL THEN 1 ELSE 0 END', 'ASC')
            ->addOrderBy('pi.bestBeforeDate', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
