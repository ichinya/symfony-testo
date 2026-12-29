<?php

declare(strict_types=1);

namespace SymfonyTesto\Tests;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMSetup;
use SymfonyTesto\RefreshDatabase;
use Testo\Assert;
use Testo\Expect;
use Testo\Lifecycle\BeforeTest;

final class DatabaseTest
{
    use RefreshDatabase;

    private EntityManagerInterface $manager;

    #[BeforeTest(priority: 70)]
    public function connect(): void
    {
        $paths = [__DIR__.'/Fixtures/Entity'];
        if (PHP_VERSION_ID >= 80400) {
            $config = ORMSetup::createAttributeMetadataConfig($paths, true);
            $config->enableNativeLazyObjects(true);
        } else {
            $config = ORMSetup::createAttributeMetadataConfiguration($paths, true);
        }
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $this->manager = new EntityManager($connection, $config);
    }

    protected function entityManagerForRefresh(): EntityManagerInterface
    {
        return $this->manager;
    }

    public function testTheSchemaIsFreshBeforeTheTestBody(): void
    {
        $db = $this->manager->getConnection();
        $db->executeStatement('INSERT INTO items (id) VALUES (1)');
        Assert::same($db->fetchOne('SELECT COUNT(*) FROM items'), 1);
        $this->refreshDatabase();
        Assert::same($db->fetchOne('SELECT COUNT(*) FROM items'), 0);
    }

    public function testFileBackedConnectionsAreRejectedBeforeOpeningTheFile(): void
    {
        $db = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'path' => sys_get_temp_dir().'/symfony-testo-'.bin2hex(random_bytes(8)).'.sqlite',
        ]);
        $this->manager = new EntityManager($db, $this->manager->getConfiguration());

        Expect::exception(\LogicException::class)->withMessageContaining('in-memory');
        try {
            $this->refreshDatabase();
        } finally {
            Assert::false($db->isConnected());
        }
    }
}
