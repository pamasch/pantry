<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Measurement\Quantity;
use App\Domain\Recipe\Diet;
use App\Repository\RecipeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RecipeRepository::class)]
#[ORM\Table(name: 'recipe')]
class Recipe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 160)]
    private string $title;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $instructions = null;

    #[ORM\Column(type: 'smallint')]
    #[Assert\Positive]
    private int $servings = 1;

    /** Total time from start to table, in minutes; null if unknown. */
    #[ORM\Column(type: 'smallint', nullable: true)]
    #[Assert\Positive]
    private ?int $cookingMinutes = null;

    #[ORM\Column(length: 20, enumType: Diet::class, options: ['default' => 'omnivore'])]
    private Diet $diet = Diet::OMNIVORE;

    /** @var Collection<int, RecipeIngredient> */
    #[ORM\OneToMany(mappedBy: 'recipe', targetEntity: RecipeIngredient::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $recipeIngredients;

    public function __construct(
        string $title,
        int $servings = 1,
        ?string $instructions = null,
        ?int $cookingMinutes = null,
        Diet $diet = Diet::OMNIVORE,
    ) {
        $this->title = $title;
        $this->servings = $servings;
        $this->instructions = $instructions;
        $this->cookingMinutes = $cookingMinutes;
        $this->diet = $diet;
        $this->recipeIngredients = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function rename(string $title): void
    {
        $this->title = $title;
    }

    public function getInstructions(): ?string
    {
        return $this->instructions;
    }

    public function setInstructions(?string $instructions): void
    {
        $this->instructions = $instructions;
    }

    public function getServings(): int
    {
        return $this->servings;
    }

    public function setServings(int $servings): void
    {
        $this->servings = $servings;
    }

    public function getCookingMinutes(): ?int
    {
        return $this->cookingMinutes;
    }

    public function setCookingMinutes(?int $cookingMinutes): void
    {
        $this->cookingMinutes = $cookingMinutes;
    }

    public function getDiet(): Diet
    {
        return $this->diet;
    }

    public function setDiet(Diet $diet): void
    {
        $this->diet = $diet;
    }

    public function addIngredient(Ingredient $ingredient, Quantity $quantity): RecipeIngredient
    {
        $recipeIngredient = new RecipeIngredient($this, $ingredient, $quantity);
        $this->recipeIngredients->add($recipeIngredient);

        return $recipeIngredient;
    }

    public function removeIngredient(RecipeIngredient $recipeIngredient): void
    {
        $this->recipeIngredients->removeElement($recipeIngredient);
    }

    /** @return Collection<int, RecipeIngredient> */
    public function getRecipeIngredients(): Collection
    {
        return $this->recipeIngredients;
    }
}
