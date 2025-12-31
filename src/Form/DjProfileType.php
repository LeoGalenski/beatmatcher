<?php

namespace App\Form;

use App\Entity\DjProfile;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;

final class DjProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $links = $options['links_data'] ?? [];

        $builder
            ->add('stageName', TextType::class, [
                'label' => 'Nom de scène',
                'constraints' => [
                    new NotBlank(message: 'Merci d’indiquer ton nom de scène.'),
                ],
            ])
            ->add('bio', TextareaType::class, [
                'label' => 'Bio',
                'required' => false,
                'attr' => ['rows' => 4],
            ])
            ->add('baseRate', IntegerType::class, [
                'label' => 'Cachet indicatif (€)',
                'required' => false,
                'constraints' => [
                    new Positive(message: 'Le montant doit être positif.'),
                ],
            ])
            ->add('genres', TextType::class, [
                'label' => 'Genres',
                'required' => false,
                'attr' => ['placeholder' => 'house, techno, afro…'],
            ])
            ->add('location', TextType::class, [
                'label' => 'Ville / zone',
                'required' => false,
            ])
            ->add('photoFile', FileType::class, [
                'label' => 'Photo de profil',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '3M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                        ],
                        'mimeTypesMessage' => 'Formats autorisés : JPG, PNG, WEBP.',
                    ]),
                ],
            ])
            ->add('soundcloud', TextType::class, [
                'label' => 'SoundCloud',
                'mapped' => false,
                'required' => false,
                'data' => $links['soundcloud'] ?? null,
                'attr' => ['placeholder' => 'https://soundcloud.com/...'],
            ])
            ->add('youtube', TextType::class, [
                'label' => 'YouTube',
                'mapped' => false,
                'required' => false,
                'data' => $links['youtube'] ?? null,
                'attr' => ['placeholder' => 'https://youtube.com/...'],
            ])
            ->add('instagram', TextType::class, [
                'label' => 'Instagram',
                'mapped' => false,
                'required' => false,
                'data' => $links['instagram'] ?? null,
                'attr' => ['placeholder' => 'https://instagram.com/...'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => DjProfile::class,
            'links_data' => [],
        ]);

        $resolver->setAllowedTypes('links_data', 'array');
    }
}
