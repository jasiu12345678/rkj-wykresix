<?php

namespace App\Tests;

use App\Entity\ResetPasswordRequest;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

trait CreatesUser
{
    // starts from an empty users table, so tests don't depend on each other
    private function createUser(string $email = 'jan@example.com', string $password = 'tajnehaslo123'): User
    {
        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);

        $em->createQuery('DELETE FROM '.ResetPasswordRequest::class)->execute();
        foreach ($em->getRepository(User::class)->findAll() as $existing) {
            $em->remove($existing);
        }
        // flush now: in one flush Doctrine would insert the new user before deleting the old one
        $em->flush();

        $user = new User();
        $user->setEmail($email);
        $user->setPassword($container->get(UserPasswordHasherInterface::class)->hashPassword($user, $password));

        $em->persist($user);
        $em->flush();

        return $user;
    }
}
