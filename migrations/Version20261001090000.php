<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261001090000 extends AbstractMigration
{
    private const PALETTE = [
        'electro' => ['#0891b2', '#0e7490'],
        'pop-hits' => ['#eab308', '#8a6800'],
        'latin' => ['#f97316', '#b84c0a'],
        'variete' => ['#15ac21', '#16802b'],
    ];

    public function getDescription(): string
    {
        return 'Improve genre colour contrast while preserving family hues and custom colours';
    }

    public function up(Schema $schema): void
    {
        $this->updatePalette(false);
    }

    public function down(Schema $schema): void
    {
        $this->updatePalette(true);
    }

    private function updatePalette(bool $reverse): void
    {
        foreach (self::PALETTE as $slug => [$old, $new]) {
            if ($reverse) {
                [$old, $new] = [$new, $old];
            }

            $this->addSql(
                'UPDATE genre SET color = ? WHERE LOWER(color) = ? AND family_id IN (SELECT id FROM genre_family WHERE slug = ?)',
                [$new, $old, $slug],
            );
            $this->addSql(
                'UPDATE genre_family SET color = ? WHERE slug = ? AND LOWER(color) = ?',
                [$new, $slug, $old],
            );
        }
    }
}
