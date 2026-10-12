<?php

declare(strict_types=1);

namespace App\Tests\Migration;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use DoctrineMigrations\Version20261012090000;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class RemoveEventHidingTest extends TestCase
{
    public function testOnlyHiddenEventsAreNormalizedWithoutDeletingThem(): void
    {
        require_once dirname(__DIR__, 2) . '/migrations/Version20261012090000.php';
        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $db->executeStatement('CREATE TABLE events (id INTEGER PRIMARY KEY, dj_id INTEGER, status VARCHAR(20), title TEXT)');
        foreach ([['hidden', null], ['hidden', 7], ['available', null], ['booked', 7]] as $i => [$status, $dj]) {
            $db->insert('events', ['id' => $i + 1, 'dj_id' => $dj, 'status' => $status, 'title' => 'Conservé']);
        }
        $migration = new Version20261012090000($db, new NullLogger());
        $migration->up(new Schema());
        foreach ($migration->getSql() as $query) {
            $db->executeStatement($query->getStatement());
        }
        self::assertSame(['available', 'booked', 'available', 'booked'], $db->fetchFirstColumn('SELECT status FROM events ORDER BY id'));
        self::assertSame(4, (int) $db->fetchOne('SELECT COUNT(*) FROM events'));
        self::assertSame(['Conservé'], array_unique($db->fetchFirstColumn('SELECT title FROM events')));
        $db->close();
    }
}
