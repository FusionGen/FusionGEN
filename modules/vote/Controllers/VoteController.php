<?php

namespace Modules\Vote\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Identity\IdentityService;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use Modules\Vote\Infrastructure\CallbackRegistry;
use Modules\Vote\Infrastructure\VoteConfiguration;
use Modules\Vote\Infrastructure\VoteRepository;
use Psr\Log\LoggerInterface;

final class VoteController extends Controller
{
    private IdentityService $identity;
    private VoteRepository $votes;
    private VoteConfiguration $configuration;
    private CallbackRegistry $callbacks;
    private SmartyRenderer $renderer;
    private ThemePageRenderer $theme;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->response->setHeader('Cache-Control', 'private, no-store, max-age=0');
        $this->identity = service('identity');
        $this->votes = module_service('vote', 'votes');
        $this->configuration = module_service('vote', 'configuration');
        $this->callbacks = module_service('vote', 'callbacks');
        $this->renderer = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
    }

    public function index(): ResponseInterface|string
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->redirect(site_url('login'));
        }
        $sites = $this->votes->sites($principal->accountId, $this->request->getIPAddress());
        foreach ($sites as &$site) {
            $remaining = max(0, (int) $site['nextVoteAt'] - time());
            $site['remaining'] = $this->duration($remaining);
            $site['callback'] = (int) $site['callback_enabled'] === 1;
            $site['unavailable'] = !$this->safeUrl((string) $site['vote_url'])
                || ($site['callback'] && $this->callbacks->forUrl((string) $site['vote_url']) === null);
            $site['vote_image'] = $this->voteImage((string) $site['vote_image']);
        }
        unset($site);

        $content = $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'index.tpl', [
            'sites' => $sites,
            'hasSites' => $sites !== [],
            'action' => site_url('vote/site'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'csrfUrl' => site_url('captcha/csrf'),
            'formRequestUrl' => site_url('assets/fusiongen/js/form-request.js'),
            'text' => $this->text(),
        ]);

        return $this->theme->render(
            $content,
            (string) lang('Vote.votePanel'),
            $this->request->getLocale(),
            styles: ['css/vote.css'],
            scripts: ['js/vote.js'],
        );
    }

    public function site(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(401);
        }
        $input = ['id' => (string) $this->request->getPost('id')];
        if (!$this->validateData($input, ['id' => 'required|is_natural_no_zero'])) {
            return $this->error(422, 'invalidSite');
        }
        $site = $this->votes->site((int) $input['id']);
        if ($site === null) {
            return $this->error(404, 'invalidSite');
        }
        if (!$this->safeUrl((string) $site['vote_url'])) {
            return $this->error(503, 'unavailable');
        }

        $url = (string) $site['vote_url'];
        if ((int) $site['callback_enabled'] === 1) {
            $provider = $this->callbacks->forUrl($url);
            if ($provider === null) {
                return $this->error(503, 'callbackUnavailable');
            }
            $url = $provider->voteUrl($url, $principal->accountId);
        } else {
            $url = $this->clickVoteUrl($url, $principal->accountId);
            if (!$this->votes->credit(
                $site,
                $principal->accountId,
                $this->request->getIPAddress(),
                $this->configuration->ipLock,
            )) {
                return $this->error(409, 'alreadyVoted');
            }
        }

        return $this->response->setJSON([
            'status' => 'success',
            'url' => $url,
            'csrfHash' => csrf_hash(),
        ]);
    }

    private function safeUrl(string $url): bool
    {
        $templateHost = parse_url($url, PHP_URL_HOST);
        if (!is_string($templateHost) || str_contains($templateHost, '{user_id}')) {
            return false;
        }
        $candidate = $this->clickVoteUrl($url, 1);
        $parts = parse_url($candidate);
        if (
            !is_array($parts)
            || array_key_exists('user', $parts)
            || array_key_exists('pass', $parts)
            || array_key_exists('port', $parts)
            || array_key_exists('fragment', $parts)
        ) {
            return false;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));

        return filter_var($candidate, FILTER_VALIDATE_URL) !== false
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && str_contains($host, '.')
            && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }

    private function clickVoteUrl(string $url, int $accountId): string
    {
        return str_replace('{user_id}', (string) $accountId, $url);
    }

    private function voteImage(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        if (preg_match('~(?:^|/)application/modules/vote/images/vote_sites/([a-z0-9][a-z0-9._-]*\.(?:png|gif|jpe?g|webp))$~Di', $path, $match) !== 1) {
            return $url;
        }
        $file = $match[1];
        if (!is_file(dirname(__DIR__) . '/Assets/images/vote_sites/' . $file)) {
            return '';
        }

        return site_url('assets/modules/vote/images/vote_sites/' . rawurlencode($file));
    }

    private function error(int $status, string $key): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON([
            'status' => 'error',
            'errors' => ['vote' => (string) lang('Vote.' . $key)],
            'csrfHash' => csrf_hash(),
        ]);
    }

    private function duration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        $hourText = $hours > 0
            ? $hours . ' ' . lang('Vote.hours') . ' '
            : '';

        return trim($hourText . $minutes . ' ' . lang('Vote.minutes'));
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = ['votePanel', 'voteNow', 'remaining', 'votingPoint', 'votingPoints', 'noSites', 'unavailable'];

        return array_combine($keys, array_map(static fn (string $key): string => (string) lang('Vote.' . $key), $keys));
    }
}
