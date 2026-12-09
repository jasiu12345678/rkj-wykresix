<?php

namespace App\Tests\Controller;

use App\Tests\CreatesUser;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class LoginControllerTest extends WebTestCase
{
    use CreatesUser;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // failed-login counters (NFR-10) live in the cache; start every test from zero
        static::getContainer()->get('cache.rate_limiter')->clear();
    }

    public function testUserCanLogIn(): void
    {
        $this->createUser('jan@example.com', 'tajnehaslo123');

        $this->logIn('jan@example.com', 'tajnehaslo123');

        self::assertResponseRedirects('/sheet');
    }

    public function testLoginRemembersLastLoginDate(): void
    {
        $user = $this->createUser('jan@example.com', 'tajnehaslo123');
        self::assertNull($user->getLastLoginAt());

        $this->logIn('jan@example.com', 'tajnehaslo123');

        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'jan@example.com']);
        self::assertNotNull($user->getLastLoginAt());
    }

    public function testAccountIsBlockedAfterFiveFailedLogins(): void
    {
        $this->createUser('jan@example.com', 'tajnehaslo123');

        for ($i = 0; $i < 5; ++$i) {
            $this->logIn('jan@example.com', 'zlehaslo123');
        }

        // even the right password is refused while blocked
        $this->logIn('jan@example.com', 'tajnehaslo123');

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'Zbyt wiele nieudanych prób logowania');
    }

    public function testWrongPasswordShowsError(): void
    {
        $this->createUser('jan@example.com', 'tajnehaslo123');

        $this->logIn('jan@example.com', 'zlehaslo123');

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorExists('.alert-danger');
    }

    public function testUnknownEmailShowsError(): void
    {
        $this->createUser('jan@example.com', 'tajnehaslo123');

        $this->logIn('nikt@example.com', 'tajnehaslo123');

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorExists('.alert-danger');
    }

    public function testEmailStaysFilledAfterFailedLogin(): void
    {
        $this->createUser('jan@example.com', 'tajnehaslo123');

        $this->logIn('jan@example.com', 'zlehaslo123');
        $this->client->followRedirect();

        self::assertInputValueSame('_username', 'jan@example.com');
    }

    public function testLoggedInUserSkipsLoginPage(): void
    {
        $this->client->loginUser($this->createUser());

        $this->client->request('GET', '/login');

        self::assertResponseRedirects('/sheet');
    }

    public function testLogoutGoesBackToHomePage(): void
    {
        $this->client->loginUser($this->createUser());

        $this->client->request('GET', '/logout');

        self::assertResponseRedirects('http://localhost/');
    }

    public function testAfterLogoutSheetsAreLockedAgain(): void
    {
        $this->client->loginUser($this->createUser());
        $this->client->request('GET', '/logout');

        $this->client->request('GET', '/sheet');

        self::assertResponseRedirects('http://localhost/login');
    }

    public function testLoginPageLinksToRegistration(): void
    {
        $crawler = $this->client->request('GET', '/login');
        $this->client->click($crawler->selectLink('Zarejestruj się')->link());

        self::assertResponseIsSuccessful();
        self::assertPageTitleContains('Rejestracja');
    }

    private function logIn(string $email, string $password): void
    {
        $crawler = $this->client->request('GET', '/login');
        $this->client->submit($crawler->selectButton('Zaloguj się')->form([
            '_username' => $email,
            '_password' => $password,
        ]));
    }
}
