<?php

namespace App\Entity;

use App\Enum\UnitOfMeasure;
use App\Repository\RecipeItemRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RecipeItemRepository::class)]
#[ORM\Index(name: 'idx_recipe_item_dish', columns: ['dish_id'])]
#[ORM\Index(name: 'idx_recipe_item_preparation', columns: ['preparation_id'])]
#[ORM\Index(name: 'idx_recipe_item_ingredient', columns: ['ingredient_id'])]
#[ORM\Index(name: 'idx_recipe_item_sub_preparation', columns: ['sub_preparation_id'])]
class RecipeItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Dish::class, inversedBy: 'recipeItems')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?Dish $dish = null;

    #[ORM\ManyToOne(targetEntity: Preparation::class, inversedBy: 'recipeItems')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?Preparation $preparation = null;

    #[ORM\ManyToOne(targetEntity: Ingredient::class, inversedBy: 'recipeItems')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?Ingredient $ingredient = null;

    #[ORM\ManyToOne(targetEntity: Preparation::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?Preparation $subPreparation = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 4)]
    #[Assert\Positive(message: 'Quantity must be strictly positive (BR-02).')]
    private string $quantity = '0.0000';

    #[ORM\Column(length: 10, enumType: UnitOfMeasure::class)]
    private ?UnitOfMeasure $unit = null;

    public function getId(): ?int { return $this->id; }
    public function getDish(): ?Dish { return $this->dish; }
    public function setDish(?Dish $dish): static { $this->dish = $dish; return $this; }
    public function getPreparation(): ?Preparation { return $this->preparation; }
    public function setPreparation(?Preparation $preparation): static { $this->preparation = $preparation; return $this; }
    public function getIngredient(): ?Ingredient { return $this->ingredient; }
    public function setIngredient(?Ingredient $ingredient): static { $this->ingredient = $ingredient; return $this; }
    public function getSubPreparation(): ?Preparation { return $this->subPreparation; }
    public function setSubPreparation(?Preparation $subPreparation): static { $this->subPreparation = $subPreparation; return $this; }
    public function getQuantity(): string { return $this->quantity; }
    public function setQuantity(string $quantity): static { $this->quantity = $quantity; return $this; }
    public function getUnit(): ?UnitOfMeasure { return $this->unit; }
    public function setUnit(UnitOfMeasure $unit): static { $this->unit = $unit; return $this; }

    #[Assert\IsTrue(message: 'RecipeItem must have exactly one owner (dish or preparation).')]
    public function isOwnerXorValid(): bool
    {
        return ($this->dish !== null) xor ($this->preparation !== null);
    }

    #[Assert\IsTrue(message: 'RecipeItem must have exactly one component (ingredient or sub-preparation).')]
    public function isComponentXorValid(): bool
    {
        return ($this->ingredient !== null) xor ($this->subPreparation !== null);
    }
}
