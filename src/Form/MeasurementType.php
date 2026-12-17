<?php

namespace App\Form;

use App\Entity\Measurement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Constraints\Sequentially;

class MeasurementType extends AbstractType
{
    /**
     * Today's calendar day in Poland, as midnight in PHP's default timezone, like the dates loaded by Doctrine.
     */
    public static function today(): \DateTimeImmutable
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Warsaw'));

        return new \DateTimeImmutable($now->format('Y-m-d'));
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $today = self::today();

        $builder
            ->add('measuredAt', DateType::class, [
                'label' => 'Data',
                'input' => 'datetime_immutable',
                'invalid_message' => 'Podaj poprawną datę.',
                'attr' => ['max' => $today->format('Y-m-d')],
                // setMeasuredAt() does not accept null; an empty field is reported by NotNull below
                'setter' => static function (Measurement $measurement, ?\DateTimeImmutable $date): void {
                    if (null !== $date) {
                        $measurement->setMeasuredAt($date);
                    }
                },
                'constraints' => [
                    new NotNull(message: 'Podaj datę pomiaru.'),
                    new LessThanOrEqual(value: $today, message: 'Data pomiaru nie może być z przyszłości.'),
                ],
            ])
            // accepts both a comma and a dot
            ->add('value', NumberType::class, [
                'label' => 'Wartość',
                'input' => 'string',
                'invalid_message' => 'Wartość pomiaru musi być liczbą.',
                'attr' => ['placeholder' => '0,00'],
                // setValue() does not accept null; '' is reported by NotBlank in the entity
                'setter' => static function (Measurement $measurement, ?string $value): void {
                    $measurement->setValue($value ?? '');
                },
                'constraints' => [
                    new Sequentially([
                        // the column is DECIMAL(12, 2)
                        new Range(
                            notInRangeMessage: 'Wartość musi być liczbą od {{ min }} do {{ max }}.',
                            min: -9999999999,
                            max: 9999999999,
                        ),
                        new Regex(
                            pattern: '/^-?\d+(\.\d{1,2})?$/',
                            message: 'Podaj najwyżej 2 miejsca po przecinku.',
                        ),
                    ]),
                ],
            ])
            // max length comes from the entity
            ->add('note', TextType::class, [
                'label' => 'Notatka (opcjonalnie)',
                'required' => false,
                'attr' => ['placeholder' => 'np. rano, na czczo'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Measurement::class,
        ]);
    }
}
