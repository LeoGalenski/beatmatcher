<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260827120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Normalize event visibility statuses and make the status mandatory';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE events SET status = 'available' WHERE status IS NULL OR status = 'open'");
        $this->addSql("ALTER TABLE events CHANGE status status VARCHAR(20) DEFAULT 'available' NOT NULL");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE events CHANGE status status VARCHAR(20) DEFAULT NULL');
        $this->addSql("UPDATE events SET status = 'open' WHERE status = 'available'");
    }
}
