<?php
declare(strict_types=1);

namespace App\Repository;

use App\Entity\DjProfile;
use App\Entity\Event;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\QueryBuilder;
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
    public function findPubliclyAvailable(): array
    {
        $qb = $this->createQueryBuilder('e');

        return $this->addPublicAvailabilityCriteria($qb)
            ->orderBy('e.startsAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countPubliclyAvailable(): int
    {
        $qb = $this->createQueryBuilder('e')->select('COUNT(e.id)');

        return (int) $this->addPublicAvailabilityCriteria($qb)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return Event[]
     */
    public function findUpcomingByOrganizer(User $organizer, int $limit = 3): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.organizer = :organizer')
            ->andWhere('e.startsAt >= :now')
            ->setParameter('organizer', $organizer)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('e.startsAt', 'ASC')
            ->addOrderBy('e.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /** @return Event[] */
    public function findByOrganizer(User $organizer): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.organizer = :organizer')
            ->setParameter('organizer', $organizer)
            ->orderBy('e.startsAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Event[]
     */
    public function findAvailableByOrganizer(User $organizer): array
    {
        $qb = $this->createQueryBuilder('e')
            ->andWhere('e.organizer = :organizer')
            ->setParameter('organizer', $organizer);

        return $this->addPublicAvailabilityCriteria($qb)
            ->orderBy('e.startsAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Event[]
     */
    public function findByDjProfile(DjProfile $djProfile): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.djProfile = :djProfile')
            ->setParameter('djProfile', $djProfile)
            ->orderBy('e.startsAt', 'DESC')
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

        $this->addPublicAvailabilityCriteria($qb);

        $genres = $filters['genres'] ?? [];
        if ($genres instanceof Collection) {
            $genres = $genres->toArray();
        }

        if ($genres !== []) {
            $qb
                ->distinct()
                ->join('e.genres', 'g')
                ->andWhere('g IN (:genres)')
                ->setParameter('genres', $genres);
        }

        if (!empty($filters['types'])) {
            $qb
                ->andWhere('e.type IN (:types)')
                ->setParameter('types', $filters['types']);
        }

        $location = trim((string) ($filters['location'] ?? ''));
        if ($location !== '') {
            $qb
                ->andWhere('LOWER(e.location) LIKE :location')
                ->setParameter('location', '%' . mb_strtolower($location) . '%');
        }

        if (($filters['dateFrom'] ?? null) instanceof \DateTimeInterface) {
            $qb
                ->andWhere('e.startsAt >= :dateFrom')
                ->setParameter('dateFrom', $filters['dateFrom']);
        }

        if (($filters['dateTo'] ?? null) instanceof \DateTimeImmutable) {
            $qb
                ->andWhere('e.startsAt < :dateTo')
                ->setParameter('dateTo', $filters['dateTo']->modify('+1 day'));
        }

        return $qb
            ->orderBy('e.startsAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    private function addPublicAvailabilityCriteria(QueryBuilder $qb): QueryBuilder
    {
        return $qb
            ->andWhere('e.status = :availableStatus')
            ->andWhere('e.djProfile IS NULL')
            ->andWhere('e.startsAt >= :now')
            ->setParameter('availableStatus', Event::STATUS_AVAILABLE)
            ->setParameter('now', new \DateTimeImmutable());
    }
}
