<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261011090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Utiliser l’orthographe britannique cancelled pour les demandes annulées.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE event_requests SET status = 'cancelled' WHERE status = 'canceled'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE event_requests SET status = 'canceled' WHERE status = 'cancelled'");
    }
}
