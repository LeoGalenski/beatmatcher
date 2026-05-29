<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260528150314 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Seed music genre families and genres';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("
            INSERT INTO genre_family (name, slug, color) VALUES
            ('Electro', 'electro', '#0891b2'),
            ('Hip-hop / Rap', 'hip-hop-rap', '#dc2626'),
            ('R&B / Soul / Funk', 'rnb-soul-funk', '#db2777'),
            ('Pop / Hits', 'pop-hits', '#eab308'),
            ('Rock', 'rock', '#7f1d1d'),
            ('Latin', 'latin', '#f97316'),
            ('Variete', 'variete', '#15ac21'),
            ('Open Format', 'open-format', '#64748b')
        ");

        $this->addSql("
            INSERT INTO genre (name, slug, color, family_id) VALUES
            ('House', 'house', '#0891b2', (SELECT id FROM genre_family WHERE slug = 'electro')),
            ('Deep House', 'deep-house', '#0891b2', (SELECT id FROM genre_family WHERE slug = 'electro')),
            ('Tech House', 'tech-house', '#0891b2', (SELECT id FROM genre_family WHERE slug = 'electro')),
            ('Techno', 'techno', '#0891b2', (SELECT id FROM genre_family WHERE slug = 'electro')),
            ('Minimal', 'minimal', '#0891b2', (SELECT id FROM genre_family WHERE slug = 'electro')),
            ('Trance', 'trance', '#0891b2', (SELECT id FROM genre_family WHERE slug = 'electro')),
            ('EDM', 'edm', '#0891b2', (SELECT id FROM genre_family WHERE slug = 'electro')),
            ('Drum and Bass', 'drum-and-bass', '#0891b2', (SELECT id FROM genre_family WHERE slug = 'electro')),
            ('Dubstep', 'dubstep', '#0891b2', (SELECT id FROM genre_family WHERE slug = 'electro')),
            ('Hardstyle', 'hardstyle', '#0891b2', (SELECT id FROM genre_family WHERE slug = 'electro')),
            ('Hip-hop', 'hip-hop', '#dc2626', (SELECT id FROM genre_family WHERE slug = 'hip-hop-rap')),
            ('Rap FR', 'rap-fr', '#dc2626', (SELECT id FROM genre_family WHERE slug = 'hip-hop-rap')),
            ('Rap US', 'rap-us', '#dc2626', (SELECT id FROM genre_family WHERE slug = 'hip-hop-rap')),
            ('Trap', 'trap', '#dc2626', (SELECT id FROM genre_family WHERE slug = 'hip-hop-rap')),
            ('Drill', 'drill', '#dc2626', (SELECT id FROM genre_family WHERE slug = 'hip-hop-rap')),
            ('Boom Bap', 'boom-bap', '#dc2626', (SELECT id FROM genre_family WHERE slug = 'hip-hop-rap')),
            ('Old School Hip-hop', 'old-school-hip-hop', '#dc2626', (SELECT id FROM genre_family WHERE slug = 'hip-hop-rap')),
            ('R&B', 'rnb', '#db2777', (SELECT id FROM genre_family WHERE slug = 'rnb-soul-funk')),
            ('Soul', 'soul', '#db2777', (SELECT id FROM genre_family WHERE slug = 'rnb-soul-funk')),
            ('Funk', 'funk', '#db2777', (SELECT id FROM genre_family WHERE slug = 'rnb-soul-funk')),
            ('Neo Soul', 'neo-soul', '#db2777', (SELECT id FROM genre_family WHERE slug = 'rnb-soul-funk')),
            ('Motown', 'motown', '#db2777', (SELECT id FROM genre_family WHERE slug = 'rnb-soul-funk')),
            ('New Jack Swing', 'new-jack-swing', '#db2777', (SELECT id FROM genre_family WHERE slug = 'rnb-soul-funk')),
            ('Pop', 'pop', '#eab308', (SELECT id FROM genre_family WHERE slug = 'pop-hits')),
            ('Dance Pop', 'dance-pop', '#eab308', (SELECT id FROM genre_family WHERE slug = 'pop-hits')),
            ('Top 40', 'top-40', '#eab308', (SELECT id FROM genre_family WHERE slug = 'pop-hits')),
            ('Hits 2000s', 'hits-2000s', '#eab308', (SELECT id FROM genre_family WHERE slug = 'pop-hits')),
            ('Hits 2010s', 'hits-2010s', '#eab308', (SELECT id FROM genre_family WHERE slug = 'pop-hits')),
            ('Hits 2020s', 'hits-2020s', '#eab308', (SELECT id FROM genre_family WHERE slug = 'pop-hits')),
            ('Rock', 'rock', '#7f1d1d', (SELECT id FROM genre_family WHERE slug = 'rock')),
            ('Indie Rock', 'indie-rock', '#7f1d1d', (SELECT id FROM genre_family WHERE slug = 'rock')),
            ('Pop Rock', 'pop-rock', '#7f1d1d', (SELECT id FROM genre_family WHERE slug = 'rock')),
            ('Alternative Rock', 'alternative-rock', '#7f1d1d', (SELECT id FROM genre_family WHERE slug = 'rock')),
            ('Hard Rock', 'hard-rock', '#7f1d1d', (SELECT id FROM genre_family WHERE slug = 'rock')),
            ('Punk Rock', 'punk-rock', '#7f1d1d', (SELECT id FROM genre_family WHERE slug = 'rock')),
            ('Metal', 'metal', '#7f1d1d', (SELECT id FROM genre_family WHERE slug = 'rock')),
            ('Reggaeton', 'reggaeton', '#f97316', (SELECT id FROM genre_family WHERE slug = 'latin')),
            ('Salsa', 'salsa', '#f97316', (SELECT id FROM genre_family WHERE slug = 'latin')),
            ('Bachata', 'bachata', '#f97316', (SELECT id FROM genre_family WHERE slug = 'latin')),
            ('Merengue', 'merengue', '#f97316', (SELECT id FROM genre_family WHERE slug = 'latin')),
            ('Cumbia', 'cumbia', '#f97316', (SELECT id FROM genre_family WHERE slug = 'latin')),
            ('Latin Pop', 'latin-pop', '#f97316', (SELECT id FROM genre_family WHERE slug = 'latin')),
            ('Baile Funk', 'baile-funk', '#f97316', (SELECT id FROM genre_family WHERE slug = 'latin')),
            ('Variete Francaise', 'variete-francaise', '#15ac21', (SELECT id FROM genre_family WHERE slug = 'variete')),
            ('Chanson Francaise', 'chanson-francaise', '#15ac21', (SELECT id FROM genre_family WHERE slug = 'variete')),
            ('Annees 80', 'annees-80', '#15ac21', (SELECT id FROM genre_family WHERE slug = 'variete')),
            ('Annees 90', 'annees-90', '#15ac21', (SELECT id FROM genre_family WHERE slug = 'variete')),
            ('Annees 2000', 'annees-2000', '#15ac21', (SELECT id FROM genre_family WHERE slug = 'variete')),
            ('Disco', 'disco', '#15ac21', (SELECT id FROM genre_family WHERE slug = 'variete')),
            ('Open Format', 'open-format', '#64748b', (SELECT id FROM genre_family WHERE slug = 'open-format')),
            ('Generaliste', 'generaliste', '#64748b', (SELECT id FROM genre_family WHERE slug = 'open-format')),
            ('Club Classics', 'club-classics', '#64748b', (SELECT id FROM genre_family WHERE slug = 'open-format')),
            ('Wedding Party', 'wedding-party', '#64748b', (SELECT id FROM genre_family WHERE slug = 'open-format')),
            ('Corporate', 'corporate', '#64748b', (SELECT id FROM genre_family WHERE slug = 'open-format')),
            ('Mashup', 'mashup', '#64748b', (SELECT id FROM genre_family WHERE slug = 'open-format'))
        ");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("
            DELETE FROM genre
            WHERE slug IN (
                'house',
                'deep-house',
                'tech-house',
                'techno',
                'minimal',
                'trance',
                'edm',
                'drum-and-bass',
                'dubstep',
                'hardstyle',
                'hip-hop',
                'rap-fr',
                'rap-us',
                'trap',
                'drill',
                'boom-bap',
                'old-school-hip-hop',
                'rnb',
                'soul',
                'funk',
                'neo-soul',
                'motown',
                'new-jack-swing',
                'pop',
                'dance-pop',
                'top-40',
                'hits-2000s',
                'hits-2010s',
                'hits-2020s',
                'rock',
                'indie-rock',
                'pop-rock',
                'alternative-rock',
                'hard-rock',
                'punk-rock',
                'metal',
                'reggaeton',
                'salsa',
                'bachata',
                'merengue',
                'cumbia',
                'latin-pop',
                'baile-funk',
                'variete-francaise',
                'chanson-francaise',
                'annees-80',
                'annees-90',
                'annees-2000',
                'disco',
                'open-format',
                'generaliste',
                'club-classics',
                'wedding-party',
                'corporate',
                'mashup'
            )
        ");

        $this->addSql("
            DELETE FROM genre_family
            WHERE slug IN (
                'electro',
                'hip-hop-rap',
                'rnb-soul-funk',
                'pop-hits',
                'rock',
                'latin',
                'variete',
                'open-format'
            )
        ");
    }
}
