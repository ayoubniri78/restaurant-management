<?php

namespace App\Entity;

use App\Enum\UnitOfMeasure;
use App\Repository\PreparationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: PreparationRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_preparation_name', columns: ['name'])]
#[UniqueEntity(fields: ['name'])]
class Preparation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 4)]
    private string $yieldQuantity = '0.0000';

    #[ORM\Column(length: 10, enumType: UnitOfMeasure::class)]
    private ?UnitOfMeasure $yieldUnit = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $instructions = null;

    /** @var Collection<int, RecipeItem> */
    #[ORM\OneToMany(targetEntity: RecipeItem::class, mappedBy: 'preparation', orphanRemoval: true, cascade: ['persist', 'remove'])]
    private Collection $recipeItems;

    public function __construct()
    {
        $this->recipeItems = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }
    public function getYieldQuantity(): string { return $this->yieldQuantity; }
    public function setYieldQuantity(string $yieldQuantity): static { $this->yieldQuantity = $yieldQuantity; return $this; }
    public function getYieldUnit(): ?UnitOfMeasure { return $this->yieldUnit; }
    public function setYieldUnit(UnitOfMeasure $yieldUnit): static { $this->yieldUnit = $yieldUnit; return $this; }
    public function getInstructions(): ?string { return $this->instructions; }
    public function setInstructions(?string $instructions): static { $this->instructions = $instructions; return $this; }
    /** @return Collection<int, RecipeItem> */
    public function getRecipeItems(): Collection { return $this->recipeItems; }
    public function addRecipeItem(RecipeItem $item): static { if (!$this->recipeItems->contains($item)) { $this->recipeItems->add($item); $item->setPreparation($this); } return $this; }
    public function __toString(): string { return $this->name ?? ''; }
}
