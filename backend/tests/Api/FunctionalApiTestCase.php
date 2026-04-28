<?php

declare(strict_types=1);

namespace App\Tests\Api;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use ApiPlatform\Symfony\Bundle\Test\Client;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;

abstract class FunctionalApiTestCase extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;

    protected Client $client;
    protected EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        parent::setUp();

        static::ensureKernelShutdown();
        $this->client = static::createClient([], [
            'headers' => [
                'Accept' => 'application/ld+json',
            ],
        ]);
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $this->resetDatabase();
    }

    protected function tearDown(): void
    {
        if (isset($this->entityManager)) {
            $this->entityManager->clear();
            $this->entityManager->close();
        }

        unset($this->client, $this->entityManager);

        static::ensureKernelShutdown();

        parent::tearDown();
    }

    private function resetDatabase(): void
    {
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        if ([] === $metadata) {
            return;
        }

        $schemaTool = new SchemaTool($this->entityManager);
        $connection = $this->entityManager->getConnection();
        $isSqlite = $connection->getDatabasePlatform() instanceof SQLitePlatform;

        if ($isSqlite) {
            $connection->executeStatement('PRAGMA foreign_keys = OFF');
        }

        try {
            $schemaTool->dropSchema($metadata);
        } catch (\Throwable) {
            // Ignore the first run when the schema does not exist yet.
        }

        $schemaTool->createSchema($metadata);

        if ($isSqlite) {
            $connection->executeStatement('PRAGMA foreign_keys = ON');
        }
    }
}