<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\DjProfile;
use App\Entity\Event;
use App\Entity\EventRequest;
use App\Entity\Review;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory as FakerFactory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher) {}
    public function load(ObjectManager $om): void
    {
        $faker = FakerFactory::create('fr_FR');

        // Users
        $organizer = (new User()) ->setEmail('organizer@example.com');
        $organizer->setPasswordHash($this->hasher->hashPassword($organizer, 'password'));
        $djUser = (new User())->setEmail('dj@example.com');
        $djUser->setPasswordHash($this->hasher->hashPassword($djUser, 'password'));
        $om->persist($organizer);
        $om->persist($djUser);

        // DJ Profile
        $dj = (new DjProfile())
            ->setUser($djUser)
            ->setStageName('DJ Nova')
            ->setGenres('house,techno')
            ->setBaseRate(250);
        $om->persist($dj);

        // Events
        $event1 = (new Event())
            ->setOrganizer($organizer)
            ->setDjProfile($dj)
            ->setTitle('Opening Night')
            ->setStartsAt(new \DateTimeImmutable('+7 days'))
            ->setLocation('Paris')
            ->setGenres('house');
        $om->persist($event1);

        // Request
        $req = (new EventRequest())
            ->setDjProfile($dj)
            ->setEvent($event1)
            ->setType(EventRequest::TYPE_INVITATION)
            ->setStatus(EventRequest::STATUS_PENDING)
            ->setMessage('Dispo pour la date ?');
        $om->persist($req);

        // Review                                                                              
        $pastEvent = (new Event())
            ->setOrganizer($organizer)
            ->setDjProfile($dj)
            ->setTitle('Past Party')
            ->setStartsAt(new \DateTimeImmutable('-14 days'))
            ->setLocation('Lyon')
            ->setGenres('techno');
        $om->persist($pastEvent);

        $review = (new Review())
            ->setDjProfile($dj)
            ->setAuthorUser($organizer)
            ->setEvent($pastEvent)
            ->setRating(5)
            ->setReview('Excellent set!');
        $om->persist($review);
        $om->flush();
    }
}
