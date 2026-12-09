<?php

namespace App\Tests\Controller;

use App\Tests\CreatesUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AccessControlTest extends WebTestCase
{
    use CreatesUser;

    public static function publicPages(): iterable
    {
        yield 'home' => ['/'];
        yield 'login' => ['/login'];
        yield 'register' => ['/register'];
        yield 'privacy' => ['/privacy'];
        yield 'reset password' => ['/reset-password'];
    }

    public static function protectedPages(): iterable
    {
        yield 'sheet' => ['/sheet'];
        yield 'new sheet' => ['/sheet/new'];
        yield 'account' => ['/sheet/account'];
    }

    #[DataProvider('publicPages')]
    public function testGuestCanOpen(string $url): void
    {
        $client = static::createClient();
        $client->request('GET', $url);

        self::assertResponseIsSuccessful();
    }

    #[DataProvider('protectedPages')]
    public function testGuestMustLogInFirst(string $url): void
    {
        $client = static::createClient();
        $client->request('GET', $url);

        self::assertResponseRedirects('http://localhost/login');
    }

    #[DataProvider('protectedPages')]
    public function testLoggedInUserCanOpen(string $url): void
    {
        $client = static::createClient();
        $client->loginUser($this->createUser());

        $client->request('GET', $url);

        self::assertResponseIsSuccessful();
    }
}
