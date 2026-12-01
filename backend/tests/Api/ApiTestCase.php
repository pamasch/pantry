<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Domain\Measurement\Quantity;
use App\Domain\Measurement\Unit;
use App\Entity\Ingredient;
use App\Entity\PantryItem;
use App\Entity\Recipe;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Base class for the API functional tests. DAMA\DoctrineTestBundle wraps
 * each test method in a transaction that's rolled back afterwards (see
 * phpunit.dist.xml), so every test here runs against a real MariaDB
 * instance but leaves no trace for the next one.
 */
abstract class ApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    protected function createIngredient(string $name, ?string $category = null): Ingredient
    {
        $ingredient = new Ingredient($name, $category);
        $this->em->persist($ingredient);
        $this->em->flush();

        return $ingredient;
    }

    protected function createPantryItem(
        Ingredient $ingredient,
        string $amount,
        Unit $unit,
        ?\DateTimeImmutable $bestBeforeDate = null,
    ): PantryItem {
        $pantryItem = new PantryItem($ingredient, Quantity::of($amount, $unit), $bestBeforeDate);
        $this->em->persist($pantryItem);
        $this->em->flush();

        return $pantryItem;
    }

    /**
     * @param list<array{0: Ingredient, 1: string, 2: Unit}> $ingredients
     */
    protected function createRecipe(string $title, array $ingredients, int $servings = 1): Recipe
    {
        $recipe = new Recipe($title, $servings);
        foreach ($ingredients as [$ingredient, $amount, $unit]) {
            $recipe->addIngredient($ingredient, Quantity::of($amount, $unit));
        }
        $this->em->persist($recipe);
        $this->em->flush();

        return $recipe;
    }

    /** @param array<string, mixed> $payload */
    protected function jsonRequest(string $method, string $uri, array $payload = []): void
    {
        $this->client->request(
            $method,
            $uri,
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, \JSON_THROW_ON_ERROR),
        );
    }

    /**
     * Response JSON, deliberately left untyped: tests read nested fields and
     * assert on them, and the assertions are the type check.
     *
     * @phpstan-ignore missingType.iterableValue
     */
    protected function decodeResponse(): array
    {
        $content = $this->client->getResponse()->getContent();
        self::assertNotFalse($content);

        $decoded = json_decode($content, true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
