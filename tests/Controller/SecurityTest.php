<?php

namespace App\Tests\Controller;

use App\Entity\Measurement;
use App\Entity\User;
use App\Entity\Workbook;
use App\Tests\CreatesUser;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tries typical attacks: SQL injection, XSS, CSRF and opening someone else's data.
 */
final class SecurityTest extends WebTestCase
{
    use CreatesUser;

    private const SCRIPT = '"><script>alert(1)</script>';
    private const SHARE_TOKEN = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private User $owner;
    private Workbook $workbook;
    private Measurement $measurement;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->owner = $this->createUser('anna@example.com', 'haslo12345');

        $this->workbook = (new Workbook())->setTitle(self::SCRIPT)->setUnit('<b>kg</b>')
            ->setOwner($this->owner)->setIsPublic(true)->setShareToken(self::SHARE_TOKEN);
        $this->measurement = (new Measurement())->setWorkbook($this->workbook)->setValue('80.50')
            ->setNote(self::SCRIPT)->setMeasuredAt(new \DateTimeImmutable('-1 day'));
        $this->em->persist($this->workbook);
        $this->em->persist($this->measurement);
        $this->em->flush();
    }

    public static function sqlInjections(): iterable
    {
        yield 'always true' => ["' OR 1=1 -- "];
        yield 'known e-mail, rest commented out' => ["anna@example.com' -- "];
        yield 'union' => ["' UNION SELECT * FROM user -- "];
    }

    #[DataProvider('sqlInjections')]
    public function testSqlInjectionDoesNotLogIn(string $attack): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Zaloguj się', ['_username' => $attack, '_password' => $attack]);

        self::assertResponseRedirects('http://localhost/login');
        $this->client->request('GET', '/sheet');
        self::assertResponseRedirects('http://localhost/login');
    }

    public function testSqlInjectionInDateFilterIsRejected(): void
    {
        $this->client->loginUser($this->owner);

        $this->client->request('GET', '/sheet/'.$this->workbook->getId(), ['from' => "2020-01-01' OR '1'='1"]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testSqlInjectionInFormIsSavedAsPlainText(): void
    {
        $attack = "x'); DROP TABLE measurement; -- ";
        $this->client->loginUser($this->owner);
        $this->client->request('GET', '/sheet/'.$this->workbook->getId());
        $this->client->submitForm('Dodaj pomiar', ['measurement[value]' => '81', 'measurement[note]' => $attack]);

        $this->client->followRedirect();
        self::assertSelectorTextContains('table', trim($attack));
    }

    public function testScriptsAreShownAsPlainText(): void
    {
        $this->client->loginUser($this->owner);
        $id = $this->workbook->getId();

        foreach (['/sheet', "/sheet/$id", "/sheet/$id/edit", '/measurement/'.$this->measurement->getId().'/edit', '/share/'.self::SHARE_TOKEN] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful();
            $html = (string) $this->client->getResponse()->getContent();
            self::assertStringContainsString('alert(1)', $html, $url);
            self::assertStringNotContainsString('<script>alert(1)', $html, $url);
            self::assertStringNotContainsString('<b>kg</b>', $html, $url);
        }
    }

    public function testStrangerGetsNoAccess(): void
    {
        $stranger = (new User())->setEmail('obcy@example.com')->setPassword('not-used');
        $this->em->persist($stranger);
        $this->em->flush();
        $this->client->loginUser($stranger);

        $sheet = '/sheet/'.$this->workbook->getId();
        $measurement = '/measurement/'.$this->measurement->getId();
        $requests = [
            ['GET', $sheet], ['GET', "$sheet/edit"], ['POST', "$sheet/edit"], ['POST', "$sheet/share"], ['POST', "$sheet/delete"],
            ['POST', "$sheet/measurement/new"], ['GET', "$measurement/edit"], ['POST', "$measurement/edit"], ['POST', "$measurement/delete"],
        ];
        foreach ($requests as [$method, $url]) {
            $this->client->request($method, $url);
            self::assertResponseStatusCodeSame(403, "$method $url");
        }
    }

    public function testFormSentFromAnotherSiteIsRejected(): void
    {
        $this->client->loginUser($this->owner);
        $id = $this->workbook->getId();
        $evil = ['HTTP_ORIGIN' => 'https://evil.example', 'HTTP_REFERER' => 'https://evil.example/'];

        $this->client->request('POST', "/sheet/$id/edit", ['workbook' => ['title' => 'Zmienione', '_token' => 'csrf-token']], [], $evil);
        self::assertResponseStatusCodeSame(422);
        $this->client->request('POST', "/sheet/$id/delete", ['_token' => 'csrf-token'], [], $evil);

        $this->em->clear();
        self::assertSame(self::SCRIPT, $this->em->find(Workbook::class, $id)?->getTitle());
    }

    public function testFieldsOutsideTheFormAreRejected(): void
    {
        $this->client->loginUser($this->owner);
        $crawler = $this->client->request('GET', '/sheet/'.$this->workbook->getId().'/edit');
        $form = $crawler->selectButton('Zapisz zmiany')->form();
        $values = $form->getPhpValues();
        $values['workbook']['title'] = 'Zmienione';
        $values['workbook']['owner'] = 1;

        $this->client->request('POST', $form->getUri(), $values);

        self::assertResponseStatusCodeSame(422);
    }
}
