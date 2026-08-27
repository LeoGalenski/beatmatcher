<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\DjProfile;
use App\Entity\Event;
use App\Entity\EventRequest;
use App\Entity\Genre;
use App\Entity\Review;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory as FakerFactory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AppFixtures extends Fixture implements DependentFixtureInterface
{
    private const DEMO_PASSWORD = 'Beatmatcher2026!';

    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $faker = FakerFactory::create('fr_FR');
        $faker->seed(20260824);

        $users = $this->createUsers($manager, $faker);
        $djProfiles = $this->createDjProfiles($manager, $users, $faker);
        $events = $this->createEvents($manager, $users, $djProfiles);

        $this->createEventRequests($manager, $events, $djProfiles);
        $this->createReviews($manager, $events);

        $manager->flush();
    }

    /**
     * @return User[]
     */
    private function createUsers(ObjectManager $manager, \Faker\Generator $faker): array
    {
        $usersData = [
            ['email' => 'organizer@example.com', 'firstname' => 'Alice', 'lastname' => 'Martin', 'city' => 'Paris'],
            ['email' => 'dj@example.com', 'firstname' => 'Leo', 'lastname' => 'Bernard', 'city' => 'Lyon'],
        ];

        $cities = ['Paris', 'Lyon', 'Marseille', 'Bordeaux', 'Lille', 'Nantes', 'Toulouse', 'Nice', 'Rennes', 'Montpellier'];

        for ($index = 1; $index <= 10; ++$index) {
            $usersData[] = [
                'email' => sprintf('user%02d@example.com', $index),
                'firstname' => $faker->firstName(),
                'lastname' => $faker->lastName(),
                'city' => $cities[$index - 1],
            ];
        }

        $users = [];

        foreach ($usersData as $userData) {
            $user = (new User())
                ->setEmail($userData['email'])
                ->setFirstname($userData['firstname'])
                ->setLastname($userData['lastname'])
                ->setCity($userData['city'])
                ->setCountry('France');

            $user->setPasswordHash($this->hasher->hashPassword($user, self::DEMO_PASSWORD));

            $manager->persist($user);
            $users[] = $user;
        }

        return $users;
    }

    /**
     * @param User[] $users
     * @return DjProfile[]
     */
    private function createDjProfiles(ObjectManager $manager, array $users, \Faker\Generator $faker): array
    {
        $profilesData = [
            ['user' => 1, 'name' => 'DJ Nova', 'location' => 'Lyon', 'rate' => 250, 'genres' => ['house', 'techno', 'edm']],
            ['user' => 2, 'name' => 'Maya Groove', 'location' => 'Marseille', 'rate' => 320, 'genres' => ['funk', 'soul', 'disco']],
            ['user' => 3, 'name' => 'K-Rush', 'location' => 'Bordeaux', 'rate' => 280, 'genres' => ['rap-fr', 'trap', 'drill']],
            ['user' => 4, 'name' => 'Luna Pop', 'location' => 'Lille', 'rate' => 300, 'genres' => ['pop', 'dance-pop', 'hits-2020s']],
            ['user' => 5, 'name' => 'Rico Latino', 'location' => 'Nantes', 'rate' => 350, 'genres' => ['reggaeton', 'salsa', 'bachata']],
            ['user' => 6, 'name' => 'The Voltage', 'location' => 'Toulouse', 'rate' => 400, 'genres' => ['rock', 'indie-rock', 'alternative-rock']],
            ['user' => 7, 'name' => 'Cassette 90', 'location' => 'Nice', 'rate' => 230, 'genres' => ['annees-80', 'annees-90', 'annees-2000']],
            ['user' => 8, 'name' => 'Mix District', 'location' => 'Rennes', 'rate' => 450, 'genres' => ['open-format', 'generaliste', 'wedding-party', 'corporate']],
        ];

        $profiles = [];

        foreach ($profilesData as $profileData) {
            $profile = (new DjProfile())
                ->setUser($users[$profileData['user']])
                ->setStageName($profileData['name'])
                ->setBio($faker->paragraph(3))
                ->setBaseRate($profileData['rate'])
                ->setLocation($profileData['location'])
                ->setInstagram('https://instagram.com/beatmatcher.demo')
                ->setSoundcloud('https://soundcloud.com/beatmatcher-demo');

            foreach ($profileData['genres'] as $slug) {
                $profile->addGenre($this->getGenre($slug));
            }

            $manager->persist($profile);
            $profiles[] = $profile;
        }

        return $profiles;
    }

    /**
     * @param User[] $users
     * @param DjProfile[] $djProfiles
     * @return Event[]
     */
    private function createEvents(ObjectManager $manager, array $users, array $djProfiles): array
    {
        $titles = [
            'Rooftop Opening', 'Mariage au domaine', 'Soiree French Touch', 'Anniversaire surprise',
            'Festival des quais', 'Afterwork digital', 'Open Deck du jeudi', 'Garden Party',
            'Nuit House', 'Bal pop moderne', 'Summer Latin Club', 'Rock Session',
            'Convention annuelle', 'Disco Fever', 'Bass Culture', 'Cocktail prive',
            'Warehouse Techno', 'Mariage champetre', 'Hip-hop Block Party', 'Soiree annees 90',
            'Festival Horizon', 'Brunch & Beats', 'Club Classics', 'Nouvel An Electro',
        ];
        $types = ['Club-bar', 'Mariage', 'Libre', 'Anniversaire', 'Festival', 'Entreprise', 'Open-deck', 'Autre'];
        $locations = ['Paris', 'Lyon', 'Marseille', 'Bordeaux', 'Lille', 'Nantes', 'Toulouse', 'Nice'];
        $guestCounts = [25, 50, 80, 120, 180, 250, 400, 600];
        $dayOffsets = [-180, -120, -75, -45, -21, -10, 3, 7, 12, 18, 25, 32, 40, 48, 55, 63, 72, 85, 100, 115, 130, 150, 175, 210];
        $genreSets = [
            ['house', 'techno'],
            ['wedding-party', 'pop', 'disco'],
            ['rap-fr', 'rnb'],
            ['generaliste', 'hits-2020s'],
            ['rock', 'alternative-rock'],
            ['corporate', 'open-format'],
            ['tech-house', 'minimal'],
            ['soul', 'funk'],
            ['deep-house', 'trance'],
            ['variete-francaise', 'dance-pop'],
            ['reggaeton', 'latin-pop'],
            ['indie-rock', 'pop-rock'],
        ];

        $events = [];

        foreach ($titles as $index => $title) {
            $djProfile = null;

            if ($index < 6 || $index % 6 === 0) {
                $djProfile = $djProfiles[$index % count($djProfiles)];
            }

            $event = (new Event())
                ->setOrganizer($users[($index + 2) % count($users)])
                ->setDjProfile($djProfile)
                ->setTitle($title)
                ->setType($types[$index % count($types)])
                ->setStartsAt(new \DateTimeImmutable(sprintf('%+d days', $dayOffsets[$index])))
                ->setLocation($locations[$index % count($locations)])
                ->setGuests($guestCounts[$index % count($guestCounts)])
                ->setNotes('Brief de demonstration : ambiance conviviale, programmation adaptee au public.')
                ->setStatus(match (true) {
                    $djProfile !== null => Event::STATUS_BOOKED,
                    in_array($index, [7, 10], true) => Event::STATUS_HIDDEN,
                    default => Event::STATUS_AVAILABLE,
                });

            foreach ($genreSets[$index % count($genreSets)] as $slug) {
                $event->addGenre($this->getGenre($slug));
            }

            $manager->persist($event);
            $events[] = $event;
        }

        return $events;
    }

    /**
     * @param Event[] $events
     * @param DjProfile[] $djProfiles
     */
    private function createEventRequests(ObjectManager $manager, array $events, array $djProfiles): void
    {
        $requestsData = [
            ['event' => 8, 'dj' => 0, 'type' => EventRequest::TYPE_PROPOSAL, 'status' => EventRequest::STATUS_PENDING],
            ['event' => 9, 'dj' => 1, 'type' => EventRequest::TYPE_APPLICATION, 'status' => EventRequest::STATUS_PENDING],
            ['event' => 10, 'dj' => 2, 'type' => EventRequest::TYPE_PROPOSAL, 'status' => EventRequest::STATUS_REFUSED],
            ['event' => 11, 'dj' => 3, 'type' => EventRequest::TYPE_APPLICATION, 'status' => EventRequest::STATUS_REFUSED],
            ['event' => 13, 'dj' => 4, 'type' => EventRequest::TYPE_PROPOSAL, 'status' => EventRequest::STATUS_ACCEPTED],
            ['event' => 14, 'dj' => 5, 'type' => EventRequest::TYPE_APPLICATION, 'status' => EventRequest::STATUS_ACCEPTED],
        ];

        foreach ($requestsData as $requestData) {
            $event = $events[$requestData['event']];
            $djProfile = $djProfiles[$requestData['dj']];

            $eventRequest = (new EventRequest())
                ->setEvent($event)
                ->setDjProfile($djProfile)
                ->setType($requestData['type'])
                ->setStatus($requestData['status'])
                ->setMessage('Bonjour, je suis disponible et interesse par cet evenement.');

            if ($requestData['status'] === EventRequest::STATUS_ACCEPTED) {
                $event->book($djProfile);
            }

            $manager->persist($eventRequest);
        }
    }

    /**
     * @param Event[] $events
     */
    private function createReviews(ObjectManager $manager, array $events): void
    {
        $reviewTexts = [
            'Excellent set, tres bonne lecture du public.',
            'Prestation professionnelle et communication fluide.',
            'Une selection musicale parfaitement adaptee a la soiree.',
            'Ponctuel, autonome et tres apprecie des invites.',
            'Belle energie et transitions impeccables.',
        ];
        $ratings = [5, 4, 5, 4, 5];

        foreach ($reviewTexts as $index => $text) {
            $event = $events[$index];

            $review = (new Review())
                ->setDjProfile($event->getDjProfile())
                ->setAuthorUser($event->getOrganizer())
                ->setEvent($event)
                ->setRating($ratings[$index])
                ->setReview($text);

            $manager->persist($review);
        }
    }

    private function getGenre(string $slug): Genre
    {
        return $this->getReference(GenreFixtures::reference($slug), Genre::class);
    }

    public function getDependencies(): array
    {
        return [GenreFixtures::class];
    }
}
