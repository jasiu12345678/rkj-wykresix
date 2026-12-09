<?php

namespace App\Controller;

use App\Entity\Workbook;
use App\Repository\WorkbookRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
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
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('create_workbook', (string) $request->request->get('_token'))) {
                $this->addFlash('error', 'Nieprawidłowy token bezpieczeństwa CSRF.');
                return $this->redirectToRoute('app_sheet_new');
            }

            $title = trim((string) $request->request->get('title'));
            $unit = trim((string) $request->request->get('unit'));
            $rawTarget = str_replace(',', '.', trim((string) $request->request->get('target_value')));

            if ($title === '') {
                $this->addFlash('error', 'Nazwa skoroszytu jest wymagana.');
                return $this->redirectToRoute('app_sheet_new');
            }

            $workbook = new Workbook();
            $workbook->setTitle($title);
            $workbook->setUnit($unit !== '' ? $unit : null);
            $workbook->setOwner($this->getUser());

            if ($rawTarget !== '' && is_numeric($rawTarget)) {
                $workbook->setTargetValue(number_format((float) $rawTarget, 2, '.', ''));
            }

            $entityManager->persist($workbook);
            $entityManager->flush();

            $this->addFlash('success', 'Skoroszyt został utworzony.');

            return $this->redirectToRoute('app_sheet');
        }

        return $this->render('sheet/new.html.twig', [
            'controller_name' => 'SheetController',
        ]);
    }

    #[Route('/sheet/account', name: 'app_sheet_account', methods: ['GET'])]
    public function account(): Response
    {
        return $this->render('sheet/account.html.twig', [
            'controller_name' => 'SheetController',
        ]);
    }
}
