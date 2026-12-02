<?php

namespace App\Entity;

use App\Repository\InventoryItemRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InventoryItemRepository::class)]
class InventoryItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Inventory::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Inventory $inventory = null;

    #[ORM\ManyToOne(targetEntity: Ingredient::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Ingredient $ingredient = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 4)]
    private string $theoreticalQty = '0.0000';

    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 4, nullable: true)]
    private ?string $countedQty = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 4, nullable: true)]
    private ?string $variance = null;

    public function getId(): ?int { return $this->id; }
    public function getInventory(): ?Inventory { return $this->inventory; }
    public function setInventory(?Inventory $inventory): static { $this->inventory = $inventory; return $this; }
    public function getIngredient(): ?Ingredient { return $this->ingredient; }
    public function setIngredient(?Ingredient $ingredient): static { $this->ingredient = $ingredient; return $this; }
    public function getTheoreticalQty(): string { return $this->theoreticalQty; }
    public function setTheoreticalQty(string $theoreticalQty): static { $this->theoreticalQty = $theoreticalQty; return $this; }
    public function getCountedQty(): ?string { return $this->countedQty; }
    public function setCountedQty(?string $countedQty): static { $this->countedQty = $countedQty; return $this; }
    public function getVariance(): ?string { return $this->variance; }
    public function setVariance(?string $variance): static { $this->variance = $variance; return $this; }
}
