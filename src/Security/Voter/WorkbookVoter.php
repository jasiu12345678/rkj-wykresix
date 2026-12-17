<?php

namespace App\Security\Voter;

use App\Entity\Workbook;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * FR-18: only the owner can change or delete a workbook.
 *
 * @extends Voter<string, Workbook>
 */
final class WorkbookVoter extends Voter
{
    public const EDIT = 'WORKBOOK_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::EDIT === $attribute && $subject instanceof Workbook;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        return null !== $user && $subject->getOwner() === $user;
    }
}
