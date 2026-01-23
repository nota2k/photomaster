<?php

namespace App\Form;

use App\Entity\Course;
use App\Enum\Level;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CourseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre',
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Contenu',
                'attr' => ['rows' => 10],
            ])
            ->add('level', ChoiceType::class, [
                'label' => 'Niveau',
                'choices' => Level::cases(),
                'choice_label' => static fn (Level $level) => $level->label(),
                'choice_value' => static fn (?Level $level) => $level?->value,
            ])
            ->add('images', FileType::class, [
                'label' => 'Images (optionnel)',
                'mapped' => false,
                'required' => false,
                'multiple' => true,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Course::class,
        ]);
    }
}
