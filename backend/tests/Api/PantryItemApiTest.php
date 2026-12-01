<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Domain\Measurement\Unit;

final class PantryItemApiTest extends ApiTestCase
{
    public function testCreateComputesExpiryState(): void
    {
        $flour = $this->createIngredient('Flour');

        $this->jsonRequest('POST', '/api/pantry-items', [
            'ingredientId' => $flour->getId(),
            'amount' => '1.5',
            'unit' => 'kg',
            'bestBeforeDate' => (new \DateTimeImmutable('+1 day'))->format('Y-m-d'),
        ]);

        self::assertSame(201, $this->client->getResponse()->getStatusCode());
        $body = $this->decodeResponse();
        self::assertSame('1.500', $body['quantity']['amount']);
        self::assertSame('kg', $body['quantity']['unit']);
        self::assertSame('expiring_soon', $body['expiryState']);
    }

    public function testUnknownIngredientIs404(): void
    {
        $this->jsonRequest('POST', '/api/pantry-items', [
            'ingredientId' => 999999,
            'amount' => '1',
            'unit' => 'pcs',
        ]);

        self::assertSame(404, $this->client->getResponse()->getStatusCode());
    }

    public function testInvalidUnitIsRejected(): void
    {
        $flour = $this->createIngredient('Flour');

        $this->jsonRequest('POST', '/api/pantry-items', [
            'ingredientId' => $flour->getId(),
            'amount' => '1',
            'unit' => 'not-a-unit',
        ]);

        self::assertSame(422, $this->client->getResponse()->getStatusCode());
    }

    public function testDelete(): void
    {
        $flour = $this->createIngredient('Flour');
        $item = $this->createPantryItem($flour, '1', Unit::KILOGRAM);

        $this->client->request('DELETE', '/api/pantry-items/'.$item->getId());

        self::assertSame(204, $this->client->getResponse()->getStatusCode());

        $this->client->request('DELETE', '/api/pantry-items/'.$item->getId());
        self::assertSame(404, $this->client->getResponse()->getStatusCode());
    }

    public function testUnitDefaultsToGramsWhenOmitted(): void
    {
        $flour = $this->createIngredient('Flour');

        $this->jsonRequest('POST', '/api/pantry-items', ['ingredientId' => $flour->getId(), 'amount' => '500']);

        self::assertSame(201, $this->client->getResponse()->getStatusCode());
        self::assertSame(['amount' => '500.000', 'unit' => 'g'], $this->decodeResponse()['quantity']);
    }
}
