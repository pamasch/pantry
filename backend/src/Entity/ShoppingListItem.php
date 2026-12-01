<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Measurement\Quantity;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'shopping_list_item')]
class ShoppingListItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: ShoppingList::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false)]
    private ShoppingList $shoppingList;

    #[ORM\ManyToOne(targetEntity: Ingredient::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Ingredient $ingredient;

    #[ORM\Embedded(class: Quantity::class, columnPrefix: 'quantity_')]
    private Quantity $quantity;

    #[ORM\Column(type: 'boolean')]
    private bool $checked = false;

    public function __construct(ShoppingList $shoppingList, Ingredient $ingredient, Quantity $quantity)
    {
        $this->shoppingList = $shoppingList;
        $this->ingredient = $ingredient;
        $this->quantity = $quantity;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getShoppingList(): ShoppingList
    {
        return $this->shoppingList;
    }

    public function getIngredient(): Ingredient
    {
        return $this->ingredient;
    }

    public function getQuantity(): Quantity
    {
        return $this->quantity;
    }

    public function isChecked(): bool
    {
        return $this->checked;
    }

    public function check(): void
    {
        $this->checked = true;
    }

    public function uncheck(): void
    {
        $this->checked = false;
    }
}
