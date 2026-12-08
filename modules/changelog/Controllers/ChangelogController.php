<?php

namespace Modules\Changelog\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authorization\Permission;
use FusionGen\Identity\IdentityService;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use Modules\Changelog\Infrastructure\ChangelogRepository;
use Psr\Log\LoggerInterface;

final class ChangelogController extends Controller
{
    private ChangelogRepository $changes;
    private IdentityService $identity;
    private SmartyRenderer $renderer;
    private ThemePageRenderer $theme;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->changes = new ChangelogRepository(db_connect(), service('fusionDataCache'));
        $this->identity = service('identity');
        $this->renderer = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
    }

    public function index(): string
    {
        $groups = [];
        $changes = $this->changes->latest($this->limit());
        foreach ($changes as $change) {
            $date = gmdate('Y-m-d', (int) $change['time']);
            $type = (string) $change['typeName'];
            $groups[$date][$type][] = [
                'message' => (string) $change['changelog'],
                'author' => (string) $change['author'],
            ];
        }

        $categories = $this->changes->categories();
        $content = $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'index.tpl', [
            'groups' => $groups,
            'hasGroups' => $groups !== [],
            'categories' => $categories,
            'hasCategories' => $categories !== [],
            'canAddCategory' => $this->can('add_category'),
            'canAddChange' => $this->can('add_change'),
            'categoryAction' => site_url('changelog/categories'),
            'changeAction' => site_url('changelog/changes'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'locale' => $this->request->getLocale(),
            'text' => $this->text(),
        ]);

        return $this->theme->render(
            $content,
            (string) lang('Changelog.title'),
            $this->request->getLocale(),
            scripts: 'js/changelog.js',
        );
    }

    public function createCategory(): ResponseInterface|string
    {
        $input = ['name' => trim((string) $this->request->getPost('name'))];
        if (!$this->validateData($input, ['name' => 'required|max_length[50]'])) {
            return $this->response->setStatusCode(422)->setBody((string) lang('Changelog.invalidCategory'));
        }
        $this->changes->createCategory($input['name']);

        return $this->response->redirect(site_url('changelog'));
    }

    public function createChange(): ResponseInterface|string
    {
        $input = $this->changeInput();
        if (!$this->validateData($input, $this->changeRules())) {
            return $this->response->setStatusCode(422)->setBody((string) lang('Changelog.invalidChange'));
        }
        if (!$this->changes->categoryExists((int) $input['category'])) {
            return $this->response->setStatusCode(422)->setBody((string) lang('Changelog.invalidCategory'));
        }
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(403)->setBody((string) lang('Security.forbidden'));
        }
        $this->changes->createChange((int) $input['category'], $input['message'], $principal->nickname);

        return $this->response->redirect(site_url('changelog'));
    }

    /** @return array<string, string> */
    private function changeInput(): array
    {
        return ['category' => (string) $this->request->getPost('category'), 'message' => trim((string) $this->request->getPost('message'))];
    }

    /** @return array<string, string> */
    private function changeRules(): array
    {
        return ['category' => 'required|is_natural_no_zero', 'message' => 'required|max_length[65000]'];
    }

    private function limit(): int
    {
        $configuration = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Changelog.php';

        return is_array($configuration) && is_int($configuration['limit'] ?? null) && $configuration['limit'] >= 1 && $configuration['limit'] <= 100
            ? $configuration['limit']
            : 10;
    }

    private function can(string $permission): bool
    {
        return service('authorization')->isGranted(new Permission('changelog', $permission));
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = ['title', 'noChanges', 'categoryName', 'newCategory', 'changeMessage', 'newChange', 'add'];

        return array_combine($keys, array_map(static fn (string $key): string => (string) lang('Changelog.' . $key), $keys));
    }
}
