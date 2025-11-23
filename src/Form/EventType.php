<?php

namespace App\Form;

use App\Entity\Event;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;

final class EventType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre de l’évènement',
                'required' => true,
                'attr' => ['maxlength' => 150],
            ])
            ->add('type', TextType::class, [
                'label' => 'Type (club, anniversaire, festival…)',
                'required' => false,
            ])
            ->add('startsAt', DateTimeType::class, [
                'label' => 'Date et heure',
                'widget' => 'single_text',
            ])
            ->add('location', TextType::class, [
                'label' => 'Lieu / ville',
                'required' => true,
            ])
            ->add('guests', IntegerType::class, [
                'label' => 'Nombre de participants',
                'required' => false,
            ])
            ->add('genres', TextType::class, [
                'label' => 'Genres souhaités',
                'required' => false,
                'attr' => ['placeholder' => 'house, techno…'],
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Brief / notes',
                'required' => false,
                'attr' => ['rows' => 4],
            ]);
    }


    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Event::class,
            'csrf_token_id' => 'submit',
            'csrf_protection' => true,
        ]);
    }
}
 
