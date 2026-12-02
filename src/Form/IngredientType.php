<?php

namespace App\Form;

use App\Entity\Ingredient;
use App\Enum\UnitOfMeasure;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class IngredientType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Nom'])
            ->add('description', TextareaType::class, ['label' => 'Description', 'required' => false])
            ->add('baseUnit', EnumType::class, ['label' => 'Unité de base', 'class' => UnitOfMeasure::class, 'choice_label' => fn (UnitOfMeasure $u) => $u->value])
            ->add('currentStock', NumberType::class, ['label' => 'Stock actuel', 'scale' => 4, 'html5' => true, 'attr' => ['step' => '0.0001']])
            ->add('minStock', NumberType::class, ['label' => 'Stock minimum', 'scale' => 4, 'html5' => true, 'attr' => ['step' => '0.0001']])
            ->add('avgUnitCost', NumberType::class, ['label' => 'Coût unitaire moyen (MAD)', 'scale' => 4, 'html5' => true, 'attr' => ['step' => '0.0001']])
            ->add('active', CheckboxType::class, ['label' => 'Actif', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Ingredient::class]);
    }
}
