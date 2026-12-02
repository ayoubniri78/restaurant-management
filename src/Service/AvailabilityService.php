<?php

namespace App\Service;

use App\Entity\Dish;

class AvailabilityService
{
    public function __construct(
        private readonly RecipeExpander $recipeExpander,
        private readonly UnitConverter $unitConverter,
    ) {
    }

    public function isDishAvailable(Dish $dish, array $committedQuantities): bool
    {
        $requirements = $this->recipeExpander->expandDish($dish);
        if ($requirements === []) {
            throw new \InvalidArgumentException('Dish must have a recipe before it can be sold (BR-01).');
        }

        foreach ($requirements as $requirement) {
            $ingredient = $requirement['ingredient'];
            $required = $this->unitConverter->normalizeDecimal($requirement['quantity']);
            $available = bcsub(
                $this->unitConverter->normalizeDecimal($ingredient->getCurrentStock()),
                $this->unitConverter->normalizeDecimal($committedQuantities[$ingredient->getName() ?? ''] ?? '0'),
                8,
            );

            if (bccomp($required, $available, 8) > 0) {
                return false;
            }
        }

        return true;
    }
}
