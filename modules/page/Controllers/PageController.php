<?php

namespace Modules\Page\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authorization\Permission;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Security\CmsHtmlSanitizer;
use FusionGen\Themes\ThemePageRenderer;
use Modules\Page\Infrastructure\PageRepository;
use Modules\Page\Domain\PageIdentifier;
use Modules\Page\Infrastructure\PageAccessRepository;
use Psr\Log\LoggerInterface;

/** Public native CI4 pages with explicit restricted-page authorization. */
final class PageController extends Controller
{
    private PageRepository $pages;
    private SmartyRenderer $renderer;
    private PageAccessRepository $access;
    private ThemePageRenderer $theme;
    private CmsHtmlSanitizer $html;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->pages = new PageRepository(db_connect(), service('fusionDataCache'));
        $this->renderer = service('smartyRenderer');
        $configuration = config(\Config\FusionGen::class);
        $this->access = new PageAccessRepository(
            db_connect(),
            $configuration->guestGroupId,
            $configuration->playerGroupId,
            config(\Config\Owner::class)->accountId,
        );
        $this->theme = service('themePageRenderer');
        $this->html = service('cmsHtmlSanitizer');
    }

    public function show(string $identifier): string|ResponseInterface
    {
        $identifier = PageIdentifier::normalize($identifier);
        if ($identifier === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $page = $this->pages->findByIdentifier($identifier, $this->request->getLocale());
        if ($page === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $principal = service('identity')->current();
        if (
            $page->restricted
            && !service('authorization')->isGranted(new Permission('page', 'view_restricted'))
            && !$this->access->canView($page->accessPermission, $principal?->accountId)
        ) {
            return $this->response->setStatusCode(403)->setBody((string) lang('Security.forbidden'));
        }

        $content = $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'show.tpl', [
            'page' => [
                'id' => $page->id,
                'identifier' => $page->identifier,
                'title' => $page->title,
                'content' => $this->html->sanitize($page->content),
            ],
        ]);

        return $this->theme->render($content, $page->title, $this->request->getLocale());
    }
}
