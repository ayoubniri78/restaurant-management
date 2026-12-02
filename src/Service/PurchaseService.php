<?php

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\Purchase;
use App\Entity\PurchaseItem;
use App\Entity\Supplier;
use App\Entity\User;
use App\Enum\PurchaseStatus;
use App\Repository\PurchaseRepository;
use Doctrine\ORM\EntityManagerInterface;

class PurchaseService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PurchaseRepository $purchaseRepository,
        private readonly PurchaseWorkflow $purchaseWorkflow,
        private readonly StockService $stockService,
        private readonly UnitConverter $unitConverter,
    ) {
    }

    public function createPurchase(Supplier $supplier, array $items, User $user): Purchase
    {
        $purchase = new Purchase();
        $purchase->setSupplier($supplier);
        $purchase->setCreatedBy($user);
        $purchase->setStatus(PurchaseStatus::ORDERED);
        $purchase->setOrderedAt(new \DateTimeImmutable());

        foreach ($items as $item) {
            $purchaseItem = new PurchaseItem();
            $purchaseItem->setPurchase($purchase);
            $purchaseItem->setIngredient($item['ingredient']);
            $purchaseItem->setQuantity($item['quantity']);
            $purchaseItem->setUnit($item['unit']);
            $purchaseItem->setUnitPrice($item['unitPrice']);
            $purchase->getItems()->add($purchaseItem);
        }

        $this->entityManager->persist($purchase);
        $this->entityManager->flush();

        return $purchase;
    }

    /**
     * BR-13/BR-21/BR-11: receive a purchase — creates PURCHASE movements, increases stock
     * and updates the weighted average cost. A received purchase is immutable afterwards.
     */
    public function receivePurchase(Purchase $purchase, User $user): void
    {
        if (!($this->purchaseWorkflow->isValidPurchaseTransition($purchase->getStatus(), PurchaseStatus::RECEIVED))) {
            throw new \RuntimeException('Purchase cannot be received from status ' . $purchase->getStatus()->value . ' (BR-21).');
        }

        $this->entityManager->beginTransaction();
        try {
            foreach ($purchase->getItems() as $purchaseItem) {
                $ingredient = $purchaseItem->getIngredient();
                $quantityInBase = $this->unitConverter->convert($purchaseItem->getQuantity(), $purchaseItem->getUnit(), $ingredient->getBaseUnit());
                $unitCost = $this->unitConverter->normalizeDecimal($purchaseItem->getUnitPrice());

                $stockBefore = $this->unitConverter->normalizeDecimal($ingredient->getCurrentStock());
                $costBefore = $this->unitConverter->normalizeDecimal($ingredient->getAvgUnitCost());
                $this->stockService->receive($ingredient, $quantityInBase, $user, $purchaseItem, $unitCost);
                $this->updateAverageCost($ingredient, $stockBefore, $costBefore, $quantityInBase, $unitCost);
            }

            $purchase->setStatus(PurchaseStatus::RECEIVED);
            $purchase->setReceivedAt(new \DateTimeImmutable());
            $this->entityManager->flush();
            $this->entityManager->commit();
        } catch (\Throwable $e) {
            $this->entityManager->rollback();
            throw $e;
        }
    }

    private function updateAverageCost(Ingredient $ingredient, string $stockBefore, string $costBefore, string $quantity, string $unitCost): void
    {
        $total = bcadd($stockBefore, $quantity, 8);
        if (bccomp($total, '0', 8) === 0) {
            $ingredient->setAvgUnitCost($unitCost);

            return;
        }

        $weightedCost = bcdiv(
            bcadd(bcmul($stockBefore, $costBefore, 8), bcmul($quantity, $unitCost, 8), 8),
            $total,
            8,
        );
        $ingredient->setAvgUnitCost($this->unitConverter->formatDecimal($weightedCost, 4));
    }
}
