<?php

namespace App\Form;

use App\Entity\Exercise;
use App\Enum\Level;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ExerciseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre',
            ])
            ->add('instructions', TextareaType::class, [
                'label' => 'Description / Consignes',
                'required' => false,
                'empty_data' => '',
                'attr' => [
                    'class' => 'trix-content',
                ],
            ])
            ->add('level', ChoiceType::class, [
                'label' => 'Niveau',
                'choices' => Level::cases(),
                'choice_label' => static fn (Level $level) => $level->label(),
                'choice_value' => static fn (?Level $level) => $level?->value,
            ])
            ->add('dueDate', DateType::class, [
                'label' => 'Date butoir (optionnel)',
                'required' => false,
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'html5' => true,
                'attr' => [
                    'class' => 'date-input',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Exercise::class,
        ]);
    }
}
