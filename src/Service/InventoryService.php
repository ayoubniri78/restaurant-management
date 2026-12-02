<?php

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\Inventory;
use App\Entity\InventoryItem;
use App\Entity\User;
use App\Enum\InventoryStatus;
use App\Repository\IngredientRepository;
use App\Repository\InventoryRepository;
use Doctrine\ORM\EntityManagerInterface;

class InventoryService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly IngredientRepository $ingredientRepository,
        private readonly InventoryRepository $inventoryRepository,
        private readonly InventoryWorkflow $inventoryWorkflow,
        private readonly StockService $stockService,
        private readonly UnitConverter $unitConverter,
    ) {
    }

    /**
     * Open an inventory and snapshot current stock as theoretical quantity for every active ingredient.
     */
    public function openInventory(User $user): Inventory
    {
        $inventory = new Inventory();
        $inventory->setCreatedBy($user);
        $inventory->setStatus(InventoryStatus::OPEN);

        foreach ($this->ingredientRepository->findBy(['active' => true]) as $ingredient) {
            $item = new InventoryItem();
            $item->setInventory($inventory);
            $item->setIngredient($ingredient);
            $item->setTheoreticalQty($ingredient->getCurrentStock());
            $inventory->getItems()->add($item);
        }

        $this->entityManager->persist($inventory);
        $this->entityManager->flush();

        return $inventory;
    }

    public function setCountedQty(InventoryItem $item, ?string $countedQty): void
    {
        $inventory = $item->getInventory();
        if ($inventory === null || !$this->inventoryWorkflow->isMutable($inventory->getStatus())) {
            throw new \RuntimeException('Cannot edit a validated inventory (BR-21).');
        }
        $item->setCountedQty($countedQty);
    }

    /**
     * Validate inventory (OPEN > VALIDATED): compute variance per counted item and create
     * a signed ADJUSTMENT movement for each non-zero variance. Single transaction. Immutable afterwards.
     */
    public function validateInventory(Inventory $inventory, User $user): void
    {
        if (!$this->inventoryWorkflow->isValidTransition($inventory->getStatus(), InventoryStatus::VALIDATED)) {
            throw new \RuntimeException('Only an OPEN inventory can be validated (BR-21).');
        }

        $this->entityManager->beginTransaction();
        try {
            foreach ($inventory->getItems() as $item) {
                $countedQty = $item->getCountedQty();
                if ($countedQty === null) {
                    continue; // uncounted line: no adjustment
                }

                $theoretical = $this->unitConverter->normalizeDecimal($item->getTheoreticalQty());
                $counted = $this->unitConverter->normalizeDecimal($countedQty);
                $variance = bcsub($counted, $theoretical, 8);
                $item->setVariance($this->unitConverter->formatDecimal($variance, 4));

                if (bccomp($variance, '0', 8) === 0) {
                    continue;
                }

                $ingredient = $item->getIngredient();
                $this->stockService->adjust($ingredient, $this->unitConverter->formatDecimal($variance, 4), $user, $item);
            }

            $inventory->setStatus(InventoryStatus::VALIDATED);
            $inventory->setValidatedAt(new \DateTimeImmutable());
            $this->entityManager->flush();
            $this->entityManager->commit();
        } catch (\Throwable $e) {
            $this->entityManager->rollback();
            throw $e;
        }
    }
}
