<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260522002655 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE dj_profile_genre (dj_profile_id BIGINT NOT NULL, genre_id INT NOT NULL, INDEX IDX_2E952763C76D210F (dj_profile_id), INDEX IDX_2E9527634296D31F (genre_id), PRIMARY KEY(dj_profile_id, genre_id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE event_genre (event_id BIGINT NOT NULL, genre_id INT NOT NULL, INDEX IDX_C24B82D471F7E88B (event_id), INDEX IDX_C24B82D44296D31F (genre_id), PRIMARY KEY(event_id, genre_id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE genre (id INT AUTO_INCREMENT NOT NULL, family_id INT DEFAULT NULL, name VARCHAR(120) NOT NULL, slug VARCHAR(120) NOT NULL, color VARCHAR(50) NOT NULL, UNIQUE INDEX UNIQ_835033F8989D9B62 (slug), INDEX IDX_835033F8C35E566A (family_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE genre_family (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, slug VARCHAR(120) NOT NULL, color VARCHAR(50) NOT NULL, UNIQUE INDEX UNIQ_4E55117B989D9B62 (slug), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE dj_profile_genre ADD CONSTRAINT FK_2E952763C76D210F FOREIGN KEY (dj_profile_id) REFERENCES dj_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE dj_profile_genre ADD CONSTRAINT FK_2E9527634296D31F FOREIGN KEY (genre_id) REFERENCES genre (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE event_genre ADD CONSTRAINT FK_C24B82D471F7E88B FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE event_genre ADD CONSTRAINT FK_C24B82D44296D31F FOREIGN KEY (genre_id) REFERENCES genre (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE genre ADD CONSTRAINT FK_835033F8C35E566A FOREIGN KEY (family_id) REFERENCES genre_family (id)');
        $this->addSql('ALTER TABLE dj_profiles ADD youtube VARCHAR(255) DEFAULT NULL, ADD instagram VARCHAR(255) DEFAULT NULL, DROP links, CHANGE genres soundcloud VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE events DROP genres');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE dj_profile_genre DROP FOREIGN KEY FK_2E952763C76D210F');
        $this->addSql('ALTER TABLE dj_profile_genre DROP FOREIGN KEY FK_2E9527634296D31F');
        $this->addSql('ALTER TABLE event_genre DROP FOREIGN KEY FK_C24B82D471F7E88B');
        $this->addSql('ALTER TABLE event_genre DROP FOREIGN KEY FK_C24B82D44296D31F');
        $this->addSql('ALTER TABLE genre DROP FOREIGN KEY FK_835033F8C35E566A');
        $this->addSql('DROP TABLE dj_profile_genre');
        $this->addSql('DROP TABLE event_genre');
        $this->addSql('DROP TABLE genre');
        $this->addSql('DROP TABLE genre_family');
        $this->addSql('ALTER TABLE dj_profiles ADD genres VARCHAR(255) DEFAULT NULL, ADD links JSON DEFAULT NULL, DROP soundcloud, DROP youtube, DROP instagram');
        $this->addSql('ALTER TABLE events ADD genres VARCHAR(255) DEFAULT NULL');
    }
}
