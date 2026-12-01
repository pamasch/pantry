<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Domain\Measurement\Unit;

final class PantryConsumeApiTest extends ApiTestCase
{
    public function testConsumeTakesFromSoonestExpiringLotAndReturnsThePantry(): void
    {
        $milk = $this->createIngredient('Milk');
        $this->createPantryItem($milk, '300', Unit::MILLILITER, new \DateTimeImmutable('+1 day'));
        $this->createPantryItem($milk, '1', Unit::LITER, new \DateTimeImmutable('+7 days'));

        $this->jsonRequest('POST', '/api/pantry-items/consume', [
            'items' => [['ingredientId' => $milk->getId(), 'amount' => '500', 'unit' => 'ml']],
        ]);

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $items = $this->decodeResponse()['pantryItems'];
        self::assertCount(1, $items, 'The emptied lot is deleted.');
        self::assertSame(['amount' => '0.800', 'unit' => 'l'], $items[0]['quantity']);
    }

    public function testShortfallIs422AndLeavesThePantryUnchanged(): void
    {
        $flour = $this->createIngredient('Flour');
        $eggs = $this->createIngredient('Eggs');
        $this->createPantryItem($flour, '1', Unit::KILOGRAM);
        $this->createPantryItem($eggs, '1', Unit::PIECE);

        $this->jsonRequest('POST', '/api/pantry-items/consume', [
            'items' => [
                ['ingredientId' => $flour->getId(), 'amount' => '250', 'unit' => 'g'],
                ['ingredientId' => $eggs->getId(), 'amount' => '2', 'unit' => 'pcs'],
            ],
        ]);

        self::assertSame(422, $this->client->getResponse()->getStatusCode());
        self::assertStringContainsString('Eggs needs 2 pcs', $this->decodeResponse()['error']['message']);

        $this->client->request('GET', '/api/pantry-items');
        $quantities = array_column($this->decodeResponse()['pantryItems'], 'quantity');
        self::assertContains(['amount' => '1.000', 'unit' => 'kg'], $quantities, 'Flour was not touched either.');
    }

    public function testUnknownIngredientIs404(): void
    {
        $this->jsonRequest('POST', '/api/pantry-items/consume', [
            'items' => [['ingredientId' => 999999, 'amount' => '1', 'unit' => 'pcs']],
        ]);

        self::assertSame(404, $this->client->getResponse()->getStatusCode());
    }

    public function testEmptyRequestIsRejected(): void
    {
        $this->jsonRequest('POST', '/api/pantry-items/consume', ['items' => []]);

        self::assertSame(422, $this->client->getResponse()->getStatusCode());
        self::assertSame('items', $this->decodeResponse()['error']['violations'][0]['field']);
    }
}
