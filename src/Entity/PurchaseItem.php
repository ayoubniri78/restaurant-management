<?php

namespace App\Entity;

use App\Enum\UnitOfMeasure;
use App\Repository\PurchaseItemRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PurchaseItemRepository::class)]
class PurchaseItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Purchase::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Purchase $purchase = null;

    #[ORM\ManyToOne(targetEntity: Ingredient::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Ingredient $ingredient = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 4)]
    #[Assert\Positive]
    private string $quantity = '0.0000';

    #[ORM\Column(length: 10, enumType: UnitOfMeasure::class)]
    private ?UnitOfMeasure $unit = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4)]
    private string $unitPrice = '0.0000';

    public function getId(): ?int { return $this->id; }
    public function getPurchase(): ?Purchase { return $this->purchase; }
    public function setPurchase(?Purchase $purchase): static { $this->purchase = $purchase; return $this; }
    public function getIngredient(): ?Ingredient { return $this->ingredient; }
    public function setIngredient(?Ingredient $ingredient): static { $this->ingredient = $ingredient; return $this; }
    public function getQuantity(): string { return $this->quantity; }
    public function setQuantity(string $quantity): static { $this->quantity = $quantity; return $this; }
    public function getUnit(): ?UnitOfMeasure { return $this->unit; }
    public function setUnit(UnitOfMeasure $unit): static { $this->unit = $unit; return $this; }
    public function getUnitPrice(): string { return $this->unitPrice; }
    public function setUnitPrice(string $unitPrice): static { $this->unitPrice = $unitPrice; return $this; }
}
