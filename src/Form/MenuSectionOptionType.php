<?php

namespace App\Form;

use App\Entity\Dish;
use App\Entity\MenuSectionOption;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MenuSectionOptionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('dish', EntityType::class, [
            'label' => 'Plat proposé',
            'class' => Dish::class,
            'choice_label' => 'name',
            'placeholder' => 'Choisir un plat',
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => MenuSectionOption::class]);
    }
}
