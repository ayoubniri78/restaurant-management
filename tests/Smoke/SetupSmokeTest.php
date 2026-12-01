<?php

namespace App\Tests\Smoke;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class SetupSmokeTest extends KernelTestCase
{
    public function testKernelBootsAndDatabaseConnectionWorks(): void
    {
        self::bootKernel();

        $connection = self::getContainer()->get(Connection::class);
        self::assertInstanceOf(Connection::class, $connection);

        $result = $connection->executeQuery('SELECT 1')->fetchOne();
        self::assertEquals(1, (int) $result);
    }
}
