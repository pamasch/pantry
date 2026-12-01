<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Request\CreatePantryItemRequest;
use App\Domain\Measurement\Quantity;
use App\Entity\PantryItem;
use App\Presentation\ApiPresenter;
use App\Repository\IngredientRepository;
use App\Repository\PantryItemRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/pantry-items')]
final class PantryItemController extends AbstractApiController
{
    #[Route('', methods: ['GET'])]
    public function list(PantryItemRepository $repository): JsonResponse
    {
        $asOf = new \DateTimeImmutable();
        $items = array_map(
            static fn (PantryItem $item) => ApiPresenter::pantryItem($item, $asOf),
            $repository->findBy([], ['bestBeforeDate' => 'ASC']),
        );

        return new JsonResponse(['pantryItems' => $items]);
    }

    #[Route('', methods: ['POST'])]
    public function create(
        #[MapRequestPayload] CreatePantryItemRequest $payload,
        IngredientRepository $ingredientRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $ingredient = $this->findIngredientOrFail($ingredientRepository, $payload->ingredientId);

        $pantryItem = new PantryItem(
            $ingredient,
            Quantity::of($payload->amount, $payload->unit),
            $payload->bestBeforeDate,
            $payload->purchasedAt,
        );
        $entityManager->persist($pantryItem);
        $entityManager->flush();

        return new JsonResponse(ApiPresenter::pantryItem($pantryItem), 201);
    }

    #[Route('/{id}', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(int $id, PantryItemRepository $repository, EntityManagerInterface $entityManager): JsonResponse
    {
        $pantryItem = $repository->find($id);
        if (null === $pantryItem) {
            throw new NotFoundHttpException(sprintf('Pantry item %d not found.', $id));
        }

        $entityManager->remove($pantryItem);
        $entityManager->flush();

        return new JsonResponse(null, 204);
    }
}
