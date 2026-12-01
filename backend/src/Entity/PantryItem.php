<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Measurement\ExpiryState;
use App\Domain\Measurement\Quantity;
use App\Repository\PantryItemRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PantryItemRepository::class)]
#[ORM\Table(name: 'pantry_item')]
class PantryItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Ingredient::class, inversedBy: 'pantryItems')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private Ingredient $ingredient;

    #[ORM\Embedded(class: Quantity::class, columnPrefix: 'quantity_')]
    private Quantity $quantity;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $bestBeforeDate;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $purchasedAt;

    public function __construct(
        Ingredient $ingredient,
        Quantity $quantity,
        ?\DateTimeImmutable $bestBeforeDate = null,
        ?\DateTimeImmutable $purchasedAt = null,
    ) {
        $this->ingredient = $ingredient;
        $this->quantity = $quantity;
        $this->bestBeforeDate = $bestBeforeDate;
        $this->purchasedAt = $purchasedAt ?? new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIngredient(): Ingredient
    {
        return $this->ingredient;
    }

    public function getQuantity(): Quantity
    {
        return $this->quantity;
    }

    /** Reduce the on-hand quantity, e.g. after cooking a recipe. Never goes below zero. */
    public function consume(Quantity $amount): void
    {
        $this->quantity = $this->quantity->subtract($amount);
    }

    public function restock(Quantity $amount): void
    {
        $this->quantity = $this->quantity->add($amount);
    }

    public function getBestBeforeDate(): ?\DateTimeImmutable
    {
        return $this->bestBeforeDate;
    }

    public function setBestBeforeDate(?\DateTimeImmutable $bestBeforeDate): void
    {
        $this->bestBeforeDate = $bestBeforeDate;
    }

    public function getPurchasedAt(): \DateTimeImmutable
    {
        return $this->purchasedAt;
    }

    public function expiryState(?\DateTimeImmutable $asOf = null): ExpiryState
    {
        return ExpiryState::forDate($this->bestBeforeDate, $asOf ?? new \DateTimeImmutable());
    }
}
