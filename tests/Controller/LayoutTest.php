<?php

namespace App\Tests\Controller;

use App\Tests\CreatesUser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LayoutTest extends WebTestCase
{
    use CreatesUser;

    public function testGuestSeesLogoWithoutUserMenu(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');

        self::assertSelectorExists('header .site-logo[href="/"]');
        self::assertSelectorNotExists('header .site-nav');
        self::assertSelectorExists('footer a[href="/privacy"]');
    }

    public function testLoggedInUserSeesMenuWithCurrentPageMarked(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createUser());

        $crawler = $client->request('GET', '/sheet/account');

        self::assertSelectorExists('header .site-nav a[href="/sheet"]');
        self::assertSelectorExists('header .site-nav a[href="/logout"]');
        self::assertSame('Konto', $crawler->filter('header .site-nav a[aria-current="page"]')->text());
    }
}
