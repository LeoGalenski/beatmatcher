<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251023222047 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE dj_profiles (id BIGINT AUTO_INCREMENT NOT NULL, user_id BIGINT NOT NULL, stage_name VARCHAR(120) DEFAULT NULL, bio LONGTEXT DEFAULT NULL, base_rate INT DEFAULT NULL, genres VARCHAR(255) DEFAULT NULL, location VARCHAR(120) DEFAULT NULL, links JSON DEFAULT NULL, UNIQUE INDEX uniq_dj_profiles_user (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE event_requests (id BIGINT AUTO_INCREMENT NOT NULL, dj_profile_id BIGINT NOT NULL, event_id BIGINT NOT NULL, direction VARCHAR(10) DEFAULT NULL, message LONGTEXT DEFAULT NULL, status VARCHAR(12) DEFAULT NULL, created_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_3D693F81C76D210F (dj_profile_id), INDEX IDX_3D693F8171F7E88B (event_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE events (id BIGINT AUTO_INCREMENT NOT NULL, dj_id BIGINT DEFAULT NULL, organizer_id BIGINT NOT NULL, title VARCHAR(150) DEFAULT NULL, type VARCHAR(40) DEFAULT NULL, starts_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', location VARCHAR(120) DEFAULT NULL, guests INT DEFAULT NULL, genres VARCHAR(255) DEFAULT NULL, notes LONGTEXT DEFAULT NULL, status VARCHAR(20) DEFAULT NULL, created_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_5387574A670B2DD5 (dj_id), INDEX IDX_5387574A876C4DDA (organizer_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE reviews (id BIGINT AUTO_INCREMENT NOT NULL, dj_profile_id BIGINT NOT NULL, author_user_id BIGINT NOT NULL, event_id BIGINT NOT NULL, rating INT NOT NULL, review LONGTEXT DEFAULT NULL, created_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_6970EB0FC76D210F (dj_profile_id), INDEX IDX_6970EB0FE2544CD6 (author_user_id), INDEX IDX_6970EB0F71F7E88B (event_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE users (id BIGINT AUTO_INCREMENT NOT NULL, email VARCHAR(190) NOT NULL, password_hash VARCHAR(255) NOT NULL, firstname VARCHAR(100) DEFAULT NULL, lastname VARCHAR(100) DEFAULT NULL, city VARCHAR(120) DEFAULT NULL, country VARCHAR(100) DEFAULT NULL, created_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX uniq_users_email (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', available_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', delivered_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_75EA56E0FB7336F0 (queue_name), INDEX IDX_75EA56E0E3BD61CE (available_at), INDEX IDX_75EA56E016BA31DB (delivered_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE dj_profiles ADD CONSTRAINT FK_EB61411A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE event_requests ADD CONSTRAINT FK_3D693F81C76D210F FOREIGN KEY (dj_profile_id) REFERENCES dj_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE event_requests ADD CONSTRAINT FK_3D693F8171F7E88B FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE events ADD CONSTRAINT FK_5387574A670B2DD5 FOREIGN KEY (dj_id) REFERENCES dj_profiles (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE events ADD CONSTRAINT FK_5387574A876C4DDA FOREIGN KEY (organizer_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reviews ADD CONSTRAINT FK_6970EB0FC76D210F FOREIGN KEY (dj_profile_id) REFERENCES dj_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reviews ADD CONSTRAINT FK_6970EB0FE2544CD6 FOREIGN KEY (author_user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reviews ADD CONSTRAINT FK_6970EB0F71F7E88B FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE dj_profiles DROP FOREIGN KEY FK_EB61411A76ED395');
        $this->addSql('ALTER TABLE event_requests DROP FOREIGN KEY FK_3D693F81C76D210F');
        $this->addSql('ALTER TABLE event_requests DROP FOREIGN KEY FK_3D693F8171F7E88B');
        $this->addSql('ALTER TABLE events DROP FOREIGN KEY FK_5387574A670B2DD5');
        $this->addSql('ALTER TABLE events DROP FOREIGN KEY FK_5387574A876C4DDA');
        $this->addSql('ALTER TABLE reviews DROP FOREIGN KEY FK_6970EB0FC76D210F');
        $this->addSql('ALTER TABLE reviews DROP FOREIGN KEY FK_6970EB0FE2544CD6');
        $this->addSql('ALTER TABLE reviews DROP FOREIGN KEY FK_6970EB0F71F7E88B');
        $this->addSql('DROP TABLE dj_profiles');
        $this->addSql('DROP TABLE event_requests');
        $this->addSql('DROP TABLE events');
        $this->addSql('DROP TABLE reviews');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
