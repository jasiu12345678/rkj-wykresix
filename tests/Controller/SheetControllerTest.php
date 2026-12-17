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

final class SheetControllerTest extends WebTestCase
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
        $this->client->loginUser($this->user);
    }

    public function testEmptyListInvitesToAddFirstWorkbook(): void
    {
        $this->client->request('GET', '/sheet');
        $this->client->clickLink('Dodaj pierwszy skoroszyt');

        self::assertResponseIsSuccessful();
        self::assertRouteSame('app_sheet_new');
    }

    public function testListShowsCountAndLastMeasurement(): void
    {
        $workbook = $this->createWorkbook($this->user);
        // added out of order; two share the newest date, so the later added one is the last
        foreach (['2026-12-03' => ['81.00', '79.80'], '2026-11-01' => ['84.00']] as $date => $values) {
            foreach ($values as $value) {
                $this->em->persist((new Measurement())
                    ->setWorkbook($workbook)
                    ->setValue($value)
                    ->setMeasuredAt(new \DateTimeImmutable($date)));
                $this->em->flush();
            }
        }
        $empty = (new Workbook())->setTitle('Pompki')->setOwner($this->user);
        $this->em->persist($empty);
        $stranger = (new User())->setEmail('obcy@example.com')->setPassword('x');
        $this->em->persist($stranger);
        $this->createWorkbook($stranger)->setTitle('Cudzy');
        $this->em->flush();

        $cards = $this->client->request('GET', '/sheet')->filter('.sheet-card');

        self::assertCount(2, $cards);
        self::assertSelectorTextNotContains('main', 'Cudzy');

        $full = $cards->reduce(static fn ($card) => str_contains($card->text(), 'Masa'))->text();
        self::assertStringContainsString('Ostatni pomiar, 03.12.2026', $full);
        self::assertStringContainsString('79,80 kg', $full);
        self::assertStringContainsString('3 pomiary', $full);

        $blank = $cards->reduce(static fn ($card) => str_contains($card->text(), 'Pompki'))->text();
        self::assertStringContainsString('Brak pomiarów', $blank);
    }

    public function testCreateWorkbook(): void
    {
        $this->client->request('GET', '/sheet/new');
        $this->client->submitForm('Utwórz skoroszyt', [
            'workbook[title]' => 'Waga',
            'workbook[unit]' => 'kg',
            'workbook[targetValue]' => '78,5',
        ]);

        $workbook = $this->em->getRepository(Workbook::class)->findOneBy(['title' => 'Waga']);
        self::assertNotNull($workbook);
        self::assertResponseRedirects('/sheet/'.$workbook->getId());
        self::assertSame('kg', $workbook->getUnit());
        self::assertEquals(78.5, $workbook->getTargetValue());
        self::assertSame($this->user->getId(), $workbook->getOwner()->getId());

        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Skoroszyt został utworzony.');
    }

    public static function invalidData(): iterable
    {
        yield 'empty title' => ['title', ''];
        yield 'blank title' => ['title', '   '];
        yield 'title too long' => ['title', str_repeat('a', 101)];
        yield 'unit too long' => ['unit', str_repeat('a', 21)];
        yield 'target is not a number' => ['targetValue', 'abc'];
        yield 'target too big for the column' => ['targetValue', '99999999999'];
    }

    #[DataProvider('invalidData')]
    public function testInvalidDataShowsErrorUnderField(string $field, string $value): void
    {
        $this->client->request('GET', '/sheet/new');
        $this->client->submitForm('Utwórz skoroszyt', [
            'workbook[title]' => 'Waga',
            "workbook[$field]" => $value,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists("#workbook_$field.is-invalid");
        self::assertSelectorExists('.invalid-feedback');
        self::assertSame(0, $this->em->getRepository(Workbook::class)->count(['owner' => $this->user]));
    }

    public function testEditWorkbook(): void
    {
        $id = $this->createWorkbook($this->user)->getId();

        $this->client->request('GET', "/sheet/$id");
        $this->client->clickLink('Ustawienia');
        self::assertInputValueSame('workbook[title]', 'Masa');
        self::assertInputValueSame('workbook[targetValue]', '78,00');

        // dot works too, empty unit is saved as no unit
        $this->client->submitForm('Zapisz zmiany', [
            'workbook[title]' => 'Masa ciała',
            'workbook[unit]' => '',
            'workbook[targetValue]' => '75.25',
        ]);
        self::assertResponseRedirects("/sheet/$id");

        $this->em->clear();
        $workbook = $this->em->find(Workbook::class, $id);
        self::assertSame('Masa ciała', $workbook->getTitle());
        self::assertNull($workbook->getUnit());
        self::assertSame('75.25', $workbook->getTargetValue());
    }

    public function testDeleteWorkbookWithMeasurements(): void
    {
        $workbook = $this->createWorkbook($this->user);
        $measurement = (new Measurement())
            ->setWorkbook($workbook)
            ->setValue('80.00')
            ->setMeasuredAt(new \DateTimeImmutable('2026-12-09'));
        $this->em->persist($measurement);
        $this->em->flush();
        $id = $workbook->getId();
        $measurementId = $measurement->getId();

        $this->client->request('GET', "/sheet/$id/edit");
        $this->client->submitForm('Usuń skoroszyt');
        self::assertResponseRedirects('/sheet');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Skoroszyt został usunięty.');

        $this->em->clear();
        self::assertNull($this->em->find(Workbook::class, $id));
        self::assertNull($this->em->find(Measurement::class, $measurementId));
    }

    public function testDeleteNeedsValidCsrfToken(): void
    {
        $id = $this->createWorkbook($this->user)->getId();

        $this->client->request('POST', "/sheet/$id/delete", ['_token' => 'wrong']);

        $this->em->clear();
        self::assertNotNull($this->em->find(Workbook::class, $id));
    }

    public function testStrangerCannotEditOrDelete(): void
    {
        $stranger = (new User())->setEmail('obcy@example.com')->setPassword('x');
        $this->em->persist($stranger);
        $foreignId = $this->createWorkbook($stranger)->getId();
        $ownId = $this->createWorkbook($this->user)->getId();

        // a valid token from the user's own page must not help
        $crawler = $this->client->request('GET', "/sheet/$ownId/edit");
        $token = $crawler->filter('form[action$="/delete"] input[name="_token"]')->attr('value');

        $this->client->request('GET', "/sheet/$foreignId/edit");
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', "/sheet/$foreignId/delete", ['_token' => $token]);
        self::assertResponseStatusCodeSame(403);

        $this->em->clear();
        self::assertNotNull($this->em->find(Workbook::class, $foreignId));
    }

    private function createWorkbook(User $owner): Workbook
    {
        $workbook = (new Workbook())
            ->setTitle('Masa')
            ->setUnit('kg')
            ->setTargetValue('78.00')
            ->setOwner($owner);
        $this->em->persist($workbook);
        $this->em->flush();

        return $workbook;
    }
}
