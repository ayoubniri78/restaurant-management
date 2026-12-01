<?php

namespace App\Tests\Functional;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SecurityAccessTest extends WebTestCase
{
    public function testLoginPageIsPublic(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Connexion');
    }

    public function testAnonymousIsRedirectedToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/categories');
        $this->assertResponseRedirects('/login');
    }

    public function testGerantCanAccessCategoryIndex(): void
    {
        $client = static::createClient();
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'gerant@restaurant.test']);
        $client->loginUser($user);
        $client->request('GET', '/categories');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Catégories');
    }

    public function testServeurCannotAccessCategoryIndex(): void
    {
        $client = static::createClient();
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'serveur@restaurant.test']);
        $client->loginUser($user);
        $client->request('GET', '/categories');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testGerantCanAccessAllBackOfficeIndexes(): void
    {
        $client = static::createClient();
        $client->loginUser(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'gerant@restaurant.test']));

        foreach (['/dashboard', '/categories', '/dishes', '/ingredients', '/menus', '/preparations', '/suppliers', '/tables'] as $path) {
            $client->request('GET', $path);
            $this->assertSame(200, $client->getResponse()->getStatusCode(), $path);
        }
    }

    public function testServeurCanAccessHomeButNotBackOffice(): void
    {
        $client = static::createClient();
        $client->loginUser(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'serveur@restaurant.test']));

        $client->request('GET', '/');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Espace serveur');

        $client->request('GET', '/dishes');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testCuisineCanAccessHomeButNotBackOffice(): void
    {
        $client = static::createClient();
        $client->loginUser(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'cuisine@restaurant.test']));

        $client->request('GET', '/');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Espace cuisine');

        $client->request('GET', '/ingredients');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testCuisineCannotAccessDashboard(): void
    {
        $client = static::createClient();
        $client->loginUser(static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'cuisine@restaurant.test']));

        $client->request('GET', '/dashboard');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testGerantCanLogInThroughForm(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/login');

        $client->submit($crawler->selectButton('Se connecter')->form([
            '_username' => 'gerant@restaurant.test',
            '_password' => 'gerant123',
        ]));

        $this->assertResponseRedirects('/');
        $client->followRedirect();
        $this->assertResponseRedirects('/dashboard');
        $client->followRedirect();
        $this->assertResponseIsSuccessful();
    }
}
