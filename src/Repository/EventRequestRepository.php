<?php

declare(strict_types=1);

namespace App\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;
use App\Entity\EventRequest;
use App\Entity\Event;
use App\Entity\User;
use App\Entity\DjProfile;

/**
 * @extends ServiceEntityRepository<EventRequest>
 */
final class EventRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EventRequest::class);
    }

    /** @return EventRequest[] */
    public function findActiveForOrganizer(User $organizer, string $type, int $limit = 3): array
    {
        return $this->activeRequests($type, $limit)
            ->andWhere('e.organizer = :organizer')
            ->setParameter('organizer', $organizer)
            ->getQuery()
            ->getResult();
    }

    /** @return EventRequest[] */
    public function findActiveForDj(DjProfile $dj, string $type, int $limit = 3): array
    {
        return $this->activeRequests($type, $limit)
            ->andWhere('er.djProfile = :dj')
            ->setParameter('dj', $dj)
            ->getQuery()
            ->getResult();
    }

    private function activeRequests(string $type, int $limit): QueryBuilder
    {
        return $this->createQueryBuilder('er')
            ->join('er.event', 'e')->addSelect('e')
            ->andWhere('er.type = :type')
            ->andWhere('er.status = :pending')
            ->andWhere('e.status = :available')
            ->andWhere('e.djProfile IS NULL')
            ->andWhere('e.startsAt >= :now')
            ->setParameter('type', $type)
            ->setParameter('pending', EventRequest::STATUS_PENDING)
            ->setParameter('available', Event::STATUS_AVAILABLE)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('er.createdAt', 'DESC')
            ->addOrderBy('er.id', 'DESC')
            ->setMaxResults($limit);
    }

    public function findBlockingRequest(Event $event, DjProfile $djProfile, string $type): ?EventRequest
    {
        // Une demande en attente bloque les deux sens et doit être traitée en priorité.
        $pendingRequest = $this->findOneBy([
            'event' => $event,
            'djProfile' => $djProfile,
            'status' => EventRequest::STATUS_PENDING,
        ], ['id' => 'DESC']);

        if ($pendingRequest !== null) {
            return $pendingRequest;
        }

        // Une démarche déjà faite bloque le même sens, sauf si elle a été annulée.
        return $this->findOneBy([
            'event' => $event,
            'djProfile' => $djProfile,
            'type' => $type,
            'status' => [EventRequest::STATUS_PENDING, EventRequest::STATUS_ACCEPTED, EventRequest::STATUS_REFUSED],
        ], ['id' => 'DESC']);
    }

    // Propositions (en attente) reçues par un DJ
    /**
     * @return EventRequest[]
     */
    public function findPendingProposalsForDjProfile(DjProfile $djProfile): array
    {
        return $this->createQueryBuilder('er')
            ->join('er.event', 'e')
            ->andWhere('er.djProfile = :djProfile')
            ->andWhere('er.type = :type')
            ->andWhere('er.status = :status')
            ->andWhere('e.status = :eventStatus')
            ->andWhere('e.djProfile IS NULL')
            ->andWhere('e.startsAt >= :now')
            ->setParameter('djProfile', $djProfile)
            ->setParameter('type', EventRequest::TYPE_PROPOSAL)
            ->setParameter('status', EventRequest::STATUS_PENDING)
            ->setParameter('eventStatus', Event::STATUS_AVAILABLE)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('er.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    // Propositions reçues par un DJ
    /**
     * @return EventRequest[]
     */
    public function findProposalsForDjProfile(DjProfile $djProfile): array
    {
        return $this->createQueryBuilder('er')
            ->andWhere('er.djProfile = :djProfile')
            ->andWhere('er.type = :type')
            ->setParameter('djProfile', $djProfile)
            ->setParameter('type', EventRequest::TYPE_PROPOSAL)
            ->orderBy('er.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    // Applications de DJ (en attente) reçues par un organisateur pour un évènement
    /**
     * @return EventRequest[]
     */
    public function findPendingApplicationsForOrganizer(User $organizer): array
    {
        return $this->createQueryBuilder('er')
            ->join('er.event', 'e')
            ->andWhere('e.organizer = :organizer')
            ->andWhere('er.type = :type')
            ->andWhere('er.status = :status')
            ->andWhere('e.status = :eventStatus')
            ->andWhere('e.djProfile IS NULL')
            ->andWhere('e.startsAt >= :now')
            ->setParameter('organizer', $organizer)
            ->setParameter('type', EventRequest::TYPE_APPLICATION)
            ->setParameter('status', EventRequest::STATUS_PENDING)
            ->setParameter('eventStatus', Event::STATUS_AVAILABLE)
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('er.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countPendingForUser(User $user): int
    {
        $qb = $this->createQueryBuilder('er')
            ->select('COUNT(er.id)')
            ->join('er.event', 'e')
            ->andWhere('er.status = :requestStatus')
            ->andWhere('e.status = :eventStatus')
            ->andWhere('e.djProfile IS NULL')
            ->andWhere('e.startsAt >= :now')
            ->setParameter('requestStatus', EventRequest::STATUS_PENDING)
            ->setParameter('eventStatus', Event::STATUS_AVAILABLE)
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('applicationType', EventRequest::TYPE_APPLICATION)
            ->setParameter('user', $user);

        $applications = $qb->expr()->andX(
            'er.type = :applicationType',
            'e.organizer = :user'
        );

        $djProfile = $user->getDjProfile();
        if ($djProfile === null) {
            $qb->andWhere($applications);
        } else {
            $proposals = $qb->expr()->andX(
                'er.type = :proposalType',
                'er.djProfile = :djProfile'
            );

            $qb
                ->andWhere($qb->expr()->orX($applications, $proposals))
                ->setParameter('proposalType', EventRequest::TYPE_PROPOSAL)
                ->setParameter('djProfile', $djProfile);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }


    // Candidatures de DJ reçues par un organisateur pour un évènement
    /**
     * @return EventRequest[]
     */
    public function findApplicationsForOrganizer(User $organizer): array
    {
        return $this->createQueryBuilder('er')
            ->join('er.event', 'e')
            ->andWhere('e.organizer = :organizer')
            ->andWhere('er.type = :type')
            ->setParameter('organizer', $organizer)
            ->setParameter('type', EventRequest::TYPE_APPLICATION)
            ->orderBy('er.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }


    // Applications envoyées par un DJ pour un évènement
    /**
     * @return EventRequest[]
     */
    public function findApplicationsForDjProfile(DjProfile $djProfile): array
    {
        return $this->createQueryBuilder('er')
            ->andWhere('er.djProfile = :djProfile')
            ->andWhere('er.type = :type')
            ->setParameter('djProfile', $djProfile)
            ->setParameter('type', EventRequest::TYPE_APPLICATION)
            ->orderBy('er.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }


    // Propositions envoyées à un DJ par un organisateur
    /**
     * @return EventRequest[]
     */
    public function findProposalsForOrganizer(User $organizer): array
    {
        return $this->createQueryBuilder('er')
            ->join('er.event', 'e')
            ->andWhere('e.organizer = :organizer')
            ->andWhere('er.type = :type')
            ->setParameter('organizer', $organizer)
            ->setParameter('type', EventRequest::TYPE_PROPOSAL)
            ->orderBy('er.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
