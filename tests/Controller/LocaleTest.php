<?php

namespace App\Tests\Controller;

use App\Entity\Measurement;
use App\Entity\Workbook;
use App\Tests\CreatesUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LocaleTest extends WebTestCase
{
    use CreatesUser;

    private const POLISH_LETTERS = '/[ąćęłńóśźż]/iu';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testGuestSwitchesLanguageAndStaysOnThePage(): void
    {
        $this->client->request('GET', '/register');
        self::assertSelectorExists('html[lang="pl"]');
        $this->client->submitForm('PL');
        self::assertResponseRedirects('http://localhost/register');
        $this->client->followRedirect();
        self::assertSelectorExists('html[lang="en"]');

        foreach (['/', '/login', '/register', '/reset-password', '/reset-password/check-email', '/privacy'] as $url) {
            $this->assertPageIsEnglish($url);
        }

        $this->client->submitForm('EN');
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Polityka prywatności');
    }

    public function testUserSwitchesLanguageOnAccountPage(): void
    {
        $user = $this->createUser();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $full = (new Workbook())->setTitle('Weight')->setUnit('kg')->setTargetValue('78.00')
            ->setOwner($user)->setIsPublic(true)->setShareToken(str_repeat('a', 64));
        $empty = (new Workbook())->setTitle('Empty')->setOwner($user);
        $measurement = (new Measurement())->setWorkbook($full)->setValue('80.50')->setMeasuredAt(new \DateTimeImmutable('-2 days'));
        array_map($em->persist(...), [$full, $empty, $measurement]);
        $em->flush();
        $this->client->loginUser($user);

        $this->client->request('GET', '/sheet/account');
        // after a login with JavaScript the token is accepted only if this controller fills it in
        self::assertSelectorExists('form[action="/locale"] input[data-controller="csrf-protection"]');
        $this->client->submitForm('English');
        self::assertResponseRedirects('http://localhost/sheet/account');

        $pages = [
            '/sheet', '/sheet/new', '/sheet/'.$full->getId(), '/sheet/'.$empty->getId(), '/sheet/'.$full->getId().'/edit',
            '/sheet/'.$empty->getId().'/edit', '/measurement/'.$measurement->getId().'/edit', '/share/'.$full->getShareToken(),
        ];
        foreach ($pages as $url) {
            $this->assertPageIsEnglish($url);
        }
        $this->assertPageIsEnglish('/sheet/account', ignore: 'Polski');

        // numbers and dates look the same in both languages
        $this->client->request('GET', '/sheet/'.$full->getId());
        self::assertSelectorTextContains('table', '80,50 kg');

        // flash messages and validation errors
        $this->client->submitForm('Add measurement', ['measurement[value]' => 'abc']);
        self::assertSelectorTextContains('.invalid-feedback', 'The value must be a number.');
        $this->client->submitForm('Add measurement', ['measurement[value]' => '81']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'The measurement has been added.');
    }

    public function testResetMailIsSentInChosenLanguage(): void
    {
        $this->createUser('anna@example.com');
        $this->client->request('GET', '/reset-password');
        $this->client->submitForm('PL');
        $this->client->followRedirect();
        $this->client->submitForm('Send link', ['reset_password_request_form[email]' => 'anna@example.com']);

        $mail = self::getMailerMessage();
        self::assertEmailSubjectContains($mail, 'Wykresix password reset');
        self::assertEmailHtmlBodyContains($mail, 'expires in 1 hour');
    }

    public function testUnknownLanguageIsRejected(): void
    {
        $crawler = $this->client->request('GET', '/login');
        $token = $crawler->filter('.site-locale input')->attr('value');

        $this->client->request('POST', '/locale', ['_token' => $token, 'locale' => 'de'], [], ['HTTP_REFERER' => 'http://localhost/login']);
        self::assertResponseStatusCodeSame(404);
    }

    private function assertPageIsEnglish(string $url, string $ignore = ''): void
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();

        // visible text and attributes, e.g. placeholders and labels for screen readers
        $html = str_replace('zmień język na polski', '', $crawler->filter('head title')->text().$crawler->filter('body')->html());
        self::assertDoesNotMatchRegularExpression(self::POLISH_LETTERS, html_entity_decode($html), $url);
        self::assertDoesNotMatchRegularExpression('/\b(Nazwa|Jednostka|Cel|Notatka|Akcje|Zapisz|Anuluj|Konto|Wyloguj|Skoroszyty|Wykres|Pomiary|Filtruj|Wszystko|dni)\b/u', $html, $url);
    }
}
