<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Dish;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DishType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Nom'])
            ->add('category', EntityType::class, ['label' => 'Catégorie', 'class' => Category::class, 'choice_label' => 'name', 'required' => false, 'placeholder' => 'Aucune'])
            ->add('description', TextareaType::class, ['label' => 'Description', 'required' => false])
            ->add('price', NumberType::class, ['label' => 'Prix (MAD)', 'scale' => 4, 'html5' => true, 'attr' => ['step' => '0.0001']])
            ->add('preparationMinutes', IntegerType::class, ['label' => 'Temps de préparation (min)', 'required' => false])
            ->add('instructions', TextareaType::class, ['label' => 'Instructions', 'required' => false])
            ->add('active', CheckboxType::class, ['label' => 'Actif', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Dish::class]);
    }
}
