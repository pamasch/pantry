<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Measurement\Quantity;
use App\Repository\ShoppingListRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ShoppingListRepository::class)]
#[ORM\Table(name: 'shopping_list')]
class ShoppingList
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank]
    private string $name;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, ShoppingListItem> */
    #[ORM\OneToMany(mappedBy: 'shoppingList', targetEntity: ShoppingListItem::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $items;

    public function __construct(string $name, ?\DateTimeImmutable $createdAt = null)
    {
        $this->name = $name;
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function addItem(Ingredient $ingredient, Quantity $quantity): ShoppingListItem
    {
        $item = new ShoppingListItem($this, $ingredient, $quantity);
        $this->items->add($item);

        return $item;
    }

    /** @return Collection<int, ShoppingListItem> */
    public function getItems(): Collection
    {
        return $this->items;
    }
}
