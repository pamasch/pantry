<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Request\CreateIngredientRequest;
use App\Entity\Ingredient;
use App\Presentation\ApiPresenter;
use App\Repository\IngredientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/ingredients')]
final class IngredientController extends AbstractApiController
{
    #[Route('', methods: ['GET'])]
    public function list(IngredientRepository $repository): JsonResponse
    {
        $ingredients = array_map(ApiPresenter::ingredient(...), $repository->findBy([], ['name' => 'ASC']));

        return new JsonResponse(['ingredients' => $ingredients]);
    }

    #[Route('', methods: ['POST'])]
    public function create(
        #[MapRequestPayload] CreateIngredientRequest $payload,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $ingredient = new Ingredient($payload->name, $payload->category);
        $entityManager->persist($ingredient);
        $entityManager->flush();

        return new JsonResponse(ApiPresenter::ingredient($ingredient), 201);
    }
}
