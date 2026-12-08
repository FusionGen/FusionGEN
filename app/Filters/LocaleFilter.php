<?php

namespace App\Filters;

use CodeIgniter\Events\Events;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\App;

/** Applies the user-selected supported locale before controllers render content. */
final class LocaleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $supported = config(App::class)->supportedLocales;
        $session = service('session');
        $requestedLocale = $request instanceof IncomingRequest
            ? strtolower(trim((string) $request->getGet('lang')))
            : '';

        if (in_array($requestedLocale, $supported, true)) {
            $session->set('fusiongen_locale', $requestedLocale);
        }

        $locale = $session->get('fusiongen_locale');
        if (!is_string($locale) || !in_array($locale, $supported, true)) {
            $locale = service('identity')->current()?->locale;
        }
        if (!is_string($locale) || !in_array($locale, $supported, true)) {
            $locale = config(\Config\Site::class)->defaultLocale;
        }
        if (
            (!is_string($locale) || !in_array($locale, $supported, true))
            && $request instanceof IncomingRequest
        ) {
            $locale = $request->negotiate('language', $supported);
        }
        if (is_string($locale) && in_array($locale, $supported, true)) {
            $request->setLocale($locale);
            service('language')->setLocale($locale);
        }
        Events::trigger('fusiongen.httpRequest', $request);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
