<?php

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\OrderItem;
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
        return $this->apply($ingredient, $quantity, StockMovementType::CONSUMPTION, $user, $orderItem);
    }

    private function apply(
        Ingredient $ingredient,
        string $quantity,
        StockMovementType $type,
        ?User $user,
        ?OrderItem $orderItem,
        ?LossReason $reason = null,
        ?string $comment = null,
    ): StockMovement {
        $normalizedQuantity = $this->unitConverter->normalizeDecimal($quantity);
        $isDecreasing = StockMovementType::CONSUMPTION === $type || StockMovementType::LOSS === $type;

        $this->entityManager->beginTransaction();
        try {
            $this->entityManager->lock($ingredient, LockMode::PESSIMISTIC_WRITE);

            $currentStock = $this->unitConverter->normalizeDecimal($ingredient->getCurrentStock());
            if ($isDecreasing && bccomp($normalizedQuantity, $currentStock, 8) > 0) {
                throw new \RuntimeException('Stock cannot go negative (BR-08).');
            }

            $newStock = $isDecreasing ? bcsub($currentStock, $normalizedQuantity, 8) : bcadd($currentStock, $normalizedQuantity, 8);
            $signedQuantity = $isDecreasing ? '-' . $normalizedQuantity : $normalizedQuantity;

            $movement = new StockMovement();
            $movement->setIngredient($ingredient);
            $movement->setUser($user);
            $movement->setOrderItem($orderItem);
            $movement->setType($type);
            $movement->setQuantity($this->unitConverter->formatDecimal($signedQuantity, 4));
            $movement->setUnit($ingredient->getBaseUnit());
            $movement->setUnitCost($ingredient->getAvgUnitCost());
            $movement->setReason($reason);
            $movement->setComment($comment);

            $ingredient->setCurrentStock($this->unitConverter->formatDecimal($newStock, 4));

            $this->entityManager->persist($movement);
            $this->entityManager->flush();
            $this->entityManager->commit();

            return $movement;
        } catch (\Throwable $e) {
            $this->entityManager->rollback();
            throw $e;
        }
    }
}
