<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260326124500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Increase event_requests.direction length to store invitation/application values';
    }

    public function up(Schema $schema): void
    {
        $platform = $this->connection->getDatabasePlatform()->getName();

        if ($platform === 'mysql') {
            $this->addSql('ALTER TABLE event_requests CHANGE direction direction VARCHAR(100) DEFAULT NULL');

            return;
        }

        if ($platform === 'postgresql') {
            $this->addSql('ALTER TABLE event_requests ALTER COLUMN direction TYPE VARCHAR(100)');

            return;
        }

        $this->abortIf(true, sprintf('Unsupported platform: %s', $platform));
    }

    public function down(Schema $schema): void
    {
        $platform = $this->connection->getDatabasePlatform()->getName();

        if ($platform === 'mysql') {
            $this->addSql('ALTER TABLE event_requests CHANGE direction direction VARCHAR(10) DEFAULT NULL');

            return;
        }

        if ($platform === 'postgresql') {
            $this->addSql('ALTER TABLE event_requests ALTER COLUMN direction TYPE VARCHAR(10)');

            return;
        }

        $this->abortIf(true, sprintf('Unsupported platform: %s', $platform));
    }
}
