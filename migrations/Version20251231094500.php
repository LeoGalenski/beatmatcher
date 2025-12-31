<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20251231094500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store DJ profile photo in database';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE dj_profiles ADD photo_data LONGBLOB DEFAULT NULL, ADD photo_mime VARCHAR(50) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE dj_profiles DROP photo_data, DROP photo_mime');
    }
}
