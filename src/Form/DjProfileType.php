<?php

namespace App\Form;

use App\Entity\DjProfile;
use App\Entity\Genre;
use Doctrine\ORM\EntityRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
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
            ->add('genres', EntityType::class, [
                'class' => Genre::class,
                'choice_label' => 'name',
                'group_by' => fn (Genre $genre): string => $genre->getFamily()?->getName() ?? 'Autres',
                'query_builder' => fn (EntityRepository $repository) => $repository->createQueryBuilder('genre')
                    ->leftJoin('genre.family', 'family')
                    ->addSelect('family')
                    ->orderBy('family.name', 'ASC')
                    ->addOrderBy('genre.name', 'ASC'),
                'choice_attr' => fn (Genre $genre): array => [
                    'data-color' => $genre->getColor() ?? $genre->getFamily()?->getColor() ?? '#64748b',
                    'data-family' => $genre->getFamily()?->getName() ?? 'Autres',
                ],
                'label' => 'Genres',
                'required' => false,
                'multiple' => true,
                'expanded' => true,
                'by_reference' => false,
            ])
            ->add('location', TextType::class, [
                'label' => 'Ville / zone',
                'required' => false,
            ])
            ->add('photoFile', FileType::class, [
                'label' => 'Photo de profil',
                'required' => false,
                'mapped' => false,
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
                'required' => false,
                'attr' => ['placeholder' => 'https://soundcloud.com/...'],
            ])
            ->add('youtube', TextType::class, [
                'label' => 'YouTube',
                'required' => false,
                'attr' => ['placeholder' => 'https://youtube.com/...'],
            ])
            ->add('instagram', TextType::class, [
                'label' => 'Instagram',
                'required' => false,
                'attr' => ['placeholder' => 'https://instagram.com/...'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => DjProfile::class,
        ]);
    }
}
