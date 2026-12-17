<?php

namespace App\Controller;

use App\Dto\DateRange;
use App\Entity\Workbook;
use App\Repository\MeasurementRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

final class ShareController extends AbstractController
{
    // FR-17: read-only page, no login needed
    #[Route('/share/{shareToken:workbook}', name: 'app_share', requirements: ['shareToken' => '[a-f0-9]{64}'], methods: ['GET'])]
    public function show(
        Workbook $workbook,
        MeasurementRepository $measurementRepository,
        #[MapQueryString] DateRange $range = new DateRange(),
    ): Response {
        if (!$workbook->isPublic()) {
            throw $this->createNotFoundException();
        }

        $measurements = $measurementRepository->findNewestFirst($workbook, $range);

        $response = $this->render('share/show.html.twig', [
            'workbook' => $workbook,
            'measurements' => $measurements,
            'chartPoints' => $measurementRepository->toChartPoints($measurements, $range),
            'range' => $range,
        ]);
        // keep shared workbooks out of search engines
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
