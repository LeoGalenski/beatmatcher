<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260926190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove reviews, which are outside the finalized BeatMatcher scope';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP TABLE reviews');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE TABLE reviews (id BIGINT AUTO_INCREMENT NOT NULL, dj_profile_id BIGINT NOT NULL, author_user_id BIGINT NOT NULL, event_id BIGINT NOT NULL, rating INT NOT NULL, review LONGTEXT DEFAULT NULL, created_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_6970EB0FC76D210F (dj_profile_id), INDEX IDX_6970EB0FE2544CD6 (author_user_id), INDEX IDX_6970EB0F71F7E88B (event_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE reviews ADD CONSTRAINT FK_6970EB0FC76D210F FOREIGN KEY (dj_profile_id) REFERENCES dj_profiles (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reviews ADD CONSTRAINT FK_6970EB0FE2544CD6 FOREIGN KEY (author_user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE reviews ADD CONSTRAINT FK_6970EB0F71F7E88B FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE');
    }
}
