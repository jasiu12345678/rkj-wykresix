<?php

namespace App\Form;

use App\Entity\Workbook;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Range;

class WorkbookType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Nazwa',
                'help' => 'Wymagana, maks. 100 znaków.',
                // an empty field must reach the NotBlank rule as '', setTitle() does not accept null
                'empty_data' => '',
                'attr' => ['placeholder' => 'np. Waga'],
            ])
            ->add('unit', TextType::class, [
                'label' => 'Jednostka',
                'required' => false,
                'attr' => ['placeholder' => 'np. kg, cm'],
            ])
            // accepts both a comma and a dot
            ->add('targetValue', NumberType::class, [
                'label' => 'Cel',
                'help' => 'Pojawi się na wykresie jako przerywana linia.',
                'required' => false,
                'input' => 'string',
                'scale' => 2,
                'invalid_message' => 'Cel musi być liczbą.',
                'attr' => ['placeholder' => 'np. 70,00'],
                'constraints' => [
                    // the column is DECIMAL(12, 2)
                    new Range(
                        notInRangeMessage: 'Cel musi być liczbą od {{ min }} do {{ max }}.',
                        min: -9999999999,
                        max: 9999999999,
                    ),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Workbook::class,
        ]);
    }
}
