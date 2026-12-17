<?php

namespace App\Tests\Controller;

use App\Tests\CreatesUser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HomePageControllerTest extends WebTestCase
{
    use CreatesUser;

    public function testGuestSeesLoginAndRegisterButtons(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->selectLink('Zaloguj się'));
        self::assertCount(1, $crawler->selectLink('Załóż konto'));
        self::assertSelectorTextNotContains('body', 'Zalogowano jako');
    }

    public function testLoggedInUserSeesTheirEmail(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createUser('jan@example.com'));

        $crawler = $client->request('GET', '/');

        self::assertSelectorTextContains('body', 'Zalogowano jako: jan@example.com');
        self::assertCount(0, $crawler->selectLink('Zaloguj się'));
        self::assertSame('Moje skoroszyty', $crawler->filter('main a[href="/sheet"]')->text());
    }

    public function testShowsNoHealthAdviceNotice(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertSelectorTextContains('body', 'nie daje porad zdrowotnych');
    }

    public function testRegisterButtonOpensRegistrationForm(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        $client->click($crawler->selectLink('Załóż konto')->link());

        self::assertResponseIsSuccessful();
        self::assertPageTitleContains('Rejestracja');
    }
}
