<?php

namespace App\Form;

use App\Entity\Preparation;
use App\Enum\UnitOfMeasure;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PreparationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Nom'])
            ->add('yieldQuantity', NumberType::class, ['label' => 'Quantité produite', 'scale' => 4, 'html5' => true, 'attr' => ['step' => '0.0001']])
            ->add('yieldUnit', EnumType::class, ['label' => 'Unité produite', 'class' => UnitOfMeasure::class, 'choice_label' => fn (UnitOfMeasure $u) => $u->value])
            ->add('instructions', TextareaType::class, ['label' => 'Instructions', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Preparation::class]);
    }
}
