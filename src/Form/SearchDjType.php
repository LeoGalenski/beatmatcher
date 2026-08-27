<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Genre;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class SearchDjType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('location', TextType::class, [
                'label' => 'Lieu',
                'required' => false,
                'attr' => ['placeholder' => 'Paris, Lyon...'],
            ])
            ->add('genres', EntityType::class, [
                'class' => Genre::class,
                'choice_label' => 'name',
                'query_builder' => fn (EntityRepository $repository) => $repository->createQueryBuilder('genre')
                    ->leftJoin('genre.family', 'family')
                    ->addSelect('family')
                    ->orderBy('family.name', 'ASC')
                    ->addOrderBy('genre.name', 'ASC'),
                'group_by' => fn (Genre $genre): string => $genre->getFamily()?->getName() ?? 'Autres',
                'choice_attr' => fn (Genre $genre): array => [
                    'data-color' => $genre->getColor() ?? $genre->getFamily()?->getColor() ?? '#64748b',
                    'data-family' => $genre->getFamily()?->getName() ?? 'Autres',
                ],
                'label' => 'Genres',
                'required' => false,
                'multiple' => true,
                'expanded' => true,
                'by_reference' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_protection' => false,
            'method' => 'GET',
        ]);
    }
}
