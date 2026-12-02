<?php

namespace App\Tests\Functional;

use App\Entity\ExternalProduct;
use App\Entity\Ingredient;
use App\Enum\AllergenStatus;
use App\Exception\OpenFoodFactsException;
use App\Repository\DishRepository;
use App\Repository\IngredientRepository;
use App\Repository\UserRepository;
use App\Service\OpenFoodFactsClient;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

#[AllowMockObjectsWithoutExpectations]
class AllergenTest extends WebTestCase
{
    private function loginAsGerant(KernelBrowser $client): void
    {
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'gerant@restaurant.test']);
        $client->loginUser($user);
    }

    private function ingredientId(string $name): int
    {
        return static::getContainer()->get(IngredientRepository::class)->findOneBy(['name' => $name])->getId();
    }

    private function refreshIngredient(string $name): Ingredient
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();

        return $this->ingredientRepository()->findOneBy(['name' => $name]);
    }

    private function ingredientRepository(): IngredientRepository
    {
        return static::getContainer()->get(IngredientRepository::class);
    }

    public function testGerantSeesAllergenSectionOnIngredientEdit(): void
    {
        $client = static::createClient();
        $this->loginAsGerant($client);

        $client->request('GET', '/ingredients/'.$this->ingredientId('Farine').'/edit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h2', 'Allergènes (Open Food Facts)');
        $this->assertSelectorTextContains('.alert-success', 'Gluten');
        $this->assertSelectorExists('input[name="ingredient_allergen[barcode]"]');
        $this->assertSelectorExists('input[name="ingredient_allergen[noAllergens]"]');
    }

    public function testGerantCanSaveManualAllergens(): void
    {
        $client = static::createClient();
        $this->loginAsGerant($client);
        $ingredientId = $this->ingredientId('Miel');

        $crawler = $client->request('GET', '/ingredients/'.$ingredientId.'/edit');
        $client->submit($crawler->selectButton('Interroger et enregistrer')->form(), [
            'ingredient_allergen[barcode]' => '',
            'ingredient_allergen[manualAllergens]' => 'Lait, noix',
            'ingredient_allergen[noAllergens]' => false,
        ]);

        $this->assertResponseRedirects('/ingredients/'.$ingredientId.'/edit');
        $client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', 'Allergènes manuels enregistrés.');
        self::assertSame(['Lait', 'Noix'], $this->refreshIngredient('Miel')->getManualAllergens());
    }

    public function testGerantCanDeclareThatAnIngredientHasNoAllergen(): void
    {
        $client = static::createClient();
        $this->loginAsGerant($client);
        $ingredientId = $this->ingredientId('Vanille');

        $crawler = $client->request('GET', '/ingredients/'.$ingredientId.'/edit');
        $client->submit($crawler->selectButton('Interroger et enregistrer')->form(), [
            'ingredient_allergen[barcode]' => '',
            'ingredient_allergen[manualAllergens]' => '',
            'ingredient_allergen[noAllergens]' => '1',
        ]);

        $client->followRedirect();
        $this->assertSelectorTextContains('.alert-info', 'Aucun allergène connu');
        self::assertSame([], $this->refreshIngredient('Vanille')->getManualAllergens());
    }

    public function testLookupStoresTheExternalProductAndLinksIt(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $this->loginAsGerant($client);
        $ingredientId = $this->ingredientId('Café');

        $crawler = $client->request('GET', '/ingredients/'.$ingredientId.'/edit');

        $product = (new ExternalProduct())
            ->setBarcode('3017620422003')
            ->setName('Nutella')
            ->setAllergens(['en:milk', 'en:nuts'])
            ->setAllergenStatus(AllergenStatus::KNOWN)
            ->setFetchedAt(new \DateTimeImmutable());
        $clientService = $this->createMock(OpenFoodFactsClient::class);
        $clientService->expects(self::once())->method('lookup')->with('3017620422003')->willReturn($product);
        static::getContainer()->set(OpenFoodFactsClient::class, $clientService);

        $client->submit($crawler->selectButton('Interroger et enregistrer')->form(), [
            'ingredient_allergen[barcode]' => '3017620422003',
            'ingredient_allergen[manualAllergens]' => '',
            'ingredient_allergen[noAllergens]' => false,
        ]);

        $client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', 'Fiche Open Food Facts récupérée');

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $ingredient = $this->ingredientRepository()->findOneBy(['name' => 'Café']);
        self::assertSame('3017620422003', $ingredient->getExternalProduct()?->getBarcode());
        self::assertSame('Nutella', $ingredient->getExternalProduct()?->getName());
        self::assertSame(['en:milk', 'en:nuts'], $ingredient->getExternalProduct()?->getAllergens());
        self::assertSame(AllergenStatus::KNOWN, $ingredient->getExternalProduct()?->getAllergenStatus());
    }

    public function testLookupFailureKeepsManualAllergensAndShowsAnError(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $this->loginAsGerant($client);
        $ingredientId = $this->ingredientId('Olive');

        $crawler = $client->request('GET', '/ingredients/'.$ingredientId.'/edit');

        $clientService = $this->createMock(OpenFoodFactsClient::class);
        $clientService->method('lookup')->willThrowException(new OpenFoodFactsException('timeout'));
        static::getContainer()->set(OpenFoodFactsClient::class, $clientService);

        $client->submit($crawler->selectButton('Interroger et enregistrer')->form(), [
            'ingredient_allergen[barcode]' => '3017620422003',
            'ingredient_allergen[manualAllergens]' => 'Noix',
            'ingredient_allergen[noAllergens]' => false,
        ]);

        $client->followRedirect();
        $this->assertSelectorTextContains('.alert-danger', 'Open Food Facts est indisponible');
        self::assertSame(['Noix'], $this->refreshIngredient('Olive')->getManualAllergens());
        self::assertNull($this->refreshIngredient('Olive')->getExternalProduct());
    }

    public function testServeurCannotUpdateAllergens(): void
    {
        $client = static::createClient();
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'serveur@restaurant.test']);
        $client->loginUser($user);

        $client->request('POST', '/ingredients/'.$this->ingredientId('Farine').'/allergens');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testDishShowsAllergensWhenEveryComponentIsDeclared(): void
    {
        $client = static::createClient();
        $this->loginAsGerant($client);
        $dish = static::getContainer()->get(DishRepository::class)->findOneBy(['name' => 'Pizza margherita']);

        $crawler = $client->request('GET', '/dishes/'.$dish->getId());

        $this->assertResponseIsSuccessful();
        $allergens = $crawler->filter('.card')->eq(1)->text();
        $this->assertStringContainsString('Lait', $allergens);
        $this->assertStringContainsString('Gluten', $allergens);
        $this->assertStringNotContainsString('incomplets', $allergens);
    }

    public function testDishWithAnUndeclaredIngredientIsFlaggedIncomplete(): void
    {
        $client = static::createClient();
        $this->loginAsGerant($client);
        $dish = static::getContainer()->get(DishRepository::class)->findOneBy(['name' => 'Tacos poulet']);

        $client->request('GET', '/dishes/'.$dish->getId());

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.alert-warning', 'Allergènes incomplets');
        $this->assertSelectorTextContains('.alert-warning', 'Tortilla');
    }
}
