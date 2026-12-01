<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Measurement\IncompatibleUnitsException;
use App\Domain\Measurement\Quantity;
use App\Domain\Pantry\InsufficientStockException;
use App\Dto\Request\ConsumePantryRequest;
use App\Dto\Request\CreatePantryItemRequest;
use App\Entity\PantryItem;
use App\Presentation\ApiPresenter;
use App\Repository\IngredientRepository;
use App\Repository\PantryItemRepository;
use App\Service\PantryConsumer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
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

    /**
     * Use up stock, soonest-expiring lots first. All-or-nothing: if any
     * item is short, nothing changes and the response says what's missing.
     */
    #[Route('/consume', methods: ['POST'])]
    public function consume(
        #[MapRequestPayload] ConsumePantryRequest $payload,
        IngredientRepository $ingredientRepository,
        PantryItemRepository $pantryItemRepository,
        PantryConsumer $consumer,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $lines = [];
        foreach ($payload->items as $item) {
            $lines[] = [
                $this->findIngredientOrFail($ingredientRepository, $item->ingredientId),
                Quantity::of($item->amount, $item->unit),
            ];
        }

        try {
            $consumer->consume($lines);
        } catch (InsufficientStockException|IncompatibleUnitsException $e) {
            throw new UnprocessableEntityHttpException($e->getMessage(), $e);
        }
        $entityManager->flush();

        return $this->list($pantryItemRepository);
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
