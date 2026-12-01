<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Domain\Measurement\IncompatibleUnitsException;
use App\Domain\Measurement\Quantity;
use App\Domain\Measurement\Unit;
use App\Domain\Pantry\InsufficientStockException;
use App\Entity\Ingredient;
use App\Entity\PantryItem;
use App\Repository\PantryItemRepository;
use App\Service\PantryConsumer;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests: the repository and entity manager are doubles, so this only
 * exercises PantryConsumer's own lot-picking and all-or-nothing logic.
 */
final class PantryConsumerTest extends TestCase
{
    public function testUsesSoonestExpiringLotFirstAndRemovesEmptiedLots(): void
    {
        $milk = new Ingredient('Milk');
        $expiresTomorrow = new PantryItem($milk, Quantity::of('300', Unit::MILLILITER), new \DateTimeImmutable('2026-12-02'));
        $expiresNextWeek = new PantryItem($milk, Quantity::of('1', Unit::LITER), new \DateTimeImmutable('2026-12-08'));

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('remove')->with($expiresTomorrow);

        $consumer = new PantryConsumer($this->repositoryReturning([$expiresTomorrow, $expiresNextWeek]), $entityManager);
        $consumer->consume([[$milk, Quantity::of('500', Unit::MILLILITER)]]);

        self::assertTrue($expiresTomorrow->getQuantity()->isZero());
        // 1 l - the remaining 200 ml, kept in the lot's own unit.
        self::assertTrue($expiresNextWeek->getQuantity()->equals(Quantity::of('0.8', Unit::LITER)));
    }

    public function testShortfallThrowsAndChangesNothing(): void
    {
        $flour = new Ingredient('Flour');
        $lot = new PantryItem($flour, Quantity::of('200', Unit::GRAM));

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('remove');

        $consumer = new PantryConsumer($this->repositoryReturning([$lot]), $entityManager);

        try {
            $consumer->consume([[$flour, Quantity::of('0.5', Unit::KILOGRAM)]]);
            self::fail('Expected InsufficientStockException.');
        } catch (InsufficientStockException $e) {
            self::assertSame('Flour', $e->shortfalls[0]['ingredient']);
            // Reported in the requested unit, so it reads like the request.
            self::assertStringContainsString('Flour needs 0.5 kg, only 0.2 kg available', $e->getMessage());
        }

        self::assertTrue($lot->getQuantity()->equals(Quantity::of('200', Unit::GRAM)));
    }

    public function testRepeatedLinesForOneIngredientAreAddedUp(): void
    {
        $eggs = new Ingredient('Eggs');
        $lot = new PantryItem($eggs, Quantity::of('3', Unit::PIECE));

        $consumer = new PantryConsumer($this->repositoryReturning([$lot]), $this->createStub(EntityManagerInterface::class));

        $this->expectException(InsufficientStockException::class);
        // 2 + 2 = 4 eggs needed, only 3 on hand: rejected as a whole.
        $consumer->consume([[$eggs, Quantity::of('2', Unit::PIECE)], [$eggs, Quantity::of('2', Unit::PIECE)]]);
    }

    public function testIncompatibleUnitsAreRejected(): void
    {
        $eggs = new Ingredient('Eggs');
        $lot = new PantryItem($eggs, Quantity::of('6', Unit::PIECE));

        $consumer = new PantryConsumer($this->repositoryReturning([$lot]), $this->createStub(EntityManagerInterface::class));

        $this->expectException(IncompatibleUnitsException::class);
        $consumer->consume([[$eggs, Quantity::of('100', Unit::GRAM)]]);
    }

    /** @param PantryItem[] $lots */
    private function repositoryReturning(array $lots): PantryItemRepository
    {
        $repository = $this->createStub(PantryItemRepository::class);
        $repository->method('findByIngredientOrderedByExpiry')->willReturn($lots);

        return $repository;
    }
}
