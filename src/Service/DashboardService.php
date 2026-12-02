<?php

namespace App\Service;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Enum\LossReason;
use App\Enum\OrderItemStatus;
use App\Enum\OrderStatus;
use App\Enum\StockMovementType;
use App\Repository\DishRepository;
use App\Repository\IngredientRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * PRD 7.4 + Level 3 dashboard. Aggregate queries; no N+1. No Out-of-Scope features.
 */
class DashboardService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly DishRepository $dishRepository,
        private readonly IngredientRepository $ingredientRepository,
        private readonly CostCalculator $costCalculator,
    ) {
    }

    /** @return array<string, mixed> */
    public function build(): array
    {
        return [
            'totalOrders' => $this->totalOrders(),
            'totalSales' => $this->totalSales(),
            'bestSellingDishes' => $this->bestSellingDishes(),
            'marginPerDish' => $this->marginPerDish(),
            'stockLevels' => $this->stockLevels(),
            'lowStockIngredients' => $this->lowStockIngredients(),
            'suggestedPurchases' => $this->suggestedPurchases(),
            'lossesByReason' => $this->lossesByReason(),
            'inventoryDiscrepancies' => $this->inventoryDiscrepancies(),
        ];
    }

    public function totalOrders(): int
    {
        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(o.id)')
            ->from('App\\Entity\\CustomerOrder', 'o')
            ->where('o.status != :cancelled')
            ->setParameter('cancelled', OrderStatus::CANCELLED->value)
            ->getQuery()->getSingleScalarResult();
    }

    public function totalSales(): string
    {
        $sum = $this->entityManager->createQueryBuilder()
            ->select('SUM(i.priceSnapshot * i.quantity)')
            ->from('App\\Entity\\OrderItem', 'i')
            ->join('i.order', 'o')
            ->where('i.status != :cancelledItem')
            ->andWhere('o.status != :cancelledOrder')
            ->setParameter('cancelledItem', OrderItemStatus::CANCELLED->value)
            ->setParameter('cancelledOrder', OrderStatus::CANCELLED->value)
            ->getQuery()->getSingleScalarResult();

        return $this->norm((string) ($sum ?? '0'));
    }

    /** @return list<array{name: string, quantity: int}> */
    public function bestSellingDishes(int $limit = 10): array
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select('d.name AS name, SUM(i.quantity) AS qty')
            ->from('App\\Entity\\OrderItem', 'i')
            ->join('i.dish', 'd')
            ->join('i.order', 'o')
            ->where('i.status != :cancelledItem')
            ->andWhere('o.status != :cancelledOrder')
            ->setParameter('cancelledItem', OrderItemStatus::CANCELLED->value)
            ->setParameter('cancelledOrder', OrderStatus::CANCELLED->value)
            ->groupBy('d.id', 'd.name')
            ->orderBy('qty', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()->getArrayResult();

        $out = [];
        foreach ($rows as $row) {
            $out[] = ['name' => (string) $row['name'], 'quantity' => (int) $row['qty']];
        }

        return $out;
    }

    /** @return list<array{name: string, price: string, cost: string, margin: string, marginPercent: string}> */
    public function marginPerDish(): array
    {
        $out = [];
        /** @var Dish $dish */
        foreach ($this->dishRepository->findBy(['active' => true], ['name' => 'ASC']) as $dish) {
            try {
                $margin = $this->costCalculator->calculateGrossMargin($dish);
                $marginPercent = $this->costCalculator->calculateMarginPercent($dish);
                $cost = $this->costCalculator->calculateCost($dish);
            } catch (\Throwable) {
                continue; // no recipe (BR-01) -> not saleable
            }
            $out[] = [
                'name' => $dish->getName(),
                'price' => $dish->getPrice(),
                'cost' => $cost,
                'margin' => $margin,
                'marginPercent' => $marginPercent,
            ];
        }

        return $out;
    }

    /** @return list<Ingredient> */
    public function stockLevels(): array
    {
        return $this->ingredientRepository->findBy(['active' => true], ['name' => 'ASC']);
    }

    /** @return list<Ingredient> */
    public function lowStockIngredients(): array
    {
        /** @var list<Ingredient> $all */
        $all = $this->ingredientRepository->findBy(['active' => true], ['name' => 'ASC']);

        return array_values(array_filter(
            $all,
            static fn (Ingredient $i): bool => bccomp($i->getCurrentStock(), $i->getMinStock(), 8) < 0
                || bccomp($i->getCurrentStock(), $i->getMinStock(), 8) === 0,
        ));
    }

    /** @return list<array{name: string, currentStock: string, minStock: string, suggestedQty: string}> */
    public function suggestedPurchases(): array
    {
        $out = [];
        foreach ($this->lowStockIngredients() as $i) {
            $suggested = bcsub($i->getMinStock(), $i->getCurrentStock(), 8);
            if (bccomp($suggested, '0', 8) <= 0) {
                $suggested = '0';
            }
            $out[] = [
                'name' => $i->getName(),
                'currentStock' => $i->getCurrentStock(),
                'minStock' => $i->getMinStock(),
                'suggestedQty' => $this->norm($suggested),
            ];
        }

        return $out;
    }

    /** @return list<array{reason: string, quantity: string}> */
    public function lossesByReason(): array
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select('m.reason AS reason, SUM(m.quantity) AS qty')
            ->from('App\\Entity\\StockMovement', 'm')
            ->where('m.type = :type')
            ->setParameter('type', StockMovementType::LOSS->value)
            ->groupBy('m.reason')
            ->orderBy('qty', 'DESC')
            ->getQuery()->getArrayResult();

        $out = [];
        foreach ($rows as $row) {
            $reason = $row['reason'] ?? null;
            if ($reason instanceof LossReason) {
                $reason = $reason->value;
            }
            $out[] = [
                'reason' => is_string($reason) && $reason !== '' ? $reason : 'N/A',
                'quantity' => $this->norm((string) ($row['qty'] ?? '0')),
            ];
        }

        return $out;
    }

    /** @return list<array{ingredient: string, theoreticalQty: string, countedQty: string, variance: string}> */
    public function inventoryDiscrepancies(): array
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select('ii.variance AS variance, ii.theoreticalQty AS theoreticalQty, ii.countedQty AS countedQty, ing.name AS ingredient')
            ->from('App\\Entity\\InventoryItem', 'ii')
            ->join('ii.ingredient', 'ing')
            ->where('ii.variance IS NOT NULL')
            ->andWhere('ii.variance != 0')
            ->orderBy('ii.id', 'DESC')
            ->getQuery()->getArrayResult();

        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'ingredient' => (string) $row['ingredient'],
                'theoreticalQty' => $this->norm((string) $row['theoreticalQty']),
                'countedQty' => $this->norm((string) ($row['countedQty'] ?? '0')),
                'variance' => $this->norm((string) $row['variance']),
            ];
        }

        return $out;
    }

    private function norm(string $v): string
    {
        // normalize numeric string
        if ($v === '') {
            return '0';
        }
        $neg = str_starts_with($v, '-');
        $v = ltrim($v, '-');
        if (!str_contains($v, '.')) {
            $v .= '.0';
        }
        [$i, $f] = explode('.', $v, 2);
        $i = ltrim($i, '0');
        $i = $i === '' ? '0' : $i;
        $f = rtrim($f, '0');

        return ($neg && !($i === '0' && $f === '') ? '-' : '') . $i . ($f !== '' ? '.' . $f : '');
    }
}
