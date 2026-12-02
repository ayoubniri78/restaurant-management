<?php

namespace App\Tests\Functional;

use App\Repository\DiningTableRepository;
use App\Repository\DishRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class OrderAccessTest extends WebTestCase
{
    public function testAnonymousIsRedirectedToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/orders');
        $this->assertResponseRedirects('/login');
    }

    public function testServeurCanListAndCreateOrders(): void
    {
        $client = static::createClient();
        $client->loginUser(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'serveur@restaurant.test']));

        $client->request('GET', '/orders');
        $this->assertResponseIsSuccessful();

        $client->request('GET', '/orders/new');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Nouvelle commande');
    }

    public function testGerantCanCreateOrders(): void
    {
        $client = static::createClient();
        $client->loginUser(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'gerant@restaurant.test']));
        $client->request('GET', '/orders/new');
        $this->assertResponseIsSuccessful();
    }

    public function testCuisineCannotCreateOrdersButCanView(): void
    {
        $client = static::createClient();
        $client->loginUser(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'cuisine@restaurant.test']));

        $client->request('GET', '/orders');
        $this->assertResponseIsSuccessful();

        $client->request('GET', '/orders/new');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testServeurIsRedirectedToOrderListAfterConfirming(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $client->loginUser($container->get(UserRepository::class)->findOneBy(['email' => 'serveur@restaurant.test']));

        $crawler = $client->request('GET', '/orders/new');
        $this->assertResponseIsSuccessful();

        $table = $container->get(DiningTableRepository::class)->findOneBy(['number' => 12]);
        $dish = $container->get(DishRepository::class)->findOneBy(['name' => 'Eau minérale 50cl']);
        self::assertNotNull($table);
        self::assertNotNull($dish);

        $client->submit($crawler->selectButton('Confirmer la commande')->form([
            'table' => (string) $table->getId(),
            'dish' => (string) $dish->getId(),
            'quantity' => '1',
        ]));

        // Waiters cannot access /kitchen; the success redirect must land on /orders.
        $this->assertResponseRedirects('/orders');
        $client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Commande confirmée.');
        $this->assertSelectorTextContains('h1', 'Commandes');
    }
}
