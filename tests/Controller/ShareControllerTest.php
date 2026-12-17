<?php

namespace App\Tests\Controller;

use App\Entity\Measurement;
use App\Entity\User;
use App\Entity\Workbook;
use App\Tests\CreatesUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ShareControllerTest extends WebTestCase
{
    use CreatesUser;

    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private User $user;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->user = $this->createUser();
    }

    public function testShareAndStopSharing(): void
    {
        $id = $this->createWorkbook($this->user)->getId();
        $this->client->loginUser($this->user);

        $this->client->request('GET', "/sheet/$id/edit");
        self::assertSelectorNotExists('.sheet-share');
        $this->client->submitForm('Włącz udostępnianie');
        self::assertResponseRedirects("/sheet/$id/edit");
        $link = $this->client->followRedirect()->filter('.sheet-share input')->attr('value');
        self::assertMatchesRegularExpression('#^http://localhost/share/[a-f0-9]{64}$#', $link);

        // a guest sees the data, but nothing to change it with
        $this->client->getCookieJar()->clear();
        $crawler = $this->client->request('GET', $link);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('X-Robots-Tag', 'noindex');
        self::assertSelectorTextContains('h1', 'Masa');
        self::assertSelectorTextContains('table', 'rano');
        self::assertSelectorExists('canvas');
        self::assertCount(0, $crawler->filter('main form[method="post"]'));
        self::assertCount(0, $crawler->filter('main a[href*="/measurement/"], main a[href*="/sheet"]'));
        self::assertStringNotContainsString($this->user->getEmail(), $this->client->getResponse()->getContent());

        // the link does not open the private page
        $this->client->request('GET', "/sheet/$id");
        self::assertResponseRedirects('http://localhost/login');

        $this->client->loginUser($this->user);
        $this->client->request('GET', "/sheet/$id/edit");
        $this->client->submitForm('Wyłącz udostępnianie');
        $this->client->request('GET', $link);
        self::assertResponseStatusCodeSame(404);

        // turned on again: new link, the old one stays dead
        $this->client->request('GET', "/sheet/$id/edit");
        $this->client->submitForm('Włącz udostępnianie');
        $newLink = $this->client->followRedirect()->filter('.sheet-share input')->attr('value');
        self::assertNotSame($link, $newLink);
        $this->client->request('GET', $link);
        self::assertResponseStatusCodeSame(404);
    }

    public function testUnknownLinkIsNotFound(): void
    {
        $this->client->request('GET', '/share/'.str_repeat('a', 64));

        self::assertResponseStatusCodeSame(404);
    }

    public function testStrangerCannotShareWorkbook(): void
    {
        $stranger = (new User())->setEmail('obcy@example.com')->setPassword('x');
        $this->em->persist($stranger);
        $foreignId = $this->createWorkbook($stranger)->getId();
        $ownId = $this->createWorkbook($this->user)->getId();
        $this->client->loginUser($this->user);

        $token = $this->client->request('GET', "/sheet/$ownId/edit")
            ->filter('form[action$="/share"] input[name="_token"]')->attr('value');
        $this->client->request('POST', "/sheet/$foreignId/share", ['_token' => $token, 'enabled' => '1']);
        self::assertResponseStatusCodeSame(403);

        $this->em->clear();
        self::assertFalse($this->em->find(Workbook::class, $foreignId)->isPublic());
    }

    private function createWorkbook(User $owner): Workbook
    {
        $workbook = (new Workbook())->setTitle('Masa')->setUnit('kg')->setOwner($owner);
        $measurement = (new Measurement())
            ->setWorkbook($workbook)
            ->setValue('80.00')
            ->setNote('rano')
            ->setMeasuredAt(new \DateTimeImmutable('2026-12-09'));
        $this->em->persist($workbook);
        $this->em->persist($measurement);
        $this->em->flush();

        return $workbook;
    }
}
