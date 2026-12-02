<?php

namespace App\Service;

use App\Entity\ExternalProduct;
use App\Entity\Ingredient;
use App\Enum\AllergenStatus;
use App\Exception\OpenFoodFactsException;
use App\Repository\ExternalProductRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Applies the manager's allergen input on an ingredient:
 * an optional Open Food Facts lookup and an optional manual override.
 *
 * The controller only renders the flash message returned by update().
 * A failed lookup never loses the manual allergens already typed.
 */
class IngredientAllergenManager
{
    public function __construct(
        private readonly OpenFoodFactsClient $client,
        private readonly ExternalProductRepository $externalProducts,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * @return array{type: string, message: string} flash level and French message
     */
    public function update(Ingredient $ingredient, ?string $barcode, ?string $manualAllergens, bool $noAllergens = false): array
    {
        $allergens = $this->parseManualAllergens($manualAllergens);

        if ($noAllergens && [] !== $allergens) {
            return [
                'type' => 'error',
                'message' => 'Indiquez soit une liste d\'allergènes, soit « aucun allergène connu », pas les deux.',
            ];
        }

        if ($noAllergens) {
            // Empty but non-null = explicit declaration, not missing data (BR-20).
            $ingredient->setManualAllergens([]);
        } elseif ([] !== $allergens) {
            $ingredient->setManualAllergens($allergens);
        } else {
            $ingredient->setManualAllergens(null);
        }

        $barcode = trim((string) $barcode);
        if ('' === $barcode) {
            $this->em->flush();

            return [
                'type' => 'success',
                'message' => 'Allergènes manuels enregistrés.',
            ];
        }

        try {
            $product = $this->client->lookup($barcode);
        } catch (\InvalidArgumentException) {
            $this->em->flush();

            return [
                'type' => 'error',
                'message' => 'Code-barres invalide : 8 à 14 chiffres attendus. Les allergènes manuels ont été enregistrés.',
            ];
        } catch (OpenFoodFactsException) {
            $this->em->flush();

            return [
                'type' => 'error',
                'message' => 'Open Food Facts est indisponible, réessayez plus tard. Les allergènes manuels ont été enregistrés.',
            ];
        }

        if (null === $product) {
            $this->em->flush();

            return [
                'type' => 'warning',
                'message' => 'Produit introuvable sur Open Food Facts. Les allergènes manuels ont été enregistrés.',
            ];
        }

        $ingredient->setExternalProduct($this->storeProduct($product));

        if (AllergenStatus::UNKNOWN === $product->getAllergenStatus()) {
            $this->em->flush();

            return [
                'type' => 'warning',
                'message' => 'Fiche produit récupérée, mais les allergènes sont inconnus. Complétez-les manuellement si besoin.',
            ];
        }

        $this->em->flush();

        return [
            'type' => 'success',
            'message' => 'Fiche Open Food Facts récupérée et allergènes enregistrés.',
        ];
    }

    /**
     * Splits, trims and de-duplicates a comma separated manual allergen list.
     * "none" is ignored: an empty list means UNKNOWN, never "no allergen" (BR-20).
     *
     * @return list<string>
     */
    public function parseManualAllergens(?string $raw): array
    {
        if (null === $raw) {
            return [];
        }

        $allergens = [];
        foreach (preg_split('/[,;\n]+/', $raw) ?: [] as $token) {
            $label = trim(preg_replace('/\s+/', ' ', $token) ?? $token);
            if ('' === $label) {
                continue;
            }
            if (in_array(mb_strtolower($label), ['none', 'aucun', 'aucune', 'aucun allergène'], true)) {
                continue;
            }
            $key = mb_strtolower($label);
            $allergens[$key] ??= mb_strtoupper(mb_substr($label, 0, 1)) . mb_substr($label, 1);
        }

        return array_values($allergens);
    }

    /**
     * Reuses an existing product sheet for the same barcode instead of
     * creating a duplicate (unique barcode) and refreshes its allergen data.
     */
    private function storeProduct(ExternalProduct $product): ExternalProduct
    {
        $existing = $this->externalProducts->findOneBy(['barcode' => $product->getBarcode()]);

        if (null === $existing) {
            $this->em->persist($product);

            return $product;
        }

        $existing
            ->setName($product->getName())
            ->setAllergens($product->getAllergens())
            ->setAllergenStatus($product->getAllergenStatus())
            ->setFetchedAt($product->getFetchedAt());

        return $existing;
    }
}
