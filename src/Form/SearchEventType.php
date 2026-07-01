<?php

namespace App\Form;

use App\Entity\Genre;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class SearchEventType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('types', ChoiceType::class, [
                'label' => 'Nature de l\'évènement',
                'required' => false,
                'choices' => [
                    'Anniversaire' => 'Anniversaire',
                    'Mariage' => 'Mariage',
                    'Entreprise' => 'Entreprise',
                    'Club / bar' => 'Club-bar',
                    'Festival' => 'Festival',
                    'Libre' => 'Libre',
                    'Open deck' => 'Open-deck',
                    'Autre' => 'Autre',
                ],
                'expanded' => true,
                'multiple' => true,
            ])
            ->add('startsAt', DateTimeType::class, [
                'label' => 'Date et heure',
                'widget' => 'single_text',
                'required' => false,
            ])
            ->add('location', TextType::class, [
                'label' => 'Lieu',
                'required' => false,
            ])
            ->add('guests', IntegerType::class, [
                'label' => 'Nombre de participants',
                'required' => false,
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
                'label' => 'Genres souhaités',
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
