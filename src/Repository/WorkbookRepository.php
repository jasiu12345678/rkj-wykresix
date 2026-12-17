<?php

namespace App\Repository;

use App\Entity\Measurement;
use App\Entity\User;
use App\Entity\Workbook;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Workbook>
 */
class WorkbookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Workbook::class);
    }

    /**
     * FR-13: the user's workbooks with the number of measurements and the latest one, in one query.
     *
     * @return list<array{workbook: Workbook, measurementCount: int, lastValue: ?string, lastMeasuredAt: ?\DateTimeImmutable}>
     */
    public function findSummariesForOwner(User $owner): array
    {
        return $this->createQueryBuilder('w')
            ->select('w AS workbook', 'last.value AS lastValue', 'last.measuredAt AS lastMeasuredAt')
            ->addSelect('(SELECT COUNT(m.id) FROM '.Measurement::class.' m WHERE m.workbook = w) AS measurementCount')
            // "last" is the measurement with no newer one; for the same date the higher id wins
            ->leftJoin('w.measurements', 'last', 'WITH', 'NOT EXISTS (
                SELECT newer.id FROM '.Measurement::class.' newer
                WHERE newer.workbook = w
                AND (newer.measuredAt > last.measuredAt OR (newer.measuredAt = last.measuredAt AND newer.id > last.id))
            )')
            ->where('w.owner = :owner')
            ->setParameter('owner', $owner)
            ->orderBy('w.updatedAt', 'DESC')
            ->addOrderBy('w.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

//    /**
//     * @return Workbook[] Returns an array of Workbook objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('w')
//            ->andWhere('w.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('w.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Workbook
//    {
//        return $this->createQueryBuilder('w')
//            ->andWhere('w.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
