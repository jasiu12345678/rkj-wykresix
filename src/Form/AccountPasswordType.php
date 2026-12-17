<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;

/**
 * FR-10: the new password fields come from ChangePasswordFormType (password reset),
 * the account page also asks for the current password.
 */
class AccountPasswordType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('currentPassword', PasswordType::class, [
                'label' => 'Obecne hasło',
                'mapped' => false,
                // show it above the inherited fields
                'priority' => 1,
                'attr' => ['autocomplete' => 'current-password'],
                'constraints' => [
                    new UserPassword(message: 'Obecne hasło jest nieprawidłowe.'),
                ],
            ])
        ;
    }

    public function getParent(): string
    {
        return ChangePasswordFormType::class;
    }
}
