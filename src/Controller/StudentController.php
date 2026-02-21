<?php

namespace App\Controller;

use App\Entity\SchoolClass;
use App\Entity\Student;
use App\Form\AddNewStudentFormType;
use App\Form\StudentEditFormType;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\SubmitButton;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class StudentController extends AbstractController
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    #[Route('/admin/student/{id}', name: 'app_student')]
    public function show(EntityManagerInterface $entityManager, int $id): Response
    {
        $student = $entityManager->getRepository(Student::class)->find($id);

        return $this->render('student/show.html.twig', [
            'student' => $student,
        ]);
    }

    #[Route('/admin/student/new/{classId}', name: 'app_student_new')]
    public function newStudentAction(
        int $classId,
        Request $request,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): Response {
        $student = new Student();
        $schoolClass = $entityManager->getRepository(SchoolClass::class)->find($classId);

        if (!$schoolClass) {
            throw $this->createNotFoundException('School class not found for id ' . $classId);
        }

        $isStudentClassCategory = 'student' === $schoolClass->getCategory();

        $form = $this->createForm(AddNewStudentFormType::class, $student);
        $form->get('classId')->setData($classId);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $student->setSchoolClass($schoolClass);
                $student->setActive(true);

                $now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Zagreb'));
                $student->setCreatedAt($now);
                $student->setUpdatedAt($now);

                $entityManager->persist($student);
                $entityManager->flush();

                $this->addFlash('success',
                    $translator->trans($isStudentClassCategory ? 'student_created' : 'employee_created')
                );

                /** @var SubmitButton $saveAndBackButton */
                $saveAndBackButton = $form->get('save_and_back');

                /** @var SubmitButton $saveAndAddButton */
                $saveAndAddButton = $form->get('save_and_add');

                if ($saveAndBackButton->isClicked()) {
                    return $this->redirectToRoute('app_school_class', ['id' => $classId]);
                }

                if ($saveAndAddButton->isClicked()) {
                    return $this->redirectToRoute('app_student_new', ['classId' => $classId]);
                }
            } catch (\Exception $e) {
                $this->addFlash('error', $translator->trans('student_create_error'));

                $this->logger->error('Error creating student: ' . $e->getMessage(), [
                    'school_class_id' => $classId,
                    'student_data' => [
                        'firstName' => $student->getFirstName(),
                        'lastName' => $student->getLastName(),
                    ],
                    'exception' => $e,
                ]);
            }
        }

        return $this->render('student/new.html.twig', [
            'form' => $form->createView(),
            'isStudentClassCategory' => $isStudentClassCategory,
        ]);
    }

    #[Route('/admin/student/toggle-active/{id}', name: 'app_student_toggle_active', methods: ['POST'])]
    public function toggleActive(Request $request, EntityManagerInterface $entityManager, int $id): Response
    {
        $student = $entityManager->getRepository(Student::class)->find($id);

        if (!$student) {
            throw $this->createNotFoundException('The student does not exist');
        }

        try {
            $student->setUpdatedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Zagreb')));
            $student->setActive('on' === $request->request->get('active'));

            $entityManager->persist($student);
            $entityManager->flush();
        } catch (\Exception $e) {
            $this->logger->error('Error editing student: ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_school_class', ['id' => $student->getSchoolClass()->getId()]);
    }

    #[Route('/admin/student/edit/{id}', name: 'app_student_edit')]
    public function editStudentAction(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): Response {
        $student = $entityManager->getRepository(Student::class)->find($id);

        if (!$student) {
            throw $this->createNotFoundException('No student found for id ' . $id);
        }

        $form = $this->createForm(StudentEditFormType::class, $student);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $student->setUpdatedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Zagreb')));

                $entityManager->flush();

                $this->addFlash('success', $translator->trans('student_edited'));

                return $this->redirectToRoute('app_student_edit', ['id' => $id]);
            } catch (\Exception $e) {
                $this->addFlash('error', $translator->trans('student_edit_error'));

                $this->logger->error('Error editing student: ' . $e->getMessage());
            }
        }

        return $this->render('student/edit.html.twig', [
            'student' => $student,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/student/delete/{id}', name: 'app_student_delete')]
    public function deleteStudentAction(
        int $id,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): Response {
        $student = $entityManager->getRepository(Student::class)->find($id);
        $schoolClassId = $student->getSchoolClass()->getId();
        $isStudentClassCategory = 'student' === $student->getSchoolClass()->getCategory();

        try {
            $student->setActive(false);
            $student->setDeletedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Zagreb')));

            $entityManager->persist($student);
            $entityManager->flush();

            $this->addFlash('success',
                $translator->trans($isStudentClassCategory ? 'student_deleted' : 'employee_deleted')
            );
        } catch (\Exception $e) {
            $this->addFlash('error', 'An error occurred while deleting the student. Please try again later.');

            $this->logger->error('Error deleting student: ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_school_class', ['id' => $schoolClassId], Response::HTTP_SEE_OTHER);
    }
}
