<?php

namespace App\Service;

use App\Entity\ExternalProduct;
use App\Enum\AllergenStatus;
use App\Exception\OpenFoodFactsException;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Reads a product sheet from Open Food Facts by barcode.
 *
 * The client keeps the raw allergen tags in ExternalProduct.allergens and only
 * decides whether the data is known. Missing or empty allergen data always
 * produces AllergenStatus::UNKNOWN, never an implicit "no allergen" (BR-20).
 */
class OpenFoodFactsClient
{
    private const API_PATH = '/api/v2/product/%s.json';
    private const FIELDS = 'code,product_name,product_name_fr,allergens,allergens_tags';
    private const USER_AGENT = 'RestaurantManagement/1.0 (PFE EMC)';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $baseUrl,
        private readonly float $timeout = 5.0,
    ) {
    }

    /**
     * @return ExternalProduct|null null when Open Food Facts does not know the barcode
     *
     * @throws OpenFoodFactsException when the API is unreachable or inconsistent
     * @throws \InvalidArgumentException when the barcode is not 8 to 14 digits
     */
    public function lookup(string $barcode): ?ExternalProduct
    {
        $barcode = trim($barcode);
        if (1 !== preg_match('/^\d{8,14}$/', $barcode)) {
            throw new \InvalidArgumentException('Barcode must contain 8 to 14 digits.');
        }

        $url = rtrim($this->baseUrl, '/') . sprintf(self::API_PATH, $barcode);

        try {
            $response = $this->httpClient->request('GET', $url, [
                'timeout' => $this->timeout,
                'headers' => [
                    'Accept' => 'application/json',
                    'User-Agent' => self::USER_AGENT,
                ],
                'query' => ['fields' => self::FIELDS],
            ]);

            $statusCode = $response->getStatusCode();
        } catch (TransportExceptionInterface $e) {
            throw new OpenFoodFactsException('Open Food Facts is unreachable.', 0, $e);
        }

        if (404 === $statusCode) {
            return null;
        }
        if ($statusCode >= 400) {
            throw new OpenFoodFactsException(sprintf('Open Food Facts returned HTTP %d.', $statusCode));
        }

        try {
            $payload = $response->toArray(false);
        } catch (TransportExceptionInterface $e) {
            throw new OpenFoodFactsException('Open Food Facts is unreachable.', 0, $e);
        } catch (\JsonException $e) {
            throw new OpenFoodFactsException('Open Food Facts returned an invalid response.', 0, $e);
        }

        if (1 !== ($payload['status'] ?? 0) || !is_array($payload['product'] ?? null)) {
            return null;
        }

        $product = $payload['product'];
        $allergens = $this->extractAllergens($product);
        $name = $this->firstNonEmptyString($product['product_name_fr'] ?? null)
            ?? $this->firstNonEmptyString($product['product_name'] ?? null);

        return (new ExternalProduct())
            ->setBarcode($barcode)
            ->setName($name)
            ->setAllergens([] === $allergens ? null : $allergens)
            ->setAllergenStatus([] === $allergens ? AllergenStatus::UNKNOWN : AllergenStatus::KNOWN)
            ->setFetchedAt(new \DateTimeImmutable());
    }

    /**
     * @param array<string, mixed> $product
     *
     * @return list<string>
     */
    private function extractAllergens(array $product): array
    {
        $rawTags = $product['allergens_tags'] ?? null;
        if (is_array($rawTags)) {
            $tags = $this->cleanTags($rawTags);
            if ([] !== $tags) {
                return $tags;
            }
        }

        $raw = $product['allergens'] ?? null;
        if (is_string($raw)) {
            return $this->cleanTags(explode(',', $raw));
        }

        return [];
    }

    /**
     * @param array<int, mixed> $rawTags
     *
     * @return list<string>
     */
    private function cleanTags(array $rawTags): array
    {
        $tags = [];
        foreach ($rawTags as $rawTag) {
            if (!is_string($rawTag)) {
                continue;
            }
            $tag = trim($rawTag);
            if ('' === $tag || in_array(mb_strtolower($tag), ['en:none', 'none'], true)) {
                continue;
            }
            if (!in_array($tag, $tags, true)) {
                $tags[] = $tag;
            }
        }

        return $tags;
    }

    private function firstNonEmptyString(mixed $value): ?string
    {
        return is_string($value) && '' !== trim($value) ? trim($value) : null;
    }
}
