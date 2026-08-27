<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Genre;
use App\Entity\GenreFamily;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class GenreFixtures extends Fixture
{
    private const REFERENCE_PREFIX = 'genre.';

    public static function reference(string $slug): string
    {
        return self::REFERENCE_PREFIX . $slug;
    }

    public function load(ObjectManager $manager): void
    {
        $file = __DIR__ . '/data/genres.json';
        $json = file_get_contents($file);

        if ($json === false) {
            throw new \RuntimeException(sprintf('Unable to read fixture data from "%s".', $file));
        }

        $familiesData = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($familiesData)) {
            throw new \UnexpectedValueException('The genre fixture data must contain a JSON array.');
        }

        foreach ($familiesData as $familyData) {
            $family = (new GenreFamily())
                ->setName($familyData['name'])
                ->setSlug($familyData['slug'])
                ->setColor($familyData['color']);

            $manager->persist($family);

            foreach ($familyData['genres'] as $genreData) {
                $genre = (new Genre())
                    ->setName($genreData['name'])
                    ->setSlug($genreData['slug'])
                    ->setColor($genreData['color'] ?? $familyData['color'])
                    ->setFamily($family);

                $manager->persist($genre);
                $this->addReference(self::reference($genreData['slug']), $genre);
            }
        }

        $manager->flush();
    }
}