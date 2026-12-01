<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Ingredient;
use App\Repository\IngredientRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Not a route itself - each subclass carries its own #[Route]. Holds
 * lookups shared across the API controllers so "ingredient id doesn't
 * exist" is reported the same way everywhere.
 */
abstract class AbstractApiController
{
    protected function findIngredientOrFail(IngredientRepository $repository, int $id): Ingredient
    {
        $ingredient = $repository->find($id);
        if (null === $ingredient) {
            throw new NotFoundHttpException(sprintf('Ingredient %d not found.', $id));
        }

        return $ingredient;
    }
}
