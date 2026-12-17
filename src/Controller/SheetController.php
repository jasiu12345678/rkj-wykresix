<?php

namespace App\Controller;

use App\Entity\Workbook;
use App\Form\WorkbookType;
use App\Repository\WorkbookRepository;
use App\Security\Voter\WorkbookVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class SheetController extends AbstractController
{
    #[Route('/sheet', name: 'app_sheet', methods: ['GET'])]
    public function index(WorkbookRepository $workbookRepository): Response
    {
        $workbooks = $workbookRepository->findBy(
            ['owner' => $this->getUser()],
            ['updatedAt' => 'DESC', 'id' => 'DESC']
        );

        return $this->render('sheet/index.html.twig', [
            'controller_name' => 'SheetController',
            'workbooks' => $workbooks,
        ]);
    }

    #[Route('/sheet/new', name: 'app_sheet_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $workbook = new Workbook();
        $workbook->setOwner($this->getUser());

        $form = $this->createForm(WorkbookType::class, $workbook);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($workbook);
            $entityManager->flush();

            $this->addFlash('success', 'Skoroszyt został utworzony.');

            return $this->redirectToRoute('app_sheet_show', ['id' => $workbook->getId()]);
        }

        return $this->render('sheet/new.html.twig', [
            'form' => $form,
        ]);
    }

    // FR-15: change title, unit and target
    #[Route('/sheet/{id}/edit', name: 'app_sheet_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(WorkbookVoter::EDIT, subject: 'workbook')]
    public function edit(Workbook $workbook, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(WorkbookType::class, $workbook);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $workbook->setUpdatedAt(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Warsaw')));
            $entityManager->flush();

            $this->addFlash('success', 'Zmiany zostały zapisane.');

            return $this->redirectToRoute('app_sheet_show', ['id' => $workbook->getId()]);
        }

        return $this->render('sheet/edit.html.twig', [
            'form' => $form,
            'workbook' => $workbook,
        ]);
    }

    // FR-17: turn the public link on or off
    #[Route('/sheet/{id}/share', name: 'app_sheet_share', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(WorkbookVoter::EDIT, subject: 'workbook')]
    #[IsCsrfTokenValid('share_workbook')]
    public function share(Workbook $workbook, Request $request, EntityManagerInterface $entityManager): Response
    {
        $enabled = $request->request->getBoolean('enabled');

        $workbook->setIsPublic($enabled);
        if (!$enabled) {
            // the old link stops working for good, turning sharing on again makes a new one
            $workbook->setShareToken(null);
        } elseif (null === $workbook->getShareToken()) {
            $workbook->setShareToken(bin2hex(random_bytes(32)));
        }
        $entityManager->flush();

        $this->addFlash('success', $enabled ? 'Udostępnianie włączone.' : 'Udostępnianie wyłączone. Stary link już nie działa.');

        return $this->redirectToRoute('app_sheet_edit', ['id' => $workbook->getId()]);
    }

    // FR-16: measurements are deleted together with the workbook
    #[Route('/sheet/{id}/delete', name: 'app_sheet_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(WorkbookVoter::EDIT, subject: 'workbook')]
    #[IsCsrfTokenValid('delete_workbook')]
    public function delete(Workbook $workbook, EntityManagerInterface $entityManager): Response
    {
        $entityManager->remove($workbook);
        $entityManager->flush();

        $this->addFlash('success', 'Skoroszyt został usunięty.');

        return $this->redirectToRoute('app_sheet');
    }

    #[Route('/sheet/account', name: 'app_sheet_account', methods: ['GET'])]
    public function account(): Response
    {
        return $this->render('sheet/account.html.twig', [
            'controller_name' => 'SheetController',
        ]);
    }
}
