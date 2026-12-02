<?php

namespace App\Tests\Functional;

use App\Entity\Category;
use App\Entity\Ingredient;
use App\Entity\Preparation;
use App\Enum\UnitOfMeasure;
use App\Repository\PreparationRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class BackofficeSmokeTest extends WebTestCase
{
    public function testGerantCanCreateCategory(): void
    {
        $client = static::createClient();
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'gerant@restaurant.test']);
        $client->loginUser($user);

        $crawler = $client->request('GET', '/categories/new');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Enregistrer')->form([
            'category[name]' => 'Test Cat ' . uniqid(),
            'category[position]' => 99,
        ]);
        $client->submit($form);
        $this->assertResponseRedirects('/categories');
        $client->followRedirect();
        $this->assertSelectorExists('.alert-success');
    }

    public function testGerantCanCreateDish(): void
    {
        $client = static::createClient();
        $client->loginUser(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'gerant@restaurant.test']));

        $crawler = $client->request('GET', '/dishes/new');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Enregistrer')->form([
            'dish[name]' => 'Test Dish ' . uniqid(),
            'dish[price]' => '42.5000',
            'dish[active]' => '1',
        ]);
        $client->submit($form);
        $this->assertResponseRedirects();
        $client->followRedirect();
        $this->assertSelectorExists('.alert-success');
    }

    public function testGerantCanCreateIngredient(): void
    {
        $client = static::createClient();
        $client->loginUser(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'gerant@restaurant.test']));

        $crawler = $client->request('GET', '/ingredients/new');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Enregistrer')->form([
            'ingredient[name]' => 'Test Ingredient ' . uniqid(),
            'ingredient[baseUnit]' => 'G',
            'ingredient[currentStock]' => '1000',
            'ingredient[minStock]' => '100',
            'ingredient[avgUnitCost]' => '0.0100',
            'ingredient[active]' => '1',
        ]);
        $client->submit($form);
        $this->assertResponseRedirects('/ingredients');
        $client->followRedirect();
        $this->assertSelectorExists('.alert-success');
    }

    public function testCategoryListIsPaginated(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);

        for ($i = 1; $i <= 15; $i++) {
            $em->persist((new Category())->setName('Pagination Cat ' . uniqid() . ' ' . $i)->setPosition(100 + $i));
        }
        $em->flush();

        $client->loginUser($container->get(UserRepository::class)->findOneBy(['email' => 'gerant@restaurant.test']));
        $client->request('GET', '/categories?page=2');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('nav[aria-label="Pagination"]');
        $this->assertSelectorTextContains('nav[aria-label="Pagination"] p', 'Page 2 /');
        $this->assertCount(10, $client->getCrawler()->filter('table tbody tr'));
    }

    public function testPreparationCycleIsRejected(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $user = $container->get(UserRepository::class)->findOneBy(['email' => 'gerant@restaurant.test']);

        $ingredient = (new Ingredient())
            ->setName('Test Ing ' . uniqid())
            ->setBaseUnit(UnitOfMeasure::G)
            ->setCurrentStock('1000.0000')->setMinStock('0.0000')->setAvgUnitCost('1.0000');
        $p1 = (new Preparation())->setName('Prep A ' . uniqid())->setYieldQuantity('1000.0000')->setYieldUnit(UnitOfMeasure::G);
        $p2 = (new Preparation())->setName('Prep B ' . uniqid())->setYieldQuantity('1000.0000')->setYieldUnit(UnitOfMeasure::G);
        $em->persist($ingredient);
        $em->persist($p1);
        $em->persist($p2);
        $em->flush();

        // Add p2 as component of p1
        $client->loginUser($user);
        $crawler = $client->request('GET', '/preparations/' . $p1->getId());
        $form = $crawler->selectButton('Ajouter la ligne')->form();
        $form['recipe_line[componentType]'] = 'preparation';
        $form['recipe_line[subPreparation]'] = $p2->getId();
        $form['recipe_line[quantity]'] = '100';
        $form['recipe_line[unit]'] = 'G';
        $client->submit($form);
        $this->assertResponseRedirects('/preparations/' . $p1->getId());

        // Try to add p1 as component of p2 => cycle
        $crawler = $client->request('GET', '/preparations/' . $p2->getId());
        $form = $crawler->selectButton('Ajouter la ligne')->form();
        $form['recipe_line[componentType]'] = 'preparation';
        $form['recipe_line[subPreparation]'] = $p1->getId();
        $form['recipe_line[quantity]'] = '100';
        $form['recipe_line[unit]'] = 'G';
        $client->submit($form);
        $this->assertResponseRedirects('/preparations/' . $p2->getId());
        $client->followRedirect();
        $this->assertSelectorExists('.alert-danger');

        $em->clear();
        $p2Reloaded = $container->get(PreparationRepository::class)->find($p2->getId());
        $this->assertCount(0, $p2Reloaded->getRecipeItems());
    }
}
