<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Tests\CreatesUser;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AccountTest extends WebTestCase
{
    use CreatesUser;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->createUser('anna@example.com', 'starehaslo1');
        $this->logIn('starehaslo1');
    }

    public function testPageShowsEmailAndHowToDeleteAccount(): void
    {
        $this->client->request('GET', '/sheet/account');

        self::assertSelectorTextContains('.sheet-account', 'anna@example.com');
        self::assertSelectorTextContains('.sheet-account__delete', '6 miesięcy');
        self::assertSelectorExists('.sheet-account__delete a[href^="mailto:"]');
    }

    public function testChangePassword(): void
    {
        $this->submit('starehaslo1', 'nowehaslo1', 'nowehaslo1');

        // still logged in after the change
        self::assertResponseRedirects('/sheet/account');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Hasło zostało zmienione.');

        $this->client->request('GET', '/logout');
        $this->logIn('starehaslo1');
        self::assertResponseRedirects('/login');
        $this->logIn('nowehaslo1');
        self::assertResponseRedirects('/sheet');
    }

    public static function invalidData(): iterable
    {
        yield 'wrong current password' => ['zlehaslo1', 'nowehaslo1', 'nowehaslo1', 'Obecne hasło jest nieprawidłowe.'];
        yield 'empty current password' => ['', 'nowehaslo1', 'nowehaslo1', 'Obecne hasło jest nieprawidłowe.'];
        yield 'new passwords differ' => ['starehaslo1', 'nowehaslo1', 'innehaslo1', 'Hasła muszą być takie same.'];
        yield 'new password too short' => ['starehaslo1', 'krotkie', 'krotkie', 'co najmniej 8 znaków'];
        yield 'new password empty' => ['starehaslo1', '', '', 'Podaj nowe hasło.'];
    }

    #[DataProvider('invalidData')]
    public function testInvalidDataKeepsOldPassword(string $current, string $new, string $repeated, string $message): void
    {
        $crawler = $this->submit($current, $new, $repeated);

        self::assertResponseStatusCodeSame(422);
        self::assertCount(1, $crawler->filter('.invalid-feedback'));
        self::assertSelectorTextContains('.invalid-feedback', $message);

        $container = static::getContainer();
        $em = $container->get(EntityManagerInterface::class);
        $em->clear();
        $user = $em->getRepository(User::class)->findOneBy(['email' => 'anna@example.com']);
        self::assertTrue($container->get(UserPasswordHasherInterface::class)->isPasswordValid($user, 'starehaslo1'));
    }

    private function submit(string $current, string $new, string $repeated): \Symfony\Component\DomCrawler\Crawler
    {
        $this->client->request('GET', '/sheet/account');

        return $this->client->submitForm('Zapisz zmiany', [
            'account_password[currentPassword]' => $current,
            'account_password[plainPassword][first]' => $new,
            'account_password[plainPassword][second]' => $repeated,
        ]);
    }

    private function logIn(string $password): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Zaloguj się', [
            '_username' => 'anna@example.com',
            '_password' => $password,
        ]);
    }
}
