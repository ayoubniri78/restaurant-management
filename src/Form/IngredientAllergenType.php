<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Regex;

/**
 * Unmapped form used on the ingredient edit page to fetch an Open Food Facts
 * sheet and to maintain the manager's manual allergen override.
 */
class IngredientAllergenType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('barcode', TextType::class, [
                'label' => 'Code-barres Open Food Facts',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Ex. 3017620422003',
                    'inputmode' => 'numeric',
                    'autocomplete' => 'off',
                ],
                'help' => '8 à 14 chiffres. Laisser vide pour ne pas interroger l\'API.',
                'constraints' => [
                    new Regex(
                        pattern: '/^(?:\d{8,14})?$/',
                        message: 'Le code-barres doit contenir 8 à 14 chiffres.',
                    ),
                ],
            ])
            ->add('manualAllergens', TextType::class, [
                'label' => 'Allergènes manuels',
                'required' => false,
                'help' => 'Séparés par des virgules. Ils complètent la fiche Open Food Facts.',
                'constraints' => [new Length(max: 500)],
            ])
            ->add('noAllergens', CheckboxType::class, [
                'label' => 'Aucun allergène connu pour cet ingrédient',
                'required' => false,
                'help' => 'Déclaration explicite du gérant. À ne cocher que si l\'absence d\'allergène a été vérifiée.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => null]);
    }
}
