<?php

namespace App\Service;

use App\Entity\LunchAttendance;
use App\Entity\SchoolClass;
use App\Entity\SnackAttendance;
use App\Entity\Student;
use App\Repository\LunchAttendanceRepository;
use App\Repository\SnackAttendanceRepository;
use Doctrine\ORM\EntityManagerInterface;

class AttendanceService
{
    private EntityManagerInterface $entityManager;
    private SnackAttendanceRepository $snackAttendanceRepository;
    private LunchAttendanceRepository $lunchAttendanceRepository;

    public function __construct(
        EntityManagerInterface $entityManager,
        SnackAttendanceRepository $snackAttendanceRepository,
        LunchAttendanceRepository $lunchAttendanceRepository,
    ) {
        $this->entityManager = $entityManager;
        $this->snackAttendanceRepository = $snackAttendanceRepository;
        $this->lunchAttendanceRepository = $lunchAttendanceRepository;
    }

    /**
     * @param Student[]                      $activeStudents
     * @param array<string, bool|int|string> $formData
     */
    public function handleAttendance(
        SchoolClass $schoolClass,
        \DateTime $dateTime,
        ?int $snackCount,
        array $activeStudents,
        array $formData,
        bool $isRecorded,
    ): void {
        $today = new \DateTime('today', new \DateTimeZone('Europe/Berlin'));

        if ($isRecorded) {
            if ($schoolClass->getLastSubmittedAt()->format('Y-m-d') === $dateTime->format('Y-m-d')) {
                $snackAttendance = $this->snackAttendanceRepository
                    ->findBy(['schoolClass' => $schoolClass, 'dateTime' => $schoolClass->getLastSubmittedAt()]);

                if ($snackAttendance) {
                    $this->entityManager->remove($snackAttendance[0]);
                }

                $lunchAttendances = $this->lunchAttendanceRepository
                    ->getLastLunchAttendances($schoolClass, $schoolClass->getLastSubmittedAt());

                if ($lunchAttendances) {
                    foreach ($lunchAttendances as $attendance) {
                        $this->entityManager->remove($attendance);
                    }
                }
            }
        }

        if ($snackCount) {
            $snackAttendance = [];

            if ($dateTime->format('Y-m-d') !== $today->format('Y-m-d')) {
                $snackAttendance = $this->snackAttendanceRepository->getSnackAttendanceOnDate($schoolClass, $dateTime);
            }

            if ($snackAttendance) {
                if ($snackAttendance[0]->getStudentNumber() !== $snackCount) {
                    $snackAttendance[0]->setStudentNumber($snackCount);
                    $snackAttendance[0]->setDateTime($dateTime);

                    $this->entityManager->persist($snackAttendance[0]);
                }
            } else {
                $snackAttendance = new SnackAttendance();
                $snackAttendance->setDateTime($dateTime);
                $snackAttendance->setStudentNumber($snackCount);
                $snackAttendance->setSchoolClass($schoolClass);

                $this->entityManager->persist($snackAttendance);
            }
        }

        $existingLunchAttendances = [];

        if ($dateTime->format('Y-m-d') !== $today->format('Y-m-d')) {
            $lunchAttendances = $this->lunchAttendanceRepository->getLunchAttendancesOnDate($schoolClass, $dateTime);

            if ($lunchAttendances) {
                foreach ($lunchAttendances as $attendance) {
                    $existingLunchAttendances[$attendance->getStudent()->getId()] = $attendance;
                }
            }
        }

        foreach ($activeStudents as $student) {
            $lunchField = 'lunch_' . $student->getId();
            $isAttendingLunch = $formData[$lunchField];

            if (isset($existingLunchAttendances[$student->getId()])) {
                $existingLunchAttendance = $existingLunchAttendances[$student->getId()];

                if (!$isAttendingLunch) {
                    $this->entityManager->remove($existingLunchAttendance);
                }
            } else {
                if ($isAttendingLunch) {
                    $lunchAttendance = new LunchAttendance();
                    $lunchAttendance->setDateTime($dateTime);
                    $lunchAttendance->setStudent($student);

                    $this->entityManager->persist($lunchAttendance);
                }
            }
        }

        if ($dateTime->format('Y-m-d') == $today->format('Y-m-d')) {
            $schoolClass->setLastSubmittedAt($dateTime);

            $this->entityManager->persist($schoolClass);
        }

        $this->entityManager->flush();
    }
}
