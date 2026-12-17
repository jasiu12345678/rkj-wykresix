<?php

namespace App\Repository;

use App\Entity\Measurement;
use App\Entity\Workbook;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Measurement>
 */
class MeasurementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Measurement::class);
    }

    /**
     * @return list<Measurement>
     */
    public function findNewestFirst(Workbook $workbook): array
    {
        return $this->findBy(['workbook' => $workbook], ['measuredAt' => 'DESC', 'id' => 'DESC']);
    }

    /**
     * Data for the chart, oldest first.
     *
     * @param list<Measurement> $newestFirst
     *
     * @return list<array{date: ?string, value: float, note: ?string}>
     */
    public function toChartPoints(array $newestFirst): array
    {
        return array_map(
            static fn (Measurement $measurement): array => [
                'date' => $measurement->getMeasuredAt()?->format('Y-m-d'),
                'value' => (float) $measurement->getValue(),
                'note' => $measurement->getNote(),
            ],
            array_reverse($newestFirst)
        );
    }

//    /**
//     * @return Measurement[] Returns an array of Measurement objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('m')
//            ->andWhere('m.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('m.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Measurement
//    {
//        return $this->createQueryBuilder('m')
//            ->andWhere('m.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
