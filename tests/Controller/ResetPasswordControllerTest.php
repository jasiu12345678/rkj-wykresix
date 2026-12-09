<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Tests\CreatesUser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class ResetPasswordControllerTest extends WebTestCase
{
    use CreatesUser;

    public function testLoginPageLinksToPasswordReset(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/login');

        $client->click($crawler->selectLink('Nie pamiętasz hasła?')->link());

        self::assertResponseIsSuccessful();
        self::assertPageTitleContains('Reset hasła');
    }

    public function testUserCanSetNewPasswordFromEmailLink(): void
    {
        $client = static::createClient();
        $this->createUser('jan@example.com', 'stareHaslo123');

        $client->request('GET', '/reset-password');
        $client->submitForm('Wyślij link', [
            'reset_password_request_form[email]' => 'jan@example.com',
        ]);

        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertEmailAddressContains($email, 'from', 'noreply@wykresix.local');
        self::assertEmailAddressContains($email, 'to', 'jan@example.com');

        self::assertResponseRedirects('/reset-password/check-email');
        $client->followRedirect();
        self::assertSelectorTextContains('body', 'Działa tylko raz i wygasa za 1 godzinę');

        preg_match('#/reset-password/reset/[a-zA-Z0-9]+#', $email->getHtmlBody(), $link);
        $client->request('GET', $link[0]);
        self::assertResponseRedirects('/reset-password/reset');
        $client->followRedirect();

        $client->submitForm('Ustaw hasło', [
            'change_password_form[plainPassword][first]' => 'noweHaslo123',
            'change_password_form[plainPassword][second]' => 'noweHaslo123',
        ]);

        self::assertResponseRedirects('/login');
        $client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Hasło zmienione');

        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'jan@example.com']);
        self::assertInstanceOf(User::class, $user);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($hasher->isPasswordValid($user, 'noweHaslo123'));

        // the link works only once
        $client->request('GET', $link[0]);
        $client->followRedirect();
        self::assertResponseRedirects('/reset-password');
    }

    public function testUnknownEmailLooksTheSameButSendsNothing(): void
    {
        $client = static::createClient();

        $client->request('GET', '/reset-password');
        $client->submitForm('Wyślij link', [
            'reset_password_request_form[email]' => 'nikt@example.com',
        ]);

        self::assertEmailCount(0);
        self::assertResponseRedirects('/reset-password/check-email');
    }
}
