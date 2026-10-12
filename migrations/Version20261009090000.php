<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261009090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Harmoniser le statut des demandes annulées : cancelled devient canceled, sans supprimer de demande.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE event_requests SET status = 'canceled' WHERE status = 'cancelled'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE event_requests SET status = 'cancelled' WHERE status = 'canceled'");
    }
}
