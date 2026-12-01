<?php

namespace App\Service;

use App\Entity\Dish;

class CostCalculator
{
    private const MONEY_SCALE = 4;
    private const PERCENT_SCALE = 2;

    public function __construct(
        private readonly RecipeExpander $recipeExpander,
        private readonly UnitConverter $unitConverter,
    ) {
    }

    public function calculateCost(Dish $dish): string
    {
        $recipe = $this->recipeExpander->expandDish($dish);
        if ($recipe === []) {
            throw new \InvalidArgumentException('Dish must have a recipe before it can be sold (BR-01).');
        }

        $cost = '0';
        foreach ($recipe as $row) {
            $quantity = $this->unitConverter->normalizeDecimal($row['quantity']);
            $unitCost = $this->unitConverter->normalizeDecimal($row['ingredient']->getAvgUnitCost());
            $cost = bcadd($cost, bcmul($quantity, $unitCost, 8), 8);
        }

        return $this->unitConverter->formatDecimal($cost, self::MONEY_SCALE);
    }

    public function calculateGrossMargin(Dish $dish): string
    {
        $price = $this->unitConverter->normalizeDecimal($dish->getPrice());
        $margin = bcsub($price, $this->calculateCost($dish), 8);

        return $this->unitConverter->formatDecimal($margin, self::MONEY_SCALE);
    }

    public function calculateMarginPercent(Dish $dish): string
    {
        $price = $this->unitConverter->normalizeDecimal($dish->getPrice());
        if (bccomp($price, '0', 8) === 0) {
            throw new \InvalidArgumentException('Dish price must be strictly positive to compute a margin percentage.');
        }

        $margin = bcsub($price, $this->calculateCost($dish), 8);
        $percent = bcmul(bcdiv($margin, $price, 8), '100', 8);

        return $this->unitConverter->formatDecimal($percent, self::PERCENT_SCALE);
    }
}
