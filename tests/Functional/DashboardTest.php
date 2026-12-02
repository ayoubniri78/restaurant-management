<?php

namespace App\Tests\Functional;

use App\Entity\Ingredient;
use App\Enum\LossReason;
use App\Enum\UnitOfMeasure;
use App\Repository\UserRepository;
use App\Service\StockService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class DashboardTest extends WebTestCase
{
    public function testDashboardRendersLossReasonAsString(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $entityManager = $container->get(EntityManagerInterface::class);
        $user = $container->get(UserRepository::class)->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($user);

        $ingredient = (new Ingredient())
            ->setName('__dashboard_loss_reason__')
            ->setBaseUnit(UnitOfMeasure::G)
            ->setCurrentStock('100.0000')
            ->setMinStock('0.0000')
            ->setAvgUnitCost('0.0100')
            ->setActive(true);
        $entityManager->persist($ingredient);
        $entityManager->flush();

        $container->get(StockService::class)->recordLoss($ingredient, '10', LossReason::KITCHEN_ERROR, $user);

        $client->loginUser($user);
        $client->request('GET', '/dashboard');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'KITCHEN_ERROR');
    }
}
