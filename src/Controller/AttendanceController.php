<?php

namespace App\Controller;

use App\Entity\LunchAttendance;
use App\Entity\SchoolClass;
use App\Entity\SnackAttendance;
use App\Entity\Student;
use App\Form\AttendanceFormType;
use App\Repository\LunchAttendanceRepository;
use App\Repository\SnackAttendanceRepository;
use App\Repository\StudentRepository;
use App\Service\AttendanceService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class AttendanceController extends AbstractController
{
    #[Route('/attendance/{id}', name: 'app_attendance')]
    public function attendanceAction(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
        AttendanceService $attendanceService,
        LoggerInterface $logger,
    ): Response {
        /** @var StudentRepository $studentRepository */
        $studentRepository = $entityManager->getRepository(Student::class);

        /** @var SnackAttendanceRepository $snackAttendanceRepository */
        $snackAttendanceRepository = $entityManager->getRepository(SnackAttendance::class);

        /** @var LunchAttendanceRepository $lunchAttendanceRepository */
        $lunchAttendanceRepository = $entityManager->getRepository(LunchAttendance::class);

        $schoolClass = $entityManager->getRepository(SchoolClass::class)->find($id);

        if (!$schoolClass) {
            throw $this->createNotFoundException('The school class does not exist');
        }

        $activeStudents = $studentRepository->getStudentsByLastNameAsc($schoolClass->getId());
        $totalStudents = $studentRepository->findBy(['schoolClass' => $schoolClass]);

        // Calculate the midpoint to split the students into two groups
        $midpoint = (int) ceil(count($activeStudents) / 2);
        $studentsGroup1 = array_slice($activeStudents, 0, $midpoint);
        $studentsGroup2 = array_slice($activeStudents, $midpoint);

        $isRecorded = $schoolClass->getLastSubmittedAt() && $schoolClass->getLastSubmittedAt()->format('Y-m-d')
            === (new \DateTime('now', new \DateTimeZone('Europe/Berlin')))->format('Y-m-d');

        if ($isRecorded) {
            $snackAttendance = $snackAttendanceRepository
                ->findBy(['schoolClass' => $schoolClass, 'dateTime' => $schoolClass->getLastSubmittedAt()]);
            $lunchAttendances = $lunchAttendanceRepository
                ->getLastLunchAttendances($schoolClass, $schoolClass->getLastSubmittedAt());
        }

        if ($request->query->get('reset')) {
            $selectedDate = null;
        } else {
            $selectedDate = $request->query->get('date');
        }

        if ($selectedDate) {
            $selectedDate = \DateTime::createFromFormat('d. m. Y.', $selectedDate);

            if ($selectedDate) {
                $snackAttendance = $snackAttendanceRepository->getSnackAttendanceOnDate($schoolClass, $selectedDate);
                $lunchAttendances = $lunchAttendanceRepository
                    ->getLunchAttendancesOnDate($schoolClass, $selectedDate);
            }
        }

        $form = $this->createForm(AttendanceFormType::class, null, [
            'students' => $activeStudents,
            'totalStudents' => $totalStudents,
            'snackAttendance' => $snackAttendance[0] ?? null,
            'lunchAttendances' => $lunchAttendances ?? [],
            'schoolClassCategory' => $schoolClass->getCategory(),
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $dateTime = $selectedDate ?? new \DateTime('now', new \DateTimeZone('Europe/Berlin'));

            if ($form->has('snackCount')) {
                $snackCount = $form->get('snackCount')->getData() ?? null;
            } else {
                $snackCount = null;
            }

            $formData = $form->getData();

            try {
                $attendanceService->handleAttendance(
                    $schoolClass,
                    $dateTime,
                    $snackCount,
                    $activeStudents,
                    $formData,
                    $isRecorded
                );
            } catch (\Exception $e) {
                $logger->error('Error handling attendance', [
                    'exception' => $e,
                    'schoolClass' => $schoolClass->getId(),
                    'dateTime' => $dateTime->format('Y-m-d H:i:s'),
                ]);

                $this->addFlash('danger', $translator->trans('flash_error'));

                return $this->redirectToRoute('app_attendance', ['id' => $schoolClass->getId()]);
            }

            $this->addFlash('success', $translator->trans(
                'flash_class_recorded',
                ['{{ class_name }}' => $schoolClass->getName()]
            ));

            if ($selectedDate) {
                return $this->redirectToRoute('app_attendance',
                    ['id' => $schoolClass->getId(), 'date' => $selectedDate->format('d. m. Y.')]);
            }

            return $this->redirectToRoute('app_home');
        }

        return $this->render('attendance/show.html.twig', [
            'schoolClass' => $schoolClass,
            'students' => $activeStudents,
            'studentsGroup1' => $studentsGroup1,
            'studentsGroup2' => $studentsGroup2,
            'form' => $form->createView(),
            'selectedDate' => $selectedDate ? $selectedDate->format('d. m. Y.')
                : (new \DateTime('now', new \DateTimeZone('Europe/Berlin')))->format('d. m. Y.'),
        ]);
    }
}
