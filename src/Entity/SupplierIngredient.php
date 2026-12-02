<?php

namespace App\Entity;

use App\Enum\UnitOfMeasure;
use App\Repository\SupplierIngredientRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SupplierIngredientRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_supplier_ingredient', columns: ['supplier_id', 'ingredient_id'])]
class SupplierIngredient
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Supplier::class, inversedBy: 'supplierIngredients')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Supplier $supplier = null;

    #[ORM\ManyToOne(targetEntity: Ingredient::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Ingredient $ingredient = null;

    #[ORM\Column(length: 10, enumType: UnitOfMeasure::class, nullable: true)]
    private ?UnitOfMeasure $purchaseUnit = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4, nullable: true)]
    private ?string $lastPrice = null;

    public function getId(): ?int { return $this->id; }
    public function getSupplier(): ?Supplier { return $this->supplier; }
    public function setSupplier(?Supplier $supplier): static { $this->supplier = $supplier; return $this; }
    public function getIngredient(): ?Ingredient { return $this->ingredient; }
    public function setIngredient(?Ingredient $ingredient): static { $this->ingredient = $ingredient; return $this; }
    public function getPurchaseUnit(): ?UnitOfMeasure { return $this->purchaseUnit; }
    public function setPurchaseUnit(?UnitOfMeasure $purchaseUnit): static { $this->purchaseUnit = $purchaseUnit; return $this; }
    public function getLastPrice(): ?string { return $this->lastPrice; }
    public function setLastPrice(?string $lastPrice): static { $this->lastPrice = $lastPrice; return $this; }
}
