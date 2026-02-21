<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Contracts\Translation\TranslatorInterface;

class AttendanceFormType extends AbstractType
{
    public function __construct(private TranslatorInterface $translator)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $studentCount = count($options['totalStudents']);
        $snackAttendance = $options['snackAttendance'];
        $lunchAttendances = $options['lunchAttendances'];
        $snackCount = $snackAttendance ? $snackAttendance->getStudentNumber() : null;
        $schoolClassCategory = $options['schoolClassCategory'];

        $isSnackCountRequired = 'student' === $schoolClassCategory ? true : false;

        if ($isSnackCountRequired) {
            $builder
                ->add('snackCount', IntegerType::class, [
                    'label' => $this->translator->trans('meals_count'),
                    'disabled' => 0 == $studentCount ? true : false,
                    'attr' => [
                        'class' => 'w-25 text-center fw-bold',
                        'min' => 0,
                        'max' => $studentCount,
                        'student-count' => $studentCount,
                    ],
                    'data' => $snackCount,
                    'constraints' => [
                        new NotBlank([
                            'message' => $this->translator->trans('validation_student_number'),
                        ]),
                        new Range([
                            'max' => $studentCount,
                            'maxMessage' => $this->translator->trans(
                                'validation_max_students_message',
                                ['{{ max }}' => $studentCount]
                            ),
                        ]),
                    ],
                ])
            ;
        }

        foreach ($options['students'] as $student) {
            $isLunchChecked = false;

            foreach ($lunchAttendances as $attendance) {
                if ($attendance->getStudent()->getId() === $student->getId()) {
                    $isLunchChecked = true;
                    break;
                }
            }

            $builder->add('lunch_' . $student->getId(), CheckboxType::class, [
                'label' => $student->getFirstName() . ' ' . $student->getLastName(),
                'required' => false,
                'attr' => ['class' => 'form-check-input'],
                'label_attr' => ['class' => 'form-check-label ms-2'],
                'row_attr' => ['class' => 'form-check form-switch'],
                'data' => $isLunchChecked,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'students' => [],
            'totalStudents' => 0,
            'snackAttendance' => [],
            'lunchAttendances' => [],
            'schoolClassCategory' => '',
        ]);
    }
}
