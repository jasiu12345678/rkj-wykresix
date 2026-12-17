<?php

namespace App\Command;

use App\Repository\ResetPasswordRequestRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

/**
 * Privacy policy: accounts nobody logged into for 6 months are deleted with all their data.
 * Workbooks and measurements go too (onDelete: CASCADE in the database).
 * Runs every day at 03:00 while the scheduler worker is running (see README).
 */
#[AsPeriodicTask(frequency: '1 day', from: '03:00 Europe/Warsaw')]
#[AsCommand(
    name: 'app:users:delete-inactive',
    description: 'Usuwa konta, na które nikt nie zalogował się od 6 miesięcy',
)]
class UsersDeleteInactiveCommand
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly ResetPasswordRequestRepository $resetPasswordRequestRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('Tylko pokaż, kogo usunąć, nic nie kasuj')] bool $dryRun = false,
    ): int {
        $users = $this->userRepository->findInactiveSince(new \DateTimeImmutable('-6 months'));

        if (!$users) {
            $io->success('Brak nieaktywnych kont.');

            return Command::SUCCESS;
        }

        $io->listing(array_map(fn ($user) => $user->getEmail(), $users));

        if ($dryRun) {
            $io->note(sprintf('Tryb --dry-run: %d kont do usunięcia, nic nie usunięto.', \count($users)));

            return Command::SUCCESS;
        }

        foreach ($users as $user) {
            // these rows have no CASCADE and would block deleting the user
            $this->resetPasswordRequestRepository->removeRequests($user);
            $this->entityManager->remove($user);
        }
        $this->entityManager->flush();

        $io->success(sprintf('Usunięto %d kont.', \count($users)));

        return Command::SUCCESS;
    }
}
