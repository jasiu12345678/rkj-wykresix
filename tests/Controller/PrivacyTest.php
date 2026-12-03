<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PrivacyTest extends WebTestCase
{
    public function testLoginPageShowsCookieBannerLinkingToPrivacyPolicy(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        $banner = $crawler->filter('[data-controller="cookie-consent"]');
        self::assertCount(1, $banner);
        self::assertCount(1, $banner->filter('button[data-action="cookie-consent#accept"]'));

        $client->click($banner->selectLink('polityce prywatności')->link());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Polityka prywatności');
    }

    public function testFooterLinksToPrivacyPolicyAndSupportEmail(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        $footer = $crawler->filter('footer');
        self::assertCount(1, $footer->filter('a[href="/privacy"]'));
        self::assertCount(1, $footer->filter('a[href^="mailto:"]'));
    }

    public function testCookieBannerIsOnEveryPublicPage(): void
    {
        $client = static::createClient();

        foreach (['/', '/register', '/privacy'] as $url) {
            $crawler = $client->request('GET', $url);
            self::assertCount(1, $crawler->filter('[data-controller="cookie-consent"]'), $url);
        }
    }

    public function testPagesAreMobileReady(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        self::assertSelectorExists('meta[name="viewport"][content*="width=device-width"]');
        self::assertSame('pl', $crawler->filter('html')->attr('lang'));
    }

    public function testPrivacyPageIsPublic(): void
    {
        $client = static::createClient();
        $client->request('GET', '/privacy');

        self::assertResponseIsSuccessful();
    }
}
