<?php

namespace App\Tests\Controller;

use App\Entity\Measurement;
use App\Entity\Workbook;
use App\Tests\CreatesUser;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class MeasurementControllerTest extends WebTestCase
{
    use CreatesUser;

    public function testCreateEditAndDeleteMeasurement(): void
    {
        $client = static::createClient();
        $user = $this->createUser('pomiar@example.com', 'haslo123');

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->flush();
        $client->loginUser($user);

        $workbook = new Workbook();
        $workbook->setTitle('Test Waga');
        $workbook->setUnit('kg');
        $workbook->setOwner($user);
        $em->persist($workbook);
        $em->flush();

        // 1. Відкриваємо сторінку зошита
        $crawler = $client->request('GET', '/sheet/' . $workbook->getId());
        self::assertResponseIsSuccessful();

        // 2. Додаємо вимірювання
        $client->submitForm('Dodaj pomiar', [
            'measurement[value]' => '75,50',
            'measurement[measuredAt]' => '2026-12-09',
            'measurement[note]' => 'testowy pomiar',
        ]);

        self::assertResponseRedirects('/sheet/' . $workbook->getId());
        $crawler = $client->followRedirect();
        self::assertSelectorTextContains('table', '75,50 kg');
        self::assertSelectorTextContains('body', 'testowy pomiar');

        /** @var Measurement|null $measurement */
        $measurement = $em->getRepository(Measurement::class)->findOneBy([
            'workbook' => $workbook,
            'note' => 'testowy pomiar',
        ]);
        self::assertNotNull($measurement);
        $measurementId = $measurement->getId();

        // 3. Редагуємо вимірювання
        $client->request('GET', '/measurement/' . $measurementId . '/edit');
        self::assertResponseIsSuccessful();

        $client->submitForm('Zapisz', [
            'measurement_edit[value]' => '74.20',
            'measurement_edit[measuredAt]' => '2026-12-10',
            'measurement_edit[note]' => 'zaktualizowany pomiar',
        ]);

        self::assertResponseRedirects('/sheet/' . $workbook->getId());
        $crawler = $client->followRedirect();
        self::assertSelectorTextContains('table', '74,20 kg');
        self::assertSelectorTextContains('body', 'zaktualizowany pomiar');

        // 4. Видаляємо вимірювання
        $deleteFormSelector = sprintf('form[action$="/measurement/%d/delete"]', $measurementId);
        $deleteToken = $crawler->filter($deleteFormSelector . ' input[name="_token"]')->attr('value');
        self::assertNotEmpty($deleteToken);

        $client->request('POST', '/measurement/' . $measurementId . '/delete', [
            '_token' => $deleteToken,
        ]);

        self::assertResponseRedirects('/sheet/' . $workbook->getId());
        $client->followRedirect();
        self::assertSelectorTextNotContains('body', 'zaktualizowany pomiar');

        $em->clear();
        self::assertNull($em->getRepository(Measurement::class)->find($measurementId));
    }

    public function testOtherUserCannotAccessWorkbookOrDeleteMeasurement(): void
    {
        $client = static::createClient();
        $owner = $this->createUser('owner@example.com', 'haslo123');
        $stranger = $this->createUser('stranger@example.com', 'haslo123');

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->persist($owner);
        $em->persist($stranger);
        $em->flush();

        $workbook = new Workbook();
        $workbook->setTitle('Prywatny');
        $workbook->setUnit('kg');
        $workbook->setOwner($owner);
        $em->persist($workbook);

        $measurement = new Measurement();
        $measurement->setWorkbook($workbook);
        $measurement->setValue('80.00');
        $measurement->setMeasuredAt(new \DateTimeImmutable('2026-12-09'));
        $em->persist($measurement);
        $em->flush();

        $client->loginUser($stranger);

        $client->request('GET', '/sheet/' . $workbook->getId());
        self::assertResponseStatusCodeSame(403);

        $client->request('POST', '/measurement/' . $measurement->getId() . '/delete', [
            '_token' => 'any-token',
        ]);
        self::assertResponseStatusCodeSame(403);
    }

    public static function invalidData(): iterable
    {
        $tomorrow = (new \DateTimeImmutable('tomorrow', new \DateTimeZone('Europe/Warsaw')))->format('Y-m-d');

        yield 'future date' => ['measuredAt', $tomorrow, 'Data pomiaru nie może być z przyszłości.'];
        yield 'date that does not exist' => ['measuredAt', '2026-02-31', 'Podaj poprawną datę.'];
        yield 'empty date' => ['measuredAt', '', 'Podaj datę pomiaru.'];
        yield 'not a number' => ['value', 'abc', 'Wartość pomiaru musi być liczbą.'];
        yield 'empty value' => ['value', '', 'Ta wartość nie powinna być pusta.'];
        yield 'too many decimals' => ['value', '1,239', 'Podaj najwyżej 2 miejsca po przecinku.'];
        yield 'too big for the column' => ['value', '99999999999', 'Wartość musi być liczbą od'];
        yield 'note too long' => ['note', str_repeat('a', 256), '255'];
    }

    #[DataProvider('invalidData')]
    public function testInvalidDataShowsErrorAndIsNotSaved(string $field, string $value, string $message): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $workbook = (new Workbook())->setTitle('Waga')->setOwner($user);
        $measurement = (new Measurement())
            ->setWorkbook($workbook)
            ->setValue('80.00')
            ->setMeasuredAt(new \DateTimeImmutable('2026-12-09'));
        $em->persist($workbook);
        $em->persist($measurement);
        $em->flush();

        $pages = [
            '/sheet/' . $workbook->getId() => ['Dodaj pomiar', 'measurement'],
            '/measurement/' . $measurement->getId() . '/edit' => ['Zapisz', 'measurement_edit'],
        ];
        foreach ($pages as $url => [$button, $form]) {
            $client->request('GET', $url);
            $crawler = $client->submitForm($button, [
                $form . '[value]' => '75',
                $form . '[note]' => 'moja notatka',
                $form . "[$field]" => $value,
            ]);

            self::assertResponseStatusCodeSame(422);
            self::assertSelectorExists("#{$form}_$field.is-invalid");
            self::assertCount(1, $crawler->filter('.invalid-feedback'));
            self::assertSelectorTextContains('.invalid-feedback', $message);
            if ('note' !== $field) {
                // typed data stays in the form
                self::assertInputValueSame($form . '[note]', 'moja notatka');
            }
        }

        $em->clear();
        $saved = $em->getRepository(Measurement::class)->findBy(['workbook' => $workbook->getId()]);
        self::assertCount(1, $saved);
        self::assertSame('80.00', $saved[0]->getValue());
        self::assertSame('2026-12-09', $saved[0]->getMeasuredAt()->format('Y-m-d'));
    }

    public function testFormShowsTodayAndSavedDate(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $workbook = (new Workbook())->setTitle('Waga')->setOwner($user);
        $em->persist($workbook);
        $em->flush();

        $today = (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Warsaw')))->format('Y-m-d');
        $client->request('GET', '/sheet/' . $workbook->getId());
        self::assertInputValueSame('measurement[measuredAt]', $today);

        // today is allowed and is saved without a day shift
        $client->submitForm('Dodaj pomiar', ['measurement[value]' => '75']);
        self::assertResponseRedirects('/sheet/' . $workbook->getId());
        $saved = $em->getRepository(Measurement::class)->findOneBy(['workbook' => $workbook->getId()]);
        $client->request('GET', '/measurement/' . $saved->getId() . '/edit');
        self::assertInputValueSame('measurement_edit[measuredAt]', $today);
    }

    public function testFilterLimitsTableAndChartAndSurvivesChanges(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $workbook = (new Workbook())->setTitle('Waga')->setOwner($user);
        $em->persist($workbook);
        foreach (['2020-01-01' => '90.00', '2020-01-10' => '85.00', '2020-01-20' => '80.00'] as $date => $value) {
            $em->persist((new Measurement())
                ->setWorkbook($workbook)
                ->setValue($value)
                ->setMeasuredAt(new \DateTimeImmutable($date)));
        }
        $recent = (new Measurement())->setWorkbook($workbook)->setValue('70.00')->setMeasuredAt(new \DateTimeImmutable('-2 days'));
        $em->persist($recent);
        $em->flush();

        $chartValues = static function ($crawler): array {
            preg_match('/const rawPoints = (\[.*?\]);/', $crawler->filter('#sheet script')->text(), $points);

            return array_column(json_decode($points[1], true), 'value');
        };
        $url = '/sheet/' . $workbook->getId();

        // no filter: every measurement in the table, last 30 days on the chart
        $crawler = $client->request('GET', $url);
        self::assertCount(4, $crawler->filter('tbody tr'));
        self::assertEquals([70], $chartValues($crawler));

        // both days are included
        $crawler = $client->submitForm('Filtruj', ['from' => '2020-01-01', 'to' => '2020-01-10'], 'GET');
        self::assertCount(2, $crawler->filter('tbody tr'));
        self::assertEquals([90, 85], $chartValues($crawler));

        // editing in the row keeps the filter
        $crawler = $client->click($crawler->filter('a[title="Edytuj"]')->first()->link());
        self::assertCount(2, $crawler->filter('tbody tr'));
        self::assertCount(1, $crawler->filter('tbody tr.sheet-table__edit'));
        $client->submitForm('Zapisz', ['measurement_edit[value]' => '84']);
        self::assertResponseRedirects($url . '?from=2020-01-01&to=2020-01-10');
        $crawler = $client->followRedirect();
        self::assertEquals([90, 84], $chartValues($crawler));

        $client->submit($crawler->filter('button[title="Usuń"]')->first()->form());
        self::assertResponseRedirects($url . '?from=2020-01-01&to=2020-01-10');
        self::assertEquals([90], $chartValues($client->followRedirect()));

        $crawler = $client->clickLink('Wyczyść');
        self::assertCount(3, $crawler->filter('tbody tr'));

        $client->request('GET', $url . '?from=abc');
        self::assertResponseStatusCodeSame(404);
    }

    public function testGoalIsPassedToChartOnlyWhenSet(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $workbook = (new Workbook())->setTitle('Waga')->setUnit('kg')->setOwner($user);
        $em->persist($workbook);
        $em->persist((new Measurement())->setWorkbook($workbook)->setValue('80.00')->setMeasuredAt(new \DateTimeImmutable('-2 days')));
        $em->flush();

        $crawler = $client->request('GET', '/sheet/' . $workbook->getId());
        self::assertStringContainsString('const goal = null;', $crawler->filter('#sheet script')->text());
        self::assertSelectorTextNotContains('.sheet-heading', 'Cel:');

        $client->request('GET', '/sheet/' . $workbook->getId() . '/edit');
        $client->submitForm('Zapisz zmiany', ['workbook[targetValue]' => '78,5']);
        $crawler = $client->followRedirect();
        self::assertStringContainsString('const goal = "78.50";', $crawler->filter('#sheet script')->text());
        self::assertSelectorTextContains('main', 'Cel: 78,50 kg');
    }
}
