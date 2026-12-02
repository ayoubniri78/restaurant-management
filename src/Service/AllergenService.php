<?php

namespace App\Service;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\Preparation;
use App\Entity\RecipeItem;
use App\Enum\AllergenStatus;

/**
 * Computes the effective allergens of an ingredient and of a dish (BR-20).
 *
 * Effective ingredient allergens = Open Food Facts tags union the manager's
 * manual override. A dish is the union of all its components, recursively
 * through preparations. Any component without allergen data makes the dish
 * incomplete; it never means "no allergen".
 */
class AllergenService
{
    /**
     * @return array{allergens: list<string>, status: AllergenStatus}
     */
    public function ingredientAllergens(Ingredient $ingredient): array
    {
        $tags = [];

        $externalProduct = $ingredient->getExternalProduct();
        if (null !== $externalProduct && AllergenStatus::KNOWN === $externalProduct->getAllergenStatus()) {
            $tags = array_merge($tags, $externalProduct->getAllergens() ?? []);
        }

        $manualAllergens = $ingredient->getManualAllergens();
        if (null !== $manualAllergens) {
            // A manual declaration is data, even when empty: the manager
            // explicitly states that no allergen is known for this ingredient.
            $tags = array_merge($tags, $manualAllergens);

            return [
                'allergens' => $this->normalize($tags),
                'status' => AllergenStatus::KNOWN,
            ];
        }

        $allergens = $this->normalize($tags);

        return [
            'allergens' => $allergens,
            'status' => [] === $allergens ? AllergenStatus::UNKNOWN : AllergenStatus::KNOWN,
        ];
    }

    /**
     * @return array{allergens: list<string>, incomplete: bool, unknownComponents: list<string>}
     */
    public function dishAllergens(Dish $dish): array
    {
        if ($dish->getRecipeItems()->isEmpty()) {
            return [
                'allergens' => [],
                'incomplete' => true,
                'unknownComponents' => [],
            ];
        }

        $allergens = [];
        $unknownComponents = [];
        $this->collectFromRecipeItems($dish->getRecipeItems(), $allergens, $unknownComponents, []);

        return [
            'allergens' => $this->normalize($allergens),
            'incomplete' => [] !== $unknownComponents,
            'unknownComponents' => array_values(array_unique($unknownComponents)),
        ];
    }

    /**
     * @param iterable<RecipeItem> $recipeItems
     * @param list<string> $allergens
     * @param list<string> $unknownComponents
     * @param array<int, true> $path
     */
    private function collectFromRecipeItems(
        iterable $recipeItems,
        array &$allergens,
        array &$unknownComponents,
        array $path,
    ): void {
        foreach ($recipeItems as $recipeItem) {
            $ingredient = $recipeItem->getIngredient();
            if (null !== $ingredient) {
                $report = $this->ingredientAllergens($ingredient);
                $allergens = array_merge($allergens, $report['allergens']);
                if (AllergenStatus::UNKNOWN === $report['status']) {
                    $unknownComponents[] = $ingredient->getName() ?? 'Ingrédient sans nom';
                }
                continue;
            }

            $preparation = $recipeItem->getSubPreparation();
            if (null === $preparation) {
                $unknownComponents[] = 'Composant sans ingrédient';
                continue;
            }

            $node = $preparation->getId() ?? spl_object_id($preparation);
            if (isset($path[$node]) || $preparation->getRecipeItems()->isEmpty()) {
                $unknownComponents[] = $preparation->getName() ?? 'Préparation sans nom';
                continue;
            }

            $path[$node] = true;
            $this->collectFromRecipeItems($preparation->getRecipeItems(), $allergens, $unknownComponents, $path);
        }
    }

    /**
     * @param array<int, mixed> $tags
     *
     * @return list<string>
     */
    private function normalize(array $tags): array
    {
        $normalized = [];

        foreach ($tags as $tag) {
            if (!is_string($tag)) {
                continue;
            }

            $label = trim($tag);
            if ('' === $label) {
                continue;
            }

            $label = preg_replace('/^[a-z]{2}:/i', '', $label) ?? $label;
            $label = str_replace(['_', '-'], ' ', $label);
            $label = trim(preg_replace('/\s+/', ' ', $label) ?? $label);
            if ('' === $label) {
                continue;
            }

            $key = mb_strtolower($label);
            if (in_array($key, ['none', 'no allergens'], true)) {
                continue;
            }

            $normalized[$key] ??= ucfirst($label);
        }

        return array_values($normalized);
    }
}
