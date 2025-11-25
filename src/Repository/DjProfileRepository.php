<?php
declare(strict_types=1);

namespace App\Repository;

use App\Entity\DjProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DjProfile>
 */
final class DjProfileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DjProfile::class);
    }

    /**
     * @return DjProfile[]
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('d')
            ->orderBy('d.stageName', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
