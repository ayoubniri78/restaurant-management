<?php

namespace App\Entity;

use App\Enum\AllergenStatus;
use App\Enum\UnitOfMeasure;
use App\Repository\IngredientRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: IngredientRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_ingredient_name', columns: ['name'])]
#[UniqueEntity(fields: ['name'])]
class Ingredient
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 10, enumType: UnitOfMeasure::class)]
    private ?UnitOfMeasure $baseUnit = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 4, options: ['default' => '0.0000'])]
    private string $currentStock = '0.0000';

    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 4, options: ['default' => '0.0000'])]
    private string $minStock = '0.0000';

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4, options: ['default' => '0.0000'])]
    private string $avgUnitCost = '0.0000';

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $manualAllergens = null;

    #[ORM\ManyToOne(targetEntity: ExternalProduct::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?ExternalProduct $externalProduct = null;

    #[ORM\Column]
    private bool $active = true;

    /** @var Collection<int, RecipeItem> */
    #[ORM\OneToMany(targetEntity: RecipeItem::class, mappedBy: 'ingredient')]
    private Collection $recipeItems;

    /** @var Collection<int, StockMovement> */
    #[ORM\OneToMany(targetEntity: StockMovement::class, mappedBy: 'ingredient')]
    private Collection $stockMovements;

    public function __construct()
    {
        $this->recipeItems = new ArrayCollection();
        $this->stockMovements = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }
    public function getBaseUnit(): ?UnitOfMeasure { return $this->baseUnit; }
    public function setBaseUnit(UnitOfMeasure $baseUnit): static { $this->baseUnit = $baseUnit; return $this; }
    public function getCurrentStock(): string { return $this->currentStock; }
    public function setCurrentStock(string $currentStock): static { $this->currentStock = $currentStock; return $this; }
    public function getMinStock(): string { return $this->minStock; }
    public function setMinStock(string $minStock): static { $this->minStock = $minStock; return $this; }
    public function getAvgUnitCost(): string { return $this->avgUnitCost; }
    public function setAvgUnitCost(string $avgUnitCost): static { $this->avgUnitCost = $avgUnitCost; return $this; }
    public function getManualAllergens(): ?array { return $this->manualAllergens; }
    public function setManualAllergens(?array $manualAllergens): static { $this->manualAllergens = $manualAllergens; return $this; }
    public function getExternalProduct(): ?ExternalProduct { return $this->externalProduct; }
    public function setExternalProduct(?ExternalProduct $externalProduct): static { $this->externalProduct = $externalProduct; return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): static { $this->active = $active; return $this; }

    public function getEffectiveAllergenStatus(): AllergenStatus
    {
        if ($this->manualAllergens !== null && $this->manualAllergens !== []) {
            return AllergenStatus::KNOWN;
        }
        return $this->externalProduct?->getAllergenStatus() ?? AllergenStatus::UNKNOWN;
    }
}
