<?php

namespace App\Tests\Integration;

use App\DataFixtures\AppFixtures;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class MigrationFixturesSmokeTest extends KernelTestCase
{
    public function testCoreFixtureDataIsPresent(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $em->getConfiguration()->setUseSchemaEditorApi(true);

        $schemaTool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $fixture = new AppFixtures($container->get(UserPasswordHasherInterface::class));
        $fixture->load($em);

        $conn = $em->getConnection();
        self::assertSame(3, (int) $conn->fetchOne('SELECT COUNT(*) FROM user'));
        self::assertSame(12, (int) $conn->fetchOne('SELECT COUNT(*) FROM dining_table'));
        self::assertSame(20, (int) $conn->fetchOne('SELECT COUNT(*) FROM dish'));
        self::assertSame(50, (int) $conn->fetchOne('SELECT COUNT(*) FROM ingredient'));
        self::assertSame(3, (int) $conn->fetchOne('SELECT COUNT(*) FROM supplier'));
        self::assertSame(3, (int) $conn->fetchOne('SELECT COUNT(*) FROM preparation'));
        self::assertSame(2, (int) $conn->fetchOne('SELECT COUNT(*) FROM menu'));
    }
}
