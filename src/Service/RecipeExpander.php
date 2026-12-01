<?php

namespace App\Service;

use App\Entity\Dish;
use App\Entity\Preparation;
use App\Entity\RecipeItem;
use App\Enum\UnitOfMeasure;

class RecipeExpander
{
    public function __construct(private readonly UnitConverter $unitConverter)
    {
    }

    /**
     * Expand a dish recipe into base-unit ingredient quantities.
     * @return array<int, array{ingredient: \App\Entity\Ingredient, quantity: string, unit: UnitOfMeasure}>
     */
    public function expandDish(Dish $dish, string $multiplier = '1'): array
    {
        $result = [];
        foreach ($dish->getRecipeItems() as $item) {
            $this->expandRecipeItem($item, $multiplier, $result, ['dish:' . ($dish->getId() ?? spl_object_id($dish))]);
        }
        return $this->formatResult($result);
    }

    /**
     * @return array<int, array{ingredient: \App\Entity\Ingredient, quantity: string, unit: UnitOfMeasure}>
     */
    public function expandPreparation(Preparation $preparation, string $multiplier = '1'): array
    {
        $result = [];
        $this->expandPreparationInternal($preparation, $multiplier, $result, []);
        return $this->formatResult($result);
    }

    /**
     * @param array<int, array{ingredient: \App\Entity\Ingredient, quantity: string, unit: UnitOfMeasure}> $result
     * @param list<string> $path
     */
    private function expandRecipeItem(RecipeItem $item, string $multiplier, array &$result, array $path): void
    {
        $this->assertValidRecipeItem($item);
        $itemQty = bcmul($this->unitConverter->normalizeDecimal($item->getQuantity()), $multiplier, 8);

        if ($item->getIngredient() !== null) {
            $ingredient = $item->getIngredient();
            $unit = $item->getUnit();
            $baseUnit = $ingredient->getBaseUnit();
            if ($unit === null || $baseUnit === null) {
                throw new \InvalidArgumentException('Recipe item ingredient/unit/baseUnit must be set.');
            }
            $qtyInBase = $this->unitConverter->convert($itemQty, $unit, $baseUnit);
            $key = $ingredient->getId() ?? spl_object_id($ingredient);
            if (!isset($result[$key])) {
                $result[$key] = ['ingredient' => $ingredient, 'quantity' => $qtyInBase, 'unit' => $baseUnit];
            } else {
                $result[$key]['quantity'] = bcadd($result[$key]['quantity'], $qtyInBase, 8);
            }
            return;
        }

        $sub = $item->getSubPreparation();
        if ($sub === null) {
            throw new \InvalidArgumentException('RecipeItem must have ingredient or sub-preparation.');
        }
        $unit = $item->getUnit();
        $yieldUnit = $sub->getYieldUnit();
        if ($unit === null || $yieldUnit === null) {
            throw new \InvalidArgumentException('Sub-preparation unit/yieldUnit must be set.');
        }
        $yieldQty = $this->unitConverter->normalizeDecimal($sub->getYieldQuantity());
        if (bccomp($yieldQty, '0', 8) <= 0) {
            throw new \InvalidArgumentException(sprintf('Preparation "%s" yield must be positive.', $sub->getName() ?? '?'));
        }
        $usedInYieldUnit = $this->unitConverter->convert($itemQty, $unit, $yieldUnit);
        $subMultiplier = bcmul($multiplier, bcdiv($usedInYieldUnit, $yieldQty, 12), 12);
        $this->expandPreparationInternal($sub, $subMultiplier, $result, $path);
    }

    /**
     * @param array<int, array{ingredient: \App\Entity\Ingredient, quantity: string, unit: UnitOfMeasure}> $result
     * @param list<string> $path
     */
    private function expandPreparationInternal(Preparation $preparation, string $multiplier, array &$result, array $path): void
    {
        $node = 'prep:' . ($preparation->getId() ?? spl_object_id($preparation));
        if (in_array($node, $path, true)) {
            $cycle = array_merge($path, [$node]);
            throw new \DomainException('Preparation cycle detected (BR-15): ' . implode(' -> ', $cycle));
        }
        $path[] = $node;
        foreach ($preparation->getRecipeItems() as $item) {
            $this->expandRecipeItem($item, $multiplier, $result, $path);
        }
    }

    public function assertValidRecipeItem(RecipeItem $item): void
    {
        if (!$item->isOwnerXorValid()) {
            throw new \InvalidArgumentException('RecipeItem must have exactly one owner (dish or preparation).');
        }
        if (!$item->isComponentXorValid()) {
            throw new \InvalidArgumentException('RecipeItem must have exactly one component (ingredient or sub-preparation).');
        }
        $qty = $this->unitConverter->normalizeDecimal($item->getQuantity());
        if (bccomp($qty, '0', 8) <= 0) {
            throw new \InvalidArgumentException('RecipeItem quantity must be strictly positive (BR-02).');
        }

        $unit = $item->getUnit();
        if ($unit === null) {
            throw new \InvalidArgumentException('RecipeItem unit is required.');
        }
        if ($item->getIngredient() !== null) {
            $base = $item->getIngredient()->getBaseUnit();
            if ($base !== null && !$unit->isCompatibleWith($base)) {
                throw new \InvalidArgumentException('RecipeItem unit incompatible with ingredient base unit (BR-03).');
            }
        }
        if ($item->getSubPreparation() !== null) {
            $yieldUnit = $item->getSubPreparation()->getYieldUnit();
            if ($yieldUnit !== null && !$unit->isCompatibleWith($yieldUnit)) {
                throw new \InvalidArgumentException('RecipeItem unit incompatible with sub-preparation yield unit (BR-03).');
            }
        }
    }

    /**
     * @param array<int, array{ingredient: \App\Entity\Ingredient, quantity: string, unit: UnitOfMeasure}> $result
     * @return array<int, array{ingredient: \App\Entity\Ingredient, quantity: string, unit: UnitOfMeasure}>
     */
    private function formatResult(array $result): array
    {
        foreach ($result as &$row) {
            $row['quantity'] = $this->unitConverter->formatDecimal($row['quantity']);
        }
        return array_values($result);
    }
}
