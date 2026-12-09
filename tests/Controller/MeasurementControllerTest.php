<?php

namespace App\Tests\Controller;

use App\Entity\Measurement;
use App\Entity\Workbook;
use App\Tests\CreatesUser;
use Doctrine\ORM\EntityManagerInterface;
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

        // 1. Відкриваємо сторінку зошита і беремо CSRF-токен форми додавання
        $crawler = $client->request('GET', '/sheet/' . $workbook->getId());
        self::assertResponseIsSuccessful();

        $token = $crawler->filter('form[action$="/measurement/new"] input[name="_token"]')->attr('value');
        self::assertNotEmpty($token);

        // 2. Додаємо вимірювання
        $client->request('POST', '/sheet/' . $workbook->getId() . '/measurement/new', [
            '_token' => $token,
            'value' => '75,50',
            'measured_at' => '2026-12-09',
            'note' => 'testowy pomiar',
        ]);

        self::assertResponseRedirects('/sheet/' . $workbook->getId());
        $crawler = $client->followRedirect();
        self::assertSelectorTextContains('body', '75.50');
        self::assertSelectorTextContains('body', 'testowy pomiar');

        /** @var Measurement|null $measurement */
        $measurement = $em->getRepository(Measurement::class)->findOneBy([
            'workbook' => $workbook,
            'note' => 'testowy pomiar',
        ]);
        self::assertNotNull($measurement);
        $measurementId = $measurement->getId();

        // 3. Редагуємо вимірювання
        $editCrawler = $client->request('GET', '/measurement/' . $measurementId . '/edit');
        self::assertResponseIsSuccessful();

        $editToken = $editCrawler->filter('form input[name="_token"]')->attr('value');
        self::assertNotEmpty($editToken);

        $client->request('POST', '/measurement/' . $measurementId . '/edit', [
            '_token' => $editToken,
            'value' => '74.20',
            'measured_at' => '2026-12-10',
            'note' => 'zaktualizowany pomiar',
        ]);

        self::assertResponseRedirects('/sheet/' . $workbook->getId());
        $crawler = $client->followRedirect();
        self::assertSelectorTextContains('body', '74.20');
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
}
