<?php

namespace App\Form;

use App\Entity\SchoolClass;
use App\Entity\Student;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

class StudentEditFormType extends AbstractType
{
    public function __construct(private TranslatorInterface $translator)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => $this->translator->trans('first_name'),
                'attr' => ['class' => 'form-control'],
            ])
            ->add('lastName', TextType::class, [
                'label' => $this->translator->trans('last_name'),
                'attr' => ['class' => 'form-control'],
            ])
            ->add('schoolClass', EntityType::class, [
                'label' => $this->translator->trans('school_class'),
                'class' => SchoolClass::class,
                'choice_label' => 'name',
                'query_builder' => function (EntityRepository $er) {
                    return $er->createQueryBuilder('sc')
                        ->orderBy('sc.name', 'ASC')
                    ;
                },
                'attr' => ['class' => 'form-control'],
            ])
            /* (De)activation on School class page */
            // ->add('active', CheckboxType::class, [
            //     'label' => $this->translator->trans('active'),
            //     'required' => false,
            // ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Student::class,
        ]);
    }
}
