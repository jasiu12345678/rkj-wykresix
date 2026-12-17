<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class LocaleController extends AbstractController
{
    /**
     * Saves the chosen language in the session and goes back to the page the user came from.
     *
     * @param list<string> $enabledLocales
     */
    #[Route('/locale', name: 'app_locale', methods: ['POST'])]
    #[IsCsrfTokenValid('locale')]
    public function switch(Request $request, #[Autowire('%kernel.enabled_locales%')] array $enabledLocales): Response
    {
        $locale = $request->request->getString('locale');
        if (!\in_array($locale, $enabledLocales, true)) {
            throw $this->createNotFoundException();
        }

        $request->getSession()->set('_locale', $locale);

        // only go back to our own pages, never to another site
        $referer = (string) $request->headers->get('referer');
        if (str_starts_with($referer, $request->getSchemeAndHttpHost().'/')) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute('app_home');
    }
}
