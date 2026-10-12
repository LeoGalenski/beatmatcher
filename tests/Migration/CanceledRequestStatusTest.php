<?php

declare(strict_types=1);

namespace App\Tests\Migration;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use DoctrineMigrations\Version20261009090000;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

require_once __DIR__ . '/../../migrations/Version20261009090000.php';

final class CanceledRequestStatusTest extends TestCase
{
    public function testMigrationPreservesRowsAndOnlyRenamesCanceledStatus(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $connection->executeStatement('CREATE TABLE event_requests (id INTEGER PRIMARY KEY, status VARCHAR(12), message TEXT)');
        foreach (['cancelled', 'pending', 'accepted', 'refused'] as $i => $status) {
            $connection->insert('event_requests', ['id' => $i + 1, 'status' => $status, 'message' => 'À conserver']);
        }
        $migration = new Version20261009090000($connection, new NullLogger());
        $migration->up(new Schema());
        foreach ($migration->getSql() as $query) {
            $connection->executeStatement($query->getStatement());
        }
        self::assertSame(['canceled', 'pending', 'accepted', 'refused'], $connection->fetchFirstColumn('SELECT status FROM event_requests ORDER BY id'));
        self::assertSame(4, (int) $connection->fetchOne('SELECT COUNT(*) FROM event_requests'));
        self::assertSame('À conserver', $connection->fetchOne('SELECT message FROM event_requests WHERE id = 1'));
        $rollback = new Version20261009090000($connection, new NullLogger());
        $rollback->down(new Schema());
        foreach ($rollback->getSql() as $query) {
            $connection->executeStatement($query->getStatement());
        }
        self::assertSame('cancelled', $connection->fetchOne('SELECT status FROM event_requests WHERE id = 1'));
        $connection->close();
    }
}
