<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251231101500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove DJ photo url and mime columns (store only blob)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE dj_profiles DROP photo_url, DROP photo_mime');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE dj_profiles ADD photo_url VARCHAR(255) DEFAULT NULL, ADD photo_mime VARCHAR(50) DEFAULT NULL');
    }
}
