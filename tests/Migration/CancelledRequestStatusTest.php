<?php

declare(strict_types=1);

namespace App\Tests\Migration;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use DoctrineMigrations\Version20261009090000;
use DoctrineMigrations\Version20261011090000;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

require_once __DIR__ . '/../../migrations/Version20261009090000.php';
require_once __DIR__ . '/../../migrations/Version20261011090000.php';

final class CancelledRequestStatusTest extends TestCase
{
    public function testMigrationChainPreservesRequestsAndUsesCancelled(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE TABLE event_requests (id INTEGER PRIMARY KEY, status VARCHAR(12), message TEXT)');
        foreach (['cancelled', 'canceled', 'pending', 'accepted', 'refused'] as $i => $status) {
            $connection->insert('event_requests', ['id' => $i + 1, 'status' => $status, 'message' => 'À conserver']);
        }
        foreach ([Version20261009090000::class, Version20261011090000::class] as $class) {
            $migration = new $class($connection, new NullLogger());
            $migration->up(new Schema());
            foreach ($migration->getSql() as $query) {
                $connection->executeStatement($query->getStatement());
            }
        }
        self::assertSame(['cancelled', 'cancelled', 'pending', 'accepted', 'refused'], $connection->fetchFirstColumn('SELECT status FROM event_requests ORDER BY id'));
        self::assertSame(5, (int) $connection->fetchOne('SELECT COUNT(*) FROM event_requests'));
        self::assertSame(['À conserver'], array_unique($connection->fetchFirstColumn('SELECT message FROM event_requests')));

        $rollback = new Version20261011090000($connection, new NullLogger());
        $rollback->down(new Schema());
        foreach ($rollback->getSql() as $query) {
            $connection->executeStatement($query->getStatement());
        }
        self::assertSame(['canceled', 'canceled', 'pending', 'accepted', 'refused'], $connection->fetchFirstColumn('SELECT status FROM event_requests ORDER BY id'));
        $connection->close();
    }
}
