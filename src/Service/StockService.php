<?php

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\InventoryItem;
use App\Entity\OrderItem;
use App\Entity\PurchaseItem;
use App\Entity\StockMovement;
use App\Entity\User;
use App\Enum\LossReason;
use App\Enum\StockMovementType;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class StockService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UnitConverter $unitConverter,
    ) {
    }

    public function consume(Ingredient $ingredient, string $quantity, ?User $user, ?OrderItem $orderItem = null): StockMovement
    {
        $this->entityManager->beginTransaction();
        try {
            $movement = $this->apply($ingredient, $quantity, StockMovementType::CONSUMPTION, $user, $orderItem);
            $this->entityManager->commit();

            return $movement;
        } catch (\Throwable $e) {
            $this->entityManager->rollback();
            throw $e;
        }
    }

    /**
     * Consume several ingredients for one order item inside a single transaction.
     *
     * @param array<int, array{ingredient: Ingredient, quantity: string}> $requirements
     * @return array<int, StockMovement>
     */
    public function consumeForOrder(?OrderItem $orderItem, array $requirements, ?User $user): array
    {
        $this->entityManager->beginTransaction();
        try {
            $movements = [];
            foreach ($requirements as $requirement) {
                $movements[] = $this->apply($requirement['ingredient'], $requirement['quantity'], StockMovementType::CONSUMPTION, $user, $orderItem);
            }
            $this->entityManager->commit();

            return $movements;
        } catch (\Throwable $e) {
            $this->entityManager->rollback();
            throw $e;
        }
    }

    /**
     * PURCHASE movement. Caller owns the transaction (see PurchaseService::receivePurchase)
     * so stock change + purchase status are atomic (BR-13, BR-21).
     */
    public function receive(Ingredient $ingredient, string $quantity, ?User $user, ?PurchaseItem $purchaseItem, string $unitCost): StockMovement
    {
        return $this->apply($ingredient, $quantity, StockMovementType::PURCHASE, $user, null, null, null, $unitCost, $purchaseItem);
    }

    /**
     * ADJUSTMENT movement with signed quantity (+/- base unit). Caller owns the transaction
     * (see InventoryService::validateInventory). BR-10/BR-21 traceability via inventoryItem.
     */
    public function adjust(Ingredient $ingredient, string $signedQuantity, ?User $user, ?InventoryItem $inventoryItem): StockMovement
    {
        return $this->apply($ingredient, $signedQuantity, StockMovementType::ADJUSTMENT, $user, null, null, null, null, null, $inventoryItem);
    }

    /**
     * LOSS movement: strictly positive quantity, mandatory reason + responsible user, optional comment.
     * Single transaction. Kitchen role restriction (KITCHEN_ERROR only) is enforced at security level.
     */
    public function recordLoss(Ingredient $ingredient, string $quantity, LossReason $reason, ?User $user, ?string $comment = null, ?OrderItem $orderItem = null): StockMovement
    {
        if (!$this->unitConverter->isPositive($quantity)) {
            throw new \InvalidArgumentException('Loss quantity must be strictly positive (BR-02).');
        }

        $this->entityManager->beginTransaction();
        try {
            $movement = $this->apply($ingredient, $quantity, StockMovementType::LOSS, $user, $orderItem, $reason, $comment);
            $this->entityManager->commit();

            return $movement;
        } catch (\Throwable $e) {
            $this->entityManager->rollback();
            throw $e;
        }
    }

    private function apply(
        Ingredient $ingredient,
        string $quantity,
        StockMovementType $type,
        ?User $user,
        ?OrderItem $orderItem,
        ?LossReason $reason = null,
        ?string $comment = null,
        ?string $unitCost = null,
        ?PurchaseItem $purchaseItem = null,
        ?InventoryItem $inventoryItem = null,
    ): StockMovement {
        $normalizedQuantity = $this->unitConverter->normalizeDecimal($quantity);
        $isDecreasing = StockMovementType::CONSUMPTION === $type || StockMovementType::LOSS === $type;

        $this->entityManager->lock($ingredient, LockMode::PESSIMISTIC_WRITE);

        $currentStock = $this->unitConverter->normalizeDecimal($ingredient->getCurrentStock());
        $newStock = $isDecreasing ? bcsub($currentStock, $normalizedQuantity, 8) : bcadd($currentStock, $normalizedQuantity, 8);
        $signedQuantity = $isDecreasing ? '-' . $normalizedQuantity : $normalizedQuantity;

        // BR-08: stock can never go negative.
        if (bccomp($newStock, '0', 8) < 0) {
            throw new \RuntimeException('Stock cannot go negative (BR-08).');
        }

        $movement = new StockMovement();
        $movement->setIngredient($ingredient);
        $movement->setUser($user);
        $movement->setOrderItem($orderItem);
        $movement->setPurchaseItem($purchaseItem);
        $movement->setInventoryItem($inventoryItem);
        $movement->setType($type);
        $movement->setQuantity($this->unitConverter->formatDecimal($signedQuantity, 4));
        $movement->setUnit($ingredient->getBaseUnit());
        $movement->setUnitCost($unitCost ?? $ingredient->getAvgUnitCost());
        $movement->setReason($reason);
        $movement->setComment($comment);

        $ingredient->setCurrentStock($this->unitConverter->formatDecimal($newStock, 4));

        $this->entityManager->persist($movement);
        $this->entityManager->flush();

        return $movement;
    }
}
