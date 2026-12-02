<?php

namespace App\Tests\Unit;

use App\Enum\AllergenStatus;
use App\Exception\OpenFoodFactsException;
use App\Service\OpenFoodFactsClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class OpenFoodFactsClientTest extends TestCase
{
    private function client(MockHttpClient $httpClient, float $timeout = 2.0): OpenFoodFactsClient
    {
        return new OpenFoodFactsClient($httpClient, 'https://off.test', $timeout);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function jsonResponse(array $payload, int $status = 200): MockResponse
    {
        return new MockResponse(json_encode($payload, JSON_THROW_ON_ERROR), ['http_code' => $status]);
    }

    public function testLookupReturnsKnownProductWithRawAllergenTags(): void
    {
        $httpClient = new MockHttpClient($this->jsonResponse([
            'status' => 1,
            'product' => [
                'code' => '3017620422003',
                'product_name' => 'Nutella',
                'product_name_fr' => 'Nutella',
                'allergens_tags' => ['en:milk', 'en:nuts', 'en:soybeans'],
                'allergens' => 'milk, nuts, soybeans',
            ],
        ]));

        $product = $this->client($httpClient)->lookup('3017620422003');

        self::assertNotNull($product);
        self::assertSame('3017620422003', $product->getBarcode());
        self::assertSame('Nutella', $product->getName());
        self::assertSame(['en:milk', 'en:nuts', 'en:soybeans'], $product->getAllergens());
        self::assertSame(AllergenStatus::KNOWN, $product->getAllergenStatus());
        self::assertNotNull($product->getFetchedAt());
    }

    public function testLookupPrefersFrenchNameAndFallsBackToGenericName(): void
    {
        $httpClient = new MockHttpClient([
            $this->jsonResponse([
                'status' => 1,
                'product' => [
                    'product_name' => 'Milk chocolate',
                    'product_name_fr' => 'Chocolat au lait',
                    'allergens_tags' => ['en:milk'],
                ],
            ]),
            $this->jsonResponse([
                'status' => 1,
                'product' => [
                    'product_name' => 'Milk chocolate',
                    'product_name_fr' => '',
                    'allergens_tags' => ['en:milk'],
                ],
            ]),
        ]);

        $client = $this->client($httpClient);

        self::assertSame('Chocolat au lait', $client->lookup('3017620422003')?->getName());
        self::assertSame('Milk chocolate', $client->lookup('3017620422003')?->getName());
    }

    public function testLookupSendsFieldsTimeoutAndUserAgent(): void
    {
        $httpClient = new MockHttpClient(function (string $method, string $url, array $options): MockResponse {
            self::assertSame('GET', $method);
            self::assertStringContainsString('https://off.test/api/v2/product/3017620422003.json', $url);
            self::assertStringContainsString('fields=', $url);
            self::assertSame(2.0, $options['timeout']);
            self::assertContains('Accept: application/json', $options['headers']);
            self::assertContains('User-Agent: RestaurantManagement/1.0 (PFE EMC)', $options['headers']);

            return $this->jsonResponse([
                'status' => 1,
                'product' => ['product_name' => 'Test', 'allergens_tags' => ['en:milk']],
            ]);
        });

        self::assertNotNull($this->client($httpClient)->lookup('3017620422003'));
    }

    public function testLookupParsesAllergensStringWhenTagsAreMissing(): void
    {
        $httpClient = new MockHttpClient($this->jsonResponse([
            'status' => 1,
            'product' => [
                'product_name' => 'Test',
                'allergens' => 'milk, nuts, milk',
            ],
        ]));

        $product = $this->client($httpClient)->lookup('3017620422003');

        self::assertNotNull($product);
        self::assertSame(['milk', 'nuts'], $product->getAllergens());
        self::assertSame(AllergenStatus::KNOWN, $product->getAllergenStatus());
    }

    public function testLookupWithoutAllergenDataReturnsUnknown(): void
    {
        $httpClient = new MockHttpClient($this->jsonResponse([
            'status' => 1,
            'product' => [
                'product_name' => 'Test',
                'allergens_tags' => [],
                'allergens' => '',
            ],
        ]));

        $product = $this->client($httpClient)->lookup('3017620422003');

        self::assertNotNull($product);
        self::assertNull($product->getAllergens());
        self::assertSame(AllergenStatus::UNKNOWN, $product->getAllergenStatus());
    }

    public function testLookupTreatsNoneTagAsUnknown(): void
    {
        $httpClient = new MockHttpClient($this->jsonResponse([
            'status' => 1,
            'product' => [
                'product_name' => 'Test',
                'allergens_tags' => ['en:none'],
            ],
        ]));

        $product = $this->client($httpClient)->lookup('3017620422003');

        self::assertNotNull($product);
        self::assertNull($product->getAllergens());
        self::assertSame(AllergenStatus::UNKNOWN, $product->getAllergenStatus());
    }

    public function testLookupReturnsNullWhenProductIsNotFoundByStatus(): void
    {
        $httpClient = new MockHttpClient($this->jsonResponse([
            'status' => 0,
            'status_verbose' => 'product not found',
        ]));

        self::assertNull($this->client($httpClient)->lookup('00000000'));
    }

    public function testLookupReturnsNullOnHttp404(): void
    {
        $httpClient = new MockHttpClient(new MockResponse('', ['http_code' => 404]));

        self::assertNull($this->client($httpClient)->lookup('00000000'));
    }

    public function testLookupThrowsOnServerError(): void
    {
        $httpClient = new MockHttpClient(new MockResponse('error', ['http_code' => 500]));

        $this->expectException(OpenFoodFactsException::class);
        $this->expectExceptionMessage('HTTP 500');

        $this->client($httpClient)->lookup('3017620422003');
    }

    public function testLookupThrowsOnTransportError(): void
    {
        $body = (static function () {
            yield new TransportException('timeout');
        })();
        $httpClient = new MockHttpClient(new MockResponse($body));

        $this->expectException(OpenFoodFactsException::class);
        $this->expectExceptionMessage('unreachable');

        $this->client($httpClient)->lookup('3017620422003');
    }

    public function testLookupThrowsOnInvalidJson(): void
    {
        $httpClient = new MockHttpClient(new MockResponse('not json'));

        $this->expectException(OpenFoodFactsException::class);
        $this->expectExceptionMessage('invalid response');

        $this->client($httpClient)->lookup('3017620422003');
    }

    public function testLookupRejectsInvalidBarcode(): void
    {
        $httpClient = new MockHttpClient();

        $this->expectException(\InvalidArgumentException::class);

        $this->client($httpClient)->lookup('abc');
    }
}
