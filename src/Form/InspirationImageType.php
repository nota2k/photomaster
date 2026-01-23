<?php

namespace App\Form;

use App\Entity\InspirationImage;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

class InspirationImageType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('imageFile', FileType::class, [
                'label' => 'Image',
                'mapped' => false,
                'required' => true,
                'attr' => [
                    'accept' => 'image/*',
                    'class' => 'form-input'
                ],
                'constraints' => [
                    new NotBlank(message: 'Veuillez sélectionner une image'),
                    new File(
                        maxSize: '10M',
                        mimeTypes: [
                            'image/jpeg',
                            'image/png',
                            'image/gif',
                            'image/webp',
                        ],
                        mimeTypesMessage: 'Veuillez télécharger une image valide (JPEG, PNG, GIF ou WebP)'
                    )
                ],
            ])
            ->add('caption', TextareaType::class, [
                'label' => 'Légende',
                'required' => false,
                'attr' => [
                    'rows' => 3,
                    'placeholder' => 'Description de l\'image (optionnel)',
                    'class' => 'form-input'
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => InspirationImage::class,
        ]);
    }
}
