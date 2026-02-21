<?php

namespace App\Form;

use App\Entity\Student;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

class AddNewStudentFormType extends AbstractType
{
    public function __construct(private TranslatorInterface $translator)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => $this->translator->trans('first_name'),
            ])
            ->add('lastName', TextType::class, [
                'label' => $this->translator->trans('last_name'),
            ])
            ->add('classId', HiddenType::class, [
                'mapped' => false,
            ])
            ->add('save_and_back', SubmitType::class, [
                'label' => $this->translator->trans('save_and_back'),
            ])
            ->add('save_and_add', SubmitType::class, [
                'label' => $this->translator->trans('save_and_add_student'),
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Student::class,
        ]);
    }
}
