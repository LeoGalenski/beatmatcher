<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261012090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove manual event hiding and restore previously hidden events';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE events SET status = CASE WHEN dj_id IS NULL THEN 'available' ELSE 'booked' END WHERE status = 'hidden'");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Previously hidden events cannot be identified after normalization.');
    }
}
