<?php

namespace App\Form;

use App\Entity\Ingredient;
use App\Entity\Preparation;
use App\Enum\UnitOfMeasure;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\NotBlank;

class RecipeLineType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('componentType', ChoiceType::class, [
                'label' => 'Type',
                'mapped' => false,
                'choices' => ['Ingrédient' => 'ingredient', 'Préparation' => 'preparation'],
                'data' => 'ingredient',
            ])
            ->add('ingredient', EntityType::class, [
                'label' => 'Ingrédient',
                'class' => Ingredient::class,
                'choice_label' => 'name',
                'required' => false,
                'mapped' => false,
                'placeholder' => 'Choisir un ingrédient',
            ])
            ->add('subPreparation', EntityType::class, [
                'label' => 'Préparation',
                'class' => Preparation::class,
                'choice_label' => 'name',
                'required' => false,
                'mapped' => false,
                'placeholder' => 'Choisir une préparation',
                'choices' => $options['preparation_choices'],
            ])
            ->add('quantity', NumberType::class, [
                'label' => 'Quantité',
                'scale' => 4,
                'html5' => true,
                'mapped' => false,
                'attr' => ['step' => '0.0001', 'min' => '0.0001'],
                'constraints' => [new NotBlank(), new GreaterThan(0)],
            ])
            ->add('unit', EnumType::class, [
                'label' => 'Unité',
                'class' => UnitOfMeasure::class,
                'choice_label' => fn (UnitOfMeasure $u) => $u->value,
                'mapped' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['preparation_choices' => []]);
        $resolver->setAllowedTypes('preparation_choices', 'array');
    }
}
