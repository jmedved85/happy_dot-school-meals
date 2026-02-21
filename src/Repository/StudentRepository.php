<?php

namespace App\Repository;

use App\Entity\Student;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Student>
 */
class StudentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Student::class);
    }

    /**
     * @return array<int, Student>
     */
    public function getStudentsByLastNameAsc(int $schoolClassId): array
    {
        $students = $this->createQueryBuilder('s')
            ->andWhere('s.schoolClass = :schoolClassId')
            ->andWhere('s.active = :active')
            ->setParameter('schoolClassId', $schoolClassId)
            ->setParameter('active', true)
            ->getQuery()
            ->getResult()
        ;

        // Sort students by last name using Croatian locale
        $collator = new \Collator('hr_HR');
        usort($students, function ($a, $b) use ($collator) {
            return $collator->compare($a->getLastName(), $b->getLastName());
        });

        return $students;
    }

    //    /**
    //     * @return Student[] Returns an array of Student objects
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

    //    public function findOneBySomeField($value): ?Student
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
