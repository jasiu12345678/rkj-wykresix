<?php

namespace App\Repository;

use App\Dto\DateRange;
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
    public function findNewestFirst(Workbook $workbook, DateRange $range): array
    {
        $query = $this->createQueryBuilder('m')
            ->where('m.workbook = :workbook')
            ->setParameter('workbook', $workbook)
            ->orderBy('m.measuredAt', 'DESC')
            ->addOrderBy('m.id', 'DESC');

        if ('' !== $range->from) {
            $query->andWhere('m.measuredAt >= :from')->setParameter('from', $range->from);
        }
        if ('' !== $range->to) {
            $query->andWhere('m.measuredAt <= :to')->setParameter('to', $range->to);
        }

        return $query->getQuery()->getResult();
    }

    /**
     * Data for the chart, oldest first. Without a filter the chart shows the last 30 days (FR-25).
     *
     * @param list<Measurement> $newestFirst
     *
     * @return list<array{date: string, value: float, note: ?string}>
     */
    public function toChartPoints(array $newestFirst, DateRange $range): array
    {
        $from = $range->isEmpty()
            ? (new \DateTimeImmutable('-30 days', new \DateTimeZone('Europe/Warsaw')))->format('Y-m-d')
            : '';

        $points = [];
        foreach (array_reverse($newestFirst) as $measurement) {
            $date = $measurement->getMeasuredAt()->format('Y-m-d');
            if ($date >= $from) {
                $points[] = [
                    'date' => $date,
                    'value' => (float) $measurement->getValue(),
                    'note' => $measurement->getNote(),
                ];
            }
        }

        return $points;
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
