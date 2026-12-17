<?php

namespace App\Controller;

use App\Dto\DateRange;
use App\Entity\Measurement;
use App\Entity\Workbook;
use App\Form\MeasurementType;
use App\Repository\MeasurementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class MeasurementController extends AbstractController
{
    #[Route('/sheet/{id}', name: 'app_sheet_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(
        Workbook $workbook,
        MeasurementRepository $measurementRepository,
        #[MapQueryString] DateRange $range = new DateRange(),
    ): Response {
        $this->denyAccessUnlessOwner($workbook);

        return $this->render('measurement/show.html.twig', [
            ...$this->sheetData($workbook, $range, $measurementRepository),
            'form' => $this->createNewForm($workbook, $range),
        ]);
    }

    #[Route('/sheet/{id}/measurement/new', name: 'measurement_new', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function new(
        Workbook $workbook,
        Request $request,
        EntityManagerInterface $entityManager,
        MeasurementRepository $measurementRepository,
        #[MapQueryString] DateRange $range = new DateRange(),
    ): Response {
        $this->denyAccessUnlessOwner($workbook);

        $form = $this->createNewForm($workbook, $range);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($form->getData());
            $entityManager->flush();

            $this->addFlash('success', 'Pomiar został dodany.');

            return $this->redirectToSheet($workbook, $range);
        }

        // same page again, with errors under the fields and the typed values kept
        return $this->render('measurement/show.html.twig', [
            ...$this->sheetData($workbook, $range, $measurementRepository),
            'form' => $form,
        ]);
    }

    // FR-23: the workbook page with one row changed into a form
    #[Route('/measurement/{id}/edit', name: 'measurement_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        Measurement $measurement,
        Request $request,
        EntityManagerInterface $entityManager,
        MeasurementRepository $measurementRepository,
        FormFactoryInterface $formFactory,
        #[MapQueryString] DateRange $range = new DateRange(),
    ): Response {
        $workbook = $measurement->getWorkbook();
        if (!$workbook instanceof Workbook) {
            throw $this->createNotFoundException('Nie znaleziono skoroszytu dla tego pomiaru.');
        }

        $this->denyAccessUnlessOwner($workbook);

        // read before the form changes the measurement, so the chart never shows unsaved values
        $sheetData = $this->sheetData($workbook, $range, $measurementRepository);

        // own name: the "add" form is on the same page
        $form = $formFactory->createNamed('measurement_edit', MeasurementType::class, $measurement, [
            'action' => $this->generateUrl('measurement_edit', ['id' => $measurement->getId()] + $range->toQuery()),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Pomiar został zaktualizowany.');

            return $this->redirectToSheet($workbook, $range);
        }

        return $this->render('measurement/show.html.twig', [
            ...$sheetData,
            'form' => $this->createNewForm($workbook, $range),
            'editForm' => $form,
        ]);
    }

    #[Route('/measurement/{id}/delete', name: 'measurement_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        Measurement $measurement,
        Request $request,
        EntityManagerInterface $entityManager,
        #[MapQueryString] DateRange $range = new DateRange(),
    ): Response {
        $workbook = $measurement->getWorkbook();
        if (!$workbook instanceof Workbook) {
            throw $this->createNotFoundException('Nie znaleziono skoroszytu dla tego pomiaru.');
        }

        $this->denyAccessUnlessOwner($workbook);

        if (!$this->isCsrfTokenValid('delete_measurement_' . $measurement->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Nieprawidłowy token bezpieczeństwa CSRF.');
            return $this->redirectToSheet($workbook, $range);
        }

        $entityManager->remove($measurement);
        $entityManager->flush();

        $this->addFlash('success', 'Pomiar został usunięty.');

        return $this->redirectToSheet($workbook, $range);
    }

    private function createNewForm(Workbook $workbook, DateRange $range): FormInterface
    {
        $measurement = new Measurement();
        $measurement->setWorkbook($workbook);
        $measurement->setMeasuredAt(MeasurementType::today());

        return $this->createForm(MeasurementType::class, $measurement, [
            'action' => $this->generateUrl('measurement_new', ['id' => $workbook->getId()] + $range->toQuery()),
        ]);
    }

    /**
     * @return array<string, mixed> template variables shared by the workbook page actions
     */
    private function sheetData(Workbook $workbook, DateRange $range, MeasurementRepository $measurementRepository): array
    {
        $measurements = $measurementRepository->findNewestFirst($workbook, $range);

        return [
            'workbook' => $workbook,
            'range' => $range,
            'measurements' => $measurements,
            'chartPoints' => $measurementRepository->toChartPoints($measurements, $range),
        ];
    }

    private function redirectToSheet(Workbook $workbook, DateRange $range): Response
    {
        return $this->redirectToRoute('app_sheet_show', ['id' => $workbook->getId()] + $range->toQuery());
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
}
