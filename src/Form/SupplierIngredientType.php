<?php

namespace App\Form;

use App\Entity\Ingredient;
use App\Entity\SupplierIngredient;
use App\Enum\UnitOfMeasure;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SupplierIngredientType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('ingredient', EntityType::class, ['label' => 'Ingrédient', 'class' => Ingredient::class, 'choice_label' => 'name', 'placeholder' => 'Choisir...'])
            ->add('purchaseUnit', EnumType::class, ['label' => 'Unité d\'achat', 'class' => UnitOfMeasure::class, 'choice_label' => fn (UnitOfMeasure $u) => $u->value, 'required' => false])
            ->add('lastPrice', NumberType::class, ['label' => 'Dernier prix (MAD)', 'scale' => 4, 'required' => false, 'html5' => true, 'attr' => ['step' => '0.0001']]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => SupplierIngredient::class]);
    }
}
