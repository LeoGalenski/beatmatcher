<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260328110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename event_requests.direction values from invitation to proposal';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE event_requests SET direction = 'proposal' WHERE direction = 'invitation'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE event_requests SET direction = 'invitation' WHERE direction = 'proposal'");
    }
}
