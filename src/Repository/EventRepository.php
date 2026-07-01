<?php
declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Event>
 */
final class EventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Event::class);
    }

    /**
     * @return Event[]
     */
    public function findUpcoming(): array
    {
        return $this->createQueryBuilder('e')
            ->orderBy('e.startsAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Event[]
     */
    public function findByOrganizer(User $organizer): array
    {
        return $this->createQueryBuilder('e')
            ->Where('e.organizer = :organizer')
            ->setParameter('organizer', $organizer)
            ->orderBy('e.startsAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
    
    // Search filters
    /**
     * @return Event[]
     */
    public function searchEvents(array $filters): array
    {
        $qb = $this->createQueryBuilder('e');

    if (!empty($filters['genres'])) {
        $qb
            ->join('e.genres', 'g')
            ->andWhere('g IN (:genres)')
            ->setParameter('genres', $filters['genres']);
    }

    if (!empty($filters['types'])) {
        $qb
            ->andWhere('e.types IN (:types)')
            ->setParameter('types', $filters['types']);
    }
    
        return $qb ->getQuery() ->getResult();
    }
}
