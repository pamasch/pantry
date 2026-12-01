<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Measurement\Quantity;
use App\Domain\Pantry\InsufficientStockException;
use App\Entity\Ingredient;
use App\Entity\PantryItem;
use App\Repository\PantryItemRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Takes stock out of the pantry, e.g. after cooking. Uses up the
 * soonest-expiring lots first (the same "use it before you lose it" rule
 * the ranking applies), converts units through Quantity, and deletes lots
 * that reach zero.
 *
 * All-or-nothing: every line is checked against what's on hand before any
 * lot is touched, so a shortfall leaves the pantry exactly as it was.
 * The caller flushes.
 */
final class PantryConsumer
{
    public function __construct(
        private readonly PantryItemRepository $pantryItemRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param list<array{0: Ingredient, 1: Quantity}> $lines several lines for the same ingredient are added up
     *
     * @throws InsufficientStockException                          if any ingredient is short; nothing is changed
     * @throws \App\Domain\Measurement\IncompatibleUnitsException  e.g. grams requested for stock kept in pieces
     */
    public function consume(array $lines): void
    {
        /** @var array<int, array{ingredient: Ingredient, required: Quantity, lots: PantryItem[]}> $plan */
        $plan = [];
        foreach ($lines as [$ingredient, $quantity]) {
            $key = spl_object_id($ingredient);
            if (isset($plan[$key])) {
                $plan[$key]['required'] = $plan[$key]['required']->add($quantity);
                continue;
            }
            $plan[$key] = [
                'ingredient' => $ingredient,
                'required' => $quantity,
                'lots' => $this->pantryItemRepository->findByIngredientOrderedByExpiry($ingredient),
            ];
        }

        $shortfalls = [];
        foreach ($plan as $entry) {
            $available = Quantity::zero($entry['required']->unit());
            foreach ($entry['lots'] as $lot) {
                $available = $available->add($lot->getQuantity());
            }
            if (!$entry['required']->isSatisfiedBy($available)) {
                $shortfalls[] = ['ingredient' => $entry['ingredient']->getName(), 'required' => $entry['required'], 'available' => $available];
            }
        }
        if ([] !== $shortfalls) {
            throw new InsufficientStockException($shortfalls);
        }

        foreach ($plan as $entry) {
            $this->takeFromLots($entry['required'], $entry['lots']);
        }
    }

    /**
     * @param PantryItem[] $lots soonest-expiring first
     */
    private function takeFromLots(Quantity $required, array $lots): void
    {
        $remaining = $required;
        foreach ($lots as $lot) {
            if ($remaining->isZero()) {
                return;
            }

            $onHand = $lot->getQuantity();
            // How much of $remaining this lot covers, in the lot's own unit.
            $remainingInLotUnit = $remaining->convertTo($onHand->unit());
            $taken = $onHand->isSatisfiedBy($remainingInLotUnit) ? $onHand : $remainingInLotUnit;

            $lot->consume($taken);
            $remaining = $remaining->subtract($taken);

            if ($lot->getQuantity()->isZero()) {
                $this->entityManager->remove($lot);
            }
        }
    }
}
