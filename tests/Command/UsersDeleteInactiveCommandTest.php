<?php

namespace App\Tests\Command;

use App\Entity\ResetPasswordRequest;
use App\Entity\User;
use App\Tests\CreatesUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class UsersDeleteInactiveCommandTest extends KernelTestCase
{
    use CreatesUser;

    private EntityManagerInterface $em;
    private CommandTester $command;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->command = new CommandTester((new Application(self::$kernel))->find('app:users:delete-inactive'));

        // createUser() empties the table first, so the other users are added after it
        $this->createUser('aktywny@example.com');
        $this->addUser('stary@example.com', lastLoginAt: '-7 months');
        $this->addUser('nigdy@example.com', createdAt: '-7 months');
        $this->addUser('nowy@example.com');
    }

    public function testDeletesOnlyAccountsInactiveForSixMonths(): void
    {
        $this->command->execute([]);

        $this->command->assertCommandIsSuccessful();
        self::assertSame(['aktywny@example.com', 'nowy@example.com'], $this->remainingEmails());
    }

    public function testPendingPasswordResetDoesNotBlockDeleting(): void
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'stary@example.com']);
        $this->em->persist(new ResetPasswordRequest($user, new \DateTimeImmutable('-6 months'), 'selector', 'hash'));
        $this->em->flush();

        $this->command->execute([]);

        $this->command->assertCommandIsSuccessful();
        self::assertSame(['aktywny@example.com', 'nowy@example.com'], $this->remainingEmails());
    }

    public function testDryRunDeletesNothing(): void
    {
        $this->command->execute(['--dry-run' => true]);

        $this->command->assertCommandIsSuccessful();
        self::assertStringContainsString('stary@example.com', $this->command->getDisplay());
        self::assertStringContainsString('nigdy@example.com', $this->command->getDisplay());
        self::assertCount(4, $this->remainingEmails());
    }

    private function addUser(string $email, ?string $lastLoginAt = null, ?string $createdAt = null): void
    {
        $user = (new User())->setEmail($email)->setPassword('not-used');
        if ($lastLoginAt) {
            $user->setLastLoginAt(new \DateTimeImmutable($lastLoginAt));
        }
        $this->em->persist($user);
        $this->em->flush();

        // createdAt has no setter (set in the constructor), so backdate it with a query
        if ($createdAt) {
            $this->em->createQuery('UPDATE '.User::class.' u SET u.createdAt = :date WHERE u.id = :id')
                ->execute(['date' => new \DateTimeImmutable($createdAt), 'id' => $user->getId()]);
        }
    }

    /** @return string[] */
    private function remainingEmails(): array
    {
        $this->em->clear();

        return array_map(
            fn (User $user) => $user->getEmail(),
            $this->em->getRepository(User::class)->findBy([], ['email' => 'ASC']),
        );
    }
}
