<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Uses the language saved in the session by LocaleController.
 */
final class LocaleListener
{
    // must run before Symfony's own LocaleListener (priority 16)
    #[AsEventListener(priority: 20)]
    public function onRequestEvent(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$request->hasPreviousSession()) {
            return;
        }

        $request->setLocale($request->getSession()->get('_locale', $request->getDefaultLocale()));
    }
}
