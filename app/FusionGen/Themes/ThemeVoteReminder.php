<?php

declare(strict_types=1);

namespace FusionGen\Themes;

use CodeIgniter\HTTP\IncomingRequest;
use Config\Site;
use FusionGen\Validation\InternalPathRules;

/** Creates the server-controlled vote reminder state without exposing its cookie to JavaScript. */
final class ThemeVoteReminder
{
    private const COOKIE_NAME = 'fusiongen_vote_reminder';

    public function __construct(private readonly Site $site)
    {
    }

    /** @return array{show: bool, imageUrl: string} */
    public function current(): array
    {
        $hidden = ['show' => false, 'imageUrl' => ''];
        if (!$this->site->voteReminder) {
            return $hidden;
        }

        $request = service('request');
        if (
            !$request instanceof IncomingRequest
            || strtolower($request->getMethod()) !== 'get'
            || $request->isAJAX()
            || service('response')->getStatusCode() >= 400
            || $request->getCookie(self::COOKIE_NAME) !== null
        ) {
            return $hidden;
        }

        service('response')->setCookie([
            'name' => self::COOKIE_NAME,
            'value' => '1',
            'expire' => $this->site->reminderInterval,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        return [
            'show' => true,
            'imageUrl' => $this->imageUrl($this->site->voteReminderImage),
        ];
    }

    private function imageUrl(string $path): string
    {
        $path = trim($path);
        if ($path === '' || !InternalPathRules::isInternalPublicImage($path)) {
            return '';
        }

        return site_url(ltrim($path, '/'));
    }
}
