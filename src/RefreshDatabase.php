<?php

declare(strict_types=1);

namespace SymfonyTesto;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Testo\Lifecycle\BeforeTest;

/**
 * Opt in only for disposable pdo_sqlite memory connections.
 * For HTTP tests, keep the same kernel so subsequent requests see this connection.
 */
trait RefreshDatabase
{
    protected function entityManagerForRefresh(): EntityManagerInterface
    {
        return $this->getContainer()->get(EntityManagerInterface::class);
    }

    #[BeforeTest(priority: 60)]
    final public function refreshDatabase(): void
    {
        $manager = $this->entityManagerForRefresh();
        $connection = $manager->getConnection();
        $params = $connection->getParams();
        if (($params['driver'] ?? null) !== 'pdo_sqlite' || !($params['memory'] ?? false) || isset($params['path'])) {
            throw new \LogicException('RefreshDatabase requires a dedicated in-memory pdo_sqlite connection.');
        }
        foreach ($connection->fetchAllAssociative('PRAGMA database_list') as $database) {
            if ($database['file'] !== '') {
                throw new \LogicException('RefreshDatabase refuses file-backed SQLite databases.');
            }
        }

        $manager->clear();
        $metadata = $manager->getMetadataFactory()->getAllMetadata();
        $tool = new SchemaTool($manager);
        $connection->transactional(static function () use ($tool, $metadata): void {
            $tool->dropSchema($metadata);
            $tool->createSchema($metadata);
        });
    }
}
