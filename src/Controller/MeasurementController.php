<?php

namespace App\Controller;

use App\Entity\Measurement;
use App\Entity\Workbook;
use App\Form\MeasurementType;
use App\Repository\MeasurementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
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

        return $this->renderSheet($workbook, $this->createNewForm($workbook), $measurementRepository);
    }

    #[Route('/sheet/{id}/measurement/new', name: 'measurement_new', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function new(
        Workbook $workbook,
        Request $request,
        EntityManagerInterface $entityManager,
        MeasurementRepository $measurementRepository
    ): Response {
        $this->denyAccessUnlessOwner($workbook);

        $form = $this->createNewForm($workbook);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($form->getData());
            $entityManager->flush();

            $this->addFlash('success', 'Pomiar został dodany.');

            return $this->redirectToRoute('app_sheet_show', ['id' => $workbook->getId()]);
        }

        // same page again, with errors under the fields and the typed values kept
        return $this->renderSheet($workbook, $form, $measurementRepository);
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

        $form = $this->createForm(MeasurementType::class, $measurement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Pomiar został zaktualizowany.');

            return $this->redirectToRoute('app_sheet_show', ['id' => $workbook->getId()]);
        }

        return $this->render('measurement/edit.html.twig', [
            'form' => $form,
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

    private function createNewForm(Workbook $workbook): FormInterface
    {
        $measurement = new Measurement();
        $measurement->setWorkbook($workbook);
        $measurement->setMeasuredAt(MeasurementType::today());

        return $this->createForm(MeasurementType::class, $measurement, [
            'action' => $this->generateUrl('measurement_new', ['id' => $workbook->getId()]),
        ]);
    }

    private function renderSheet(
        Workbook $workbook,
        FormInterface $form,
        MeasurementRepository $measurementRepository
    ): Response {
        $measurements = $measurementRepository->findNewestFirst($workbook);

        return $this->render('measurement/show.html.twig', [
            'workbook' => $workbook,
            'measurements' => $measurements,
            'chartPoints' => $measurementRepository->toChartPoints($measurements),
            'form' => $form,
        ]);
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
