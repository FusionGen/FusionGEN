<?php

declare(strict_types=1);

namespace FusionGen\Themes;

use CodeIgniter\HTTP\IncomingRequest;
use Config\Site;

/** Supplies consent-gated GA4 state without loading third-party code server-side. */
final class ThemeAnalytics
{
    private const COOKIE_NAME = 'fusiongen_analytics_consent';
    private const ACCEPTED = 'accepted';
    private const DECLINED = 'declined';

    public function __construct(private readonly Site $site)
    {
    }

    /**
     * @return array{
     *     configured: bool,
     *     measurementId: string,
     *     consent: string,
     *     showPrompt: bool,
     *     cookieName: string
     * }
     */
    public function current(): array
    {
        $configured = $this->site->analytics !== '';
        $request = service('request');
        $consent = $request instanceof IncomingRequest
            ? (string) $request->getCookie(self::COOKIE_NAME)
            : '';
        if (!in_array($consent, [self::ACCEPTED, self::DECLINED], true)) {
            $consent = '';
        }

        $showPrompt = $configured
            && $consent === ''
            && $request instanceof IncomingRequest
            && strtolower($request->getMethod()) === 'get'
            && !$request->isAJAX()
            && service('response')->getStatusCode() < 400;

        return [
            'configured' => $configured,
            'measurementId' => $configured ? $this->site->analytics : '',
            'consent' => $consent,
            'showPrompt' => $showPrompt,
            'cookieName' => self::COOKIE_NAME,
        ];
    }
}
