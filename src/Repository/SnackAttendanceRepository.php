<?php

namespace App\Repository;

use App\Entity\SchoolClass;
use App\Entity\SnackAttendance;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SnackAttendance>
 */
class SnackAttendanceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SnackAttendance::class);
    }

    /**
     * @return array<int, array{date: string, studentCount: string}>
     */
    public function countByDate(): array
    {
        $queryBuilder = $this->createQueryBuilder('s')
            ->select('DATE(s.dateTime) as date', 'SUM(s.studentNumber) as studentCount')
            ->where('s.isArchived = 0')
            ->groupBy('date')
            ->orderBy('date', 'DESC')
        ;

        return $queryBuilder->getQuery()->getResult();
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array<string, array<int, mixed>>
     */
    public function getDailySnackAttendance(array $filters): array
    {
        $queryBuilder = $this->createQueryBuilder('sa')
            ->join('sa.schoolClass', 'sc')
            ->where('sa.isArchived = 0')
            ->orderBy('sa.dateTime', 'DESC')
            ->addOrderBy('sc.name', 'ASC')
        ;

        if ($filters['date']) {
            $date = new \DateTime($filters['date']);
            $startDate = (clone $date)->setTime(0, 0, 0);
            $endDate = (clone $date)->setTime(23, 59, 59);

            $queryBuilder
                ->andWhere('sa.dateTime BETWEEN :date_start AND :date_end')
                ->setParameter('date_start', $startDate)
                ->setParameter('date_end', $endDate)
            ;
        }

        return [
            'items' => $queryBuilder->getQuery()->getResult(),
        ];
    }

    /**
     * @return array<int, SnackAttendance>
     */
    public function getSnackAttendanceOnDate(SchoolClass $schoolClass, \DateTime $dateTime): array
    {
        $startDate = (clone $dateTime)->setTime(0, 0, 0);
        $endDate = (clone $dateTime)->setTime(23, 59, 59);

        return $this->createQueryBuilder('sa')
            ->where('sa.schoolClass = :schoolClass')
            ->andWhere('sa.dateTime BETWEEN :date_start AND :date_end')
            ->setParameter('schoolClass', $schoolClass)
            ->setParameter('date_start', $startDate)
            ->setParameter('date_end', $endDate)
            ->getQuery()
            ->getResult()
        ;
    }

    //    /**
    //     * @return SnackAttendance[] Returns an array of SnackAttendance objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('s.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?SnackAttendance
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
