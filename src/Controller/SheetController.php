<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SheetController extends AbstractController
{
    #[Route('/sheet', name: 'app_sheet')]
    public function index(): Response
    {
        return $this->render('sheet/index.html.twig', [
            'controller_name' => 'SheetController',
        ]);
    }

    #[Route('/sheet/new', name: 'app_sheet_new')]
    public function new(): Response
    {
        return $this->render('sheet/new.html.twig', [
            'controller_name' => 'SheetController',
        ]);
    }

    #[Route('/sheet/account', name: 'app_sheet_account')]
    public function account(): Response
    {
        return $this->render('sheet/account.html.twig', [
            'controller_name' => 'SheetController',
        ]);
    }
}
