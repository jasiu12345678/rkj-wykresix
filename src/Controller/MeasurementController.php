<?php

namespace App\Controller;

use App\Entity\Measurement;
use App\Entity\Workbook;
use App\Repository\MeasurementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class MeasurementController extends AbstractController
{
    #[Route('/sheet/{id}', name: 'app_sheet_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(
        Workbook $workbook,
        MeasurementRepository $measurementRepository
    ): Response {
        $this->denyAccessUnlessOwner($workbook);

        $measurements = $measurementRepository->findBy(
            ['workbook' => $workbook],
            ['measuredAt' => 'DESC', 'id' => 'DESC']
        );

        $chartPoints = array_map(
            static fn (Measurement $measurement): array => [
                'date' => $measurement->getMeasuredAt()?->format('Y-m-d'),
                'value' => (float) $measurement->getValue(),
                'note' => $measurement->getNote(),
            ],
            array_reverse($measurements)
        );

        return $this->render('measurement/show.html.twig', [
            'workbook' => $workbook,
            'measurements' => $measurements,
            'chartPoints' => $chartPoints,
        ]);
    }

    #[Route('/sheet/{id}/measurement/new', name: 'measurement_new', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function new(
        Workbook $workbook,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessOwner($workbook);

        if (!$this->isCsrfTokenValid('create_measurement_' . $workbook->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Nieprawidłowy token bezpieczeństwa CSRF.');
            return $this->redirectToRoute('app_sheet_show', ['id' => $workbook->getId()]);
        }

        $rawValue = str_replace(',', '.', trim((string) $request->request->get('value')));
        $rawDate = trim((string) $request->request->get('measured_at'));
        $note = trim((string) $request->request->get('note'));

        if (!is_numeric($rawValue)) {
            $this->addFlash('error', 'Wartość pomiaru musi być liczbą.');
            return $this->redirectToRoute('app_sheet_show', ['id' => $workbook->getId()]);
        }

        $measuredAt = $this->parseDate($rawDate);
        if ($measuredAt === null) {
            $this->addFlash('error', 'Nieprawidłowy format daty pomiaru.');
            return $this->redirectToRoute('app_sheet_show', ['id' => $workbook->getId()]);
        }

        $measurement = new Measurement();
        $measurement->setWorkbook($workbook);
        $measurement->setValue(number_format((float) $rawValue, 2, '.', ''));
        $measurement->setMeasuredAt($measuredAt);
        $measurement->setNote($note !== '' ? $note : null);

        $entityManager->persist($measurement);
        $entityManager->flush();

        $this->addFlash('success', 'Pomiar został dodany.');

        return $this->redirectToRoute('app_sheet_show', ['id' => $workbook->getId()]);
    }

    #[Route('/measurement/{id}/edit', name: 'measurement_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        Measurement $measurement,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $workbook = $measurement->getWorkbook();
        if (!$workbook instanceof Workbook) {
            throw $this->createNotFoundException('Nie znaleziono skoroszytu dla tego pomiaru.');
        }

        $this->denyAccessUnlessOwner($workbook);

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit_measurement_' . $measurement->getId(), (string) $request->request->get('_token'))) {
                $this->addFlash('error', 'Nieprawidłowy token bezpieczeństwa CSRF.');
                return $this->redirectToRoute('measurement_edit', ['id' => $measurement->getId()]);
            }

            $rawValue = str_replace(',', '.', trim((string) $request->request->get('value')));
            $rawDate = trim((string) $request->request->get('measured_at'));
            $note = trim((string) $request->request->get('note'));

            if (!is_numeric($rawValue)) {
                $this->addFlash('error', 'Wartość pomiaru musi być liczbą.');
                return $this->redirectToRoute('measurement_edit', ['id' => $measurement->getId()]);
            }

            $measuredAt = $this->parseDate($rawDate);
            if ($measuredAt === null) {
                $this->addFlash('error', 'Nieprawidłowy format daty pomiaru.');
                return $this->redirectToRoute('measurement_edit', ['id' => $measurement->getId()]);
            }

            $measurement->setValue(number_format((float) $rawValue, 2, '.', ''));
            $measurement->setMeasuredAt($measuredAt);
            $measurement->setNote($note !== '' ? $note : null);

            $entityManager->flush();

            $this->addFlash('success', 'Pomiar został zaktualizowany.');

            return $this->redirectToRoute('app_sheet_show', ['id' => $workbook->getId()]);
        }

        return $this->render('measurement/edit.html.twig', [
            'measurement' => $measurement,
            'workbook' => $workbook,
        ]);
    }

    #[Route('/measurement/{id}/delete', name: 'measurement_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        Measurement $measurement,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $workbook = $measurement->getWorkbook();
        if (!$workbook instanceof Workbook) {
            throw $this->createNotFoundException('Nie znaleziono skoroszytu dla tego pomiaru.');
        }

        $this->denyAccessUnlessOwner($workbook);

        if (!$this->isCsrfTokenValid('delete_measurement_' . $measurement->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Nieprawidłowy token bezpieczeństwa CSRF.');
            return $this->redirectToRoute('app_sheet_show', ['id' => $workbook->getId()]);
        }

        $workbookId = $workbook->getId();

        $entityManager->remove($measurement);
        $entityManager->flush();

        $this->addFlash('success', 'Pomiar został usunięty.');

        return $this->redirectToRoute('app_sheet_show', ['id' => $workbookId]);
    }

    private function denyAccessUnlessOwner(Workbook $workbook): void
    {
        $user = $this->getUser();
        $owner = method_exists($workbook, 'getOwner')
            ? $workbook->getOwner()
            : (method_exists($workbook, 'getUser') ? $workbook->getUser() : null);

        if ($user === null || $owner === null || $owner !== $user) {
            throw $this->createAccessDeniedException('Nie masz dostępu do tego skoroszytu.');
        }
    }

    private function parseDate(string $rawDate): ?\DateTimeImmutable
    {
        $tz = new \DateTimeZone('Europe/Warsaw');

        if ($rawDate === '') {
            return new \DateTimeImmutable('today', $tz);
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $rawDate, $tz);

        return $date !== false ? $date : null;
    }
}
