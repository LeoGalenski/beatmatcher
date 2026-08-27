<?php
declare(strict_types=1);

namespace App\Repository;

use App\Entity\DjProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Collection;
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

    /**
     * @return DjProfile[]
     */
    public function searchDjs(array $filters): array
    {
        $qb = $this->createQueryBuilder('d');

        $genres = $filters['genres'] ?? [];
        if ($genres instanceof Collection) {
            $genres = $genres->toArray();
        }

        if ($genres !== []) {
            $qb
                ->distinct()
                ->join('d.genres', 'genre')
                ->andWhere('genre IN (:genres)')
                ->setParameter('genres', $genres);
        }

        $location = trim((string) ($filters['location'] ?? ''));
        if ($location !== '') {
            $qb
                ->andWhere('LOWER(d.location) LIKE :location')
                ->setParameter('location', '%' . mb_strtolower($location) . '%');
        }

        return $qb
            ->orderBy('d.stageName', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
