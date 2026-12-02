<?php

namespace App\Tests\Functional;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class KitchenAccessTest extends WebTestCase
{
    public function testAnonymousIsRedirectedToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/kitchen');
        $this->assertResponseRedirects('/login');
    }

    public function testCuisineCanAccessKitchen(): void
    {
        $client = static::createClient();
        $client->loginUser(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'cuisine@restaurant.test']));
        $client->request('GET', '/kitchen');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Écran cuisine');
    }

    public function testGerantCanAccessKitchen(): void
    {
        $client = static::createClient();
        $client->loginUser(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'gerant@restaurant.test']));
        $client->request('GET', '/kitchen');
        $this->assertResponseIsSuccessful();
    }

    public function testServeurCannotAccessKitchen(): void
    {
        $client = static::createClient();
        $client->loginUser(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'serveur@restaurant.test']));
        $client->request('GET', '/kitchen');
        $this->assertResponseStatusCodeSame(403);
    }
}
