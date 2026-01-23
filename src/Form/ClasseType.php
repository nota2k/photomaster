<?php

namespace App\Form;

use App\Entity\Classe;
use App\Enum\Level;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ClasseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom de la classe',
                'attr' => ['placeholder' => 'Ex: Débutants 2026, Groupe A...'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description (optionnel)',
                'required' => false,
                'attr' => ['rows' => 3, 'placeholder' => 'Description de la classe...'],
            ])
            ->add('level', ChoiceType::class, [
                'label' => 'Niveau',
                'choices' => Level::cases(),
                'choice_label' => static fn (Level $level) => $level->label(),
                'choice_value' => static fn (?Level $level) => $level?->value,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Classe::class,
        ]);
    }
}
