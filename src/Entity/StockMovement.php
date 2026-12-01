<?php

namespace App\Entity;

use App\Enum\LossReason;
use App\Enum\StockMovementType;
use App\Enum\UnitOfMeasure;
use App\Repository\StockMovementRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StockMovementRepository::class)]
#[ORM\Index(name: 'idx_stock_movement_ingredient_created', columns: ['ingredient_id', 'created_at'])]
#[ORM\Index(name: 'idx_stock_movement_type', columns: ['type'])]
#[ORM\UniqueConstraint(name: 'uniq_stock_movement_order_item_ingredient', columns: ['order_item_id', 'ingredient_id'])]
class StockMovement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Ingredient::class, inversedBy: 'stockMovements')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Ingredient $ingredient = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: PurchaseItem::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?PurchaseItem $purchaseItem = null;

    #[ORM\ManyToOne(targetEntity: OrderItem::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?OrderItem $orderItem = null;

    #[ORM\ManyToOne(targetEntity: InventoryItem::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?InventoryItem $inventoryItem = null;

    #[ORM\Column(length: 20, enumType: StockMovementType::class)]
    private ?StockMovementType $type = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 4)]
    private string $quantity = '0.0000';

    #[ORM\Column(length: 10, enumType: UnitOfMeasure::class)]
    private ?UnitOfMeasure $unit = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4, nullable: true)]
    private ?string $unitCost = null;

    #[ORM\Column(length: 20, enumType: LossReason::class, nullable: true)]
    private ?LossReason $reason = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $comment = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct() { $this->createdAt = new \DateTimeImmutable(); }

    public function getId(): ?int { return $this->id; }
    public function getIngredient(): ?Ingredient { return $this->ingredient; }
    public function setIngredient(?Ingredient $ingredient): static { $this->ingredient = $ingredient; return $this; }
    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): static { $this->user = $user; return $this; }
    public function getPurchaseItem(): ?PurchaseItem { return $this->purchaseItem; }
    public function setPurchaseItem(?PurchaseItem $purchaseItem): static { $this->purchaseItem = $purchaseItem; return $this; }
    public function getOrderItem(): ?OrderItem { return $this->orderItem; }
    public function setOrderItem(?OrderItem $orderItem): static { $this->orderItem = $orderItem; return $this; }
    public function getInventoryItem(): ?InventoryItem { return $this->inventoryItem; }
    public function setInventoryItem(?InventoryItem $inventoryItem): static { $this->inventoryItem = $inventoryItem; return $this; }
    public function getType(): ?StockMovementType { return $this->type; }
    public function setType(StockMovementType $type): static { $this->type = $type; return $this; }
    public function getQuantity(): string { return $this->quantity; }
    public function setQuantity(string $quantity): static { $this->quantity = $quantity; return $this; }
    public function getUnit(): ?UnitOfMeasure { return $this->unit; }
    public function setUnit(UnitOfMeasure $unit): static { $this->unit = $unit; return $this; }
    public function getUnitCost(): ?string { return $this->unitCost; }
    public function setUnitCost(?string $unitCost): static { $this->unitCost = $unitCost; return $this; }
    public function getReason(): ?LossReason { return $this->reason; }
    public function setReason(?LossReason $reason): static { $this->reason = $reason; return $this; }
    public function getComment(): ?string { return $this->comment; }
    public function setComment(?string $comment): static { $this->comment = $comment; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): static { $this->createdAt = $createdAt; return $this; }
}
