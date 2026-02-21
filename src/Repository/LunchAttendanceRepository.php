<?php

namespace App\Repository;

use App\Entity\LunchAttendance;
use App\Entity\SchoolClass;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LunchAttendance>
 */
class LunchAttendanceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LunchAttendance::class);
    }

    /**
     * @return array<int, LunchAttendance>
     */
    public function getLastLunchAttendances(SchoolClass $schoolClass, \DateTimeInterface $dateTime): array
    {
        return $this->createQueryBuilder('la')
            ->innerJoin('la.student', 's')
            ->andWhere('s.schoolClass = :schoolClass')
            ->andWhere('la.dateTime = :dateTime')
            ->setParameter('schoolClass', $schoolClass)
            ->setParameter('dateTime', $dateTime)
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return array<int, LunchAttendance>
     */
    public function getLunchAttendancesOnDate(SchoolClass $schoolClass, \DateTime $dateTime): array
    {
        $startDate = (clone $dateTime)->setTime(0, 0, 0);
        $endDate = (clone $dateTime)->setTime(23, 59, 59);

        return $this->createQueryBuilder('la')
            ->innerJoin('la.student', 's')
            ->andWhere('s.schoolClass = :schoolClass')
            ->andWhere('la.dateTime BETWEEN :date_start AND :date_end')
            ->setParameter('schoolClass', $schoolClass)
            ->setParameter('date_start', $startDate)
            ->setParameter('date_end', $endDate)
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return array<int, array{date: string, studentCount: int}>
     */
    public function countByDate(): array
    {
        $queryBuilder = $this->createQueryBuilder('l')
            ->select('DATE(l.dateTime) as date', 'COUNT(l.id) as studentCount')
            ->where('l.isArchived = 0')
            ->groupBy('date')
            ->orderBy('date', 'DESC')
        ;

        return $queryBuilder->getQuery()->getResult();
    }

    /**
     * @return array<int, array{firstName: string, lastName: string, schoolClassName: string, attendanceCount: string}>
     */
    public function findByMonth(string $month): array
    {
        [$year, $month] = explode('-', $month);
        $startDate = new \DateTime(sprintf('%s-%s-01', $year, $month));
        $endDate = (clone $startDate)->modify('last day of this month')->setTime(23, 59, 59);

        return $this->createQueryBuilder('la')
            ->select('s.firstName, s.lastName, sc.name as schoolClassName, COUNT(la.id) as attendanceCount')
            ->join('la.student', 's')
            ->join('s.schoolClass', 'sc')
            ->andWhere('la.dateTime >= :startDate')
            ->andWhere('la.dateTime <= :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->groupBy('s.id, sc.id')
            ->orderBy('sc.name', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array<string, mixed>
     */
    public function getDailyLunchAttendance(array $filters): array
    {
        $queryBuilder = $this->createQueryBuilder('la')
            ->join('la.student', 's')
            ->join('s.schoolClass', 'sc')
            ->andWhere('sc.name NOT LIKE :class1')
            ->andWhere('sc.name NOT LIKE :class2')
            ->andWhere('sc.name NOT LIKE :class3')
            ->andWhere('la.isArchived = 0')
            ->orderBy('la.dateTime', 'DESC')
            ->addOrderBy('sc.name', 'ASC')
            ->addOrderBy('s.lastName', 'ASC')
            ->addOrderBy('s.firstName', 'ASC')
            ->setParameter('class1', '%1%')
            ->setParameter('class2', '%2%')
            ->setParameter('class3', '%3%')
        ;

        if ($filters['date']) {
            $date = new \DateTime($filters['date']);
            $startDate = (clone $date)->setTime(0, 0, 0);
            $endDate = (clone $date)->setTime(23, 59, 59);

            $queryBuilder
                ->andWhere('la.dateTime BETWEEN :date_start AND :date_end')
                ->setParameter('date_start', $startDate)
                ->setParameter('date_end', $endDate)
            ;
        }

        return [
            'items' => $queryBuilder->getQuery()->getResult(),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array<string, mixed>
     */
    public function getMonthlyLunchAttendance(array $filters): array
    {
        $startDate = null;
        $endDate = null;

        $queryBuilder = $this->createQueryBuilder('la')
            ->select('s.firstName, s.lastName, sc.name as schoolClassName, COUNT(la.id) as attendanceCount')
            ->andWhere('sc.category = :student')
            ->andWhere('la.isArchived = 0')
            ->join('la.student', 's')
            ->join('s.schoolClass', 'sc')
            ->setParameter('student', 'student')
        ;

        if (!empty($filters['month'])) {
            [$year, $month] = explode('-', $filters['month']);
            $startDate = (new \DateTime(sprintf('%s-%s-01', $year, $month)))->setTime(0, 0, 0);
            $endDate = (clone $startDate)->modify('last day of this month')->setTime(23, 59, 59);

            $queryBuilder
                ->andWhere('la.dateTime BETWEEN :month_start AND :month_end')
                ->setParameter('month_start', $startDate)
                ->setParameter('month_end', $endDate)
                ->groupBy('s.id, sc.id, s.firstName, s.lastName, sc.name')
            ;
        }

        $queryBuilder
            ->orderBy('sc.name', 'ASC')
            ->addOrderBy('s.lastName', 'ASC')
            ->addOrderBy('s.firstName', 'ASC')
        ;

        $query = $queryBuilder->getQuery();
        $results = $query->getResult();

        $totalMonthlyAttendanceQueryBuilder = $this->createQueryBuilder('la')
            ->select('COUNT(la.id)')
            ->andWhere('la.dateTime BETWEEN :month_start AND :month_end')
            ->andWhere('la.isArchived = 0')
            ->andWhere('sc.category = :student')
            ->join('la.student', 's')
            ->join('s.schoolClass', 'sc')
            ->setParameter('month_start', $startDate)
            ->setParameter('month_end', $endDate)
            ->setParameter('student', 'student')
        ;

        $totalMonthlyAttendanceQuery = $totalMonthlyAttendanceQueryBuilder->getQuery();
        $totalMonthlyAttendance = $totalMonthlyAttendanceQuery->getSingleScalarResult();

        return [
            'items' => $results,
            'totalMonthlyAttendance' => $totalMonthlyAttendance,
        ];
    }
}
