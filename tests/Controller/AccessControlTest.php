<?php

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * FR-04: guests can only open public pages; every other page redirects to the login page.
 */
class AccessControlTest extends WebTestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function publicPages(): iterable
    {
        yield 'login' => ['/'];
        yield 'register' => ['/register'];
        yield 'privacy' => ['/privacy'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function protectedPages(): iterable
    {
        yield 'sheet' => ['/sheet'];
        yield 'new sheet' => ['/sheet/new'];
    }

    #[DataProvider('publicPages')]
    public function testGuestCanOpenPublicPage(string $url): void
    {
        $client = static::createClient();
        $client->request('GET', $url);

        self::assertResponseIsSuccessful();
    }

    #[DataProvider('protectedPages')]
    public function testGuestIsRedirectedToLogin(string $url): void
    {
        $client = static::createClient();
        $client->request('GET', $url);

        self::assertResponseRedirects('http://localhost/');
    }
}
