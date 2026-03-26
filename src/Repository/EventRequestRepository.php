<?php
declare(strict_types=1);

namespace App\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\EventRequest;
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

    /**
     * @return EventRequest[]
     */
    public function findPendingInvitationsForDjProfile(DjProfile $djProfile): array
    {
        return $this->createQueryBuilder('er')
            ->andWhere('er.djProfile = :djProfile')
            ->andWhere('er.type = :type')
            ->andWhere('er.status = :status')
            ->setParameter('djProfile', $djProfile)
            ->setParameter('type', EventRequest::TYPE_INVITATION)
            ->setParameter('status', EventRequest::STATUS_PENDING)
            ->orderBy('er.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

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
            ->setParameter('organizer', $organizer)
            ->setParameter('type', EventRequest::TYPE_APPLICATION)
            ->setParameter('status', EventRequest::STATUS_PENDING)
            ->orderBy('er.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
