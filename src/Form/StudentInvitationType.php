<?php

namespace App\Form;

use App\Entity\Classe;
use App\Enum\Level;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class StudentInvitationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, [
                'label' => 'Prénom de l\'élève',
                'attr' => [
                    'placeholder' => 'Ex: Marie',
                    'class' => 'form-input'
                ],
                'constraints' => [
                    new NotBlank(message: 'Le prénom est obligatoire'),
                    new Length(
                        min: 2,
                        max: 80,
                        minMessage: 'Le prénom doit contenir au moins {{ limit }} caractères',
                        maxMessage: 'Le prénom ne peut pas dépasser {{ limit }} caractères'
                    ),
                ],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Nom de l\'élève',
                'attr' => [
                    'placeholder' => 'Ex: Dupont',
                    'class' => 'form-input'
                ],
                'constraints' => [
                    new NotBlank(message: 'Le nom est obligatoire'),
                    new Length(
                        min: 2,
                        max: 80,
                        minMessage: 'Le nom doit contenir au moins {{ limit }} caractères',
                        maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères'
                    ),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse email de l\'élève',
                'attr' => [
                    'placeholder' => 'eleve@exemple.com',
                    'class' => 'form-input'
                ],
                'constraints' => [
                    new NotBlank(message: 'L\'email est obligatoire'),
                    new Email(message: 'L\'adresse email n\'est pas valide'),
                ],
                'help' => 'L\'élève recevra un email d\'invitation à cette adresse'
            ])
            ->add('level', EnumType::class, [
                'class' => Level::class,
                'label' => 'Niveau',
                'attr' => ['class' => 'form-input'],
                'placeholder' => 'Sélectionnez un niveau',
                'required' => false,
            ])
            ->add('classe', EntityType::class, [
                'class' => Classe::class,
                'choice_label' => 'name',
                'label' => 'Classe (optionnel)',
                'attr' => ['class' => 'form-input'],
                'placeholder' => 'Aucune classe',
                'required' => false,
                'query_builder' => function ($repository) use ($options) {
                    return $repository->createQueryBuilder('c')
                        ->where('c.teacher = :teacher')
                        ->setParameter('teacher', $options['teacher'])
                        ->orderBy('c.name', 'ASC');
                },
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'teacher' => null,
        ]);
        $resolver->setRequired('teacher');
    }
}
