<?php

namespace App\Controller;

use App\Entity\SchoolClass;
use App\Entity\Student;
use App\Form\AddNewSchoolClassFormType;
use App\Form\SchoolClassEditFormType;
use App\Utils\RegexPatterns;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\SubmitButton;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class SchoolClassController extends AbstractController
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    #[Route('/admin/school_class/new/', name: 'app_school_class_new')]
    public function newSchoolClassAction(
        Request $request,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): Response {
        $schoolClass = new SchoolClass();
        $form = $this->createForm(AddNewSchoolClassFormType::class, $schoolClass);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $schoolClassName = $form->get('name')->getData();

                if (null === $schoolClassName) {
                    throw new \LogicException('School class name cannot be null');
                }

                $isStudentCategory = preg_match(RegexPatterns::STUDENT_CLASS_NAME_PATTERN, $schoolClassName);

                if ($isStudentCategory) {
                    $schoolClass->setCategory('student');
                } else {
                    $schoolClass->setCategory('employee');
                }

                $now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Zagreb'));
                $schoolClass->setCreatedAt($now);
                $schoolClass->setUpdatedAt($now);

                $entityManager->persist($schoolClass);
                $entityManager->flush();

                $this->addFlash('success', $translator->trans('school_class_created'));

                /** @var SubmitButton $saveAndBackButton */
                $saveAndBackButton = $form->get('save_and_back');

                /** @var SubmitButton $saveAndAddButton */
                $saveAndAddButton = $form->get('save_and_add');

                if ($saveAndBackButton->isClicked()) {
                    return $this->redirectToRoute('app_admin');
                }

                if ($saveAndAddButton->isClicked()) {
                    return $this->redirectToRoute('app_school_class_new');
                }
            } catch (\Exception $e) {
                $this->addFlash('error', $translator->trans('school_class_create_error'));

                $this->logger->error('Error creating student: ' . $e->getMessage(), [
                    'school_class_id' => $schoolClass->getId(),
                    'exception' => $e,
                ]);
            }
        }

        return $this->render('school_class/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/school_class/{id}', name: 'app_school_class')]
    public function show(int $id, EntityManagerInterface $entityManager): Response
    {
        $schoolClass = $entityManager->getRepository(SchoolClass::class)->find($id);
        $studentRepository = $entityManager->getRepository(Student::class);

        if (!$schoolClass) {
            throw $this->createNotFoundException('The school class does not exist');
        }

        $students = $studentRepository->findBy([
            'schoolClass' => $schoolClass,
            'deletedAt' => null,
        ]);

        $collator = new \Collator('hr_HR');
        usort($students, function ($a, $b) use ($collator) {
            return $collator->compare($a->getLastName(), $b->getLastName());
        });

        // Calculate the midpoint to split the students into two groups
        $midpoint = (int) ceil(count($students) / 2);
        $studentsGroup1 = array_slice($students, 0, $midpoint);
        $studentsGroup2 = array_slice($students, $midpoint);

        return $this->render('school_class/show.html.twig', [
            'schoolClass' => $schoolClass,
            'students' => $students,
            'studentsGroup1' => $studentsGroup1,
            'studentsGroup2' => $studentsGroup2,
        ]);
    }

    #[Route('/admin/school_class/edit/{id}', name: 'app_school_class_edit')]
    public function editSchoolClassAction(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): Response {
        $schoolClass = $entityManager->getRepository(SchoolClass::class)->find($id);

        if (!$schoolClass) {
            throw $this->createNotFoundException('The school class does not exist');
        }

        $form = $this->createForm(SchoolClassEditFormType::class, $schoolClass);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $schoolClass->setUpdatedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Zagreb')));

                $entityManager->flush();

                $this->addFlash('success', $translator->trans('school_class_updated'));

                return $this->redirectToRoute('app_school_class', ['id' => $schoolClass->getId()]);
            } catch (\Exception $e) {
                $this->addFlash('error', $translator->trans('school_class_edit_error'));

                $this->logger->error('Error editing school class: ' . $e->getMessage());
            }
        }

        return $this->render('school_class/edit.html.twig', [
            'schoolClass' => $schoolClass,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/school_class/delete/{id}', name: 'app_school_class_delete')]
    public function deleteSchoolClassAction(
        int $id,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): Response {
        $schoolClass = $entityManager->getRepository(SchoolClass::class)->find($id);

        if (!$schoolClass) {
            throw $this->createNotFoundException('The school class does not exist');
        }

        try {
            $students = $schoolClass->getStudents();

            foreach ($students as $student) {
                $student->setActive(false);
                $student->setDeletedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Zagreb')));
                $entityManager->persist($student);
            }

            $schoolClass->setDeletedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Zagreb')));

            $entityManager->persist($schoolClass);
            $entityManager->flush();
        } catch (\Exception $e) {
            $this->addFlash('error', 'An error occurred while deleting the school class. Please try again later.');

            $this->logger->error('Error deleting student: ' . $e->getMessage());
        }

        $this->addFlash('success', $translator->trans('school_class_deleted'));

        return $this->redirectToRoute('app_admin');
    }
}
