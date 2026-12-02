<?php

namespace App\Tests\Functional;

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
}
