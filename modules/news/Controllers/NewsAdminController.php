<?php

namespace Modules\News\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Identity\IdentityService;
use FusionGen\Localization\JsonTranslations;
use FusionGen\Security\CmsHtmlSanitizer;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\News\Infrastructure\NewsArticleRepository;
use Modules\News\Infrastructure\NewsImageStorage;
use Modules\News\Infrastructure\NewsVideoUrl;
use Psr\Log\LoggerInterface;

/** Native CI4 administration for text and video news articles. */
final class NewsAdminController extends Controller
{
    /** @var array<string, string> */
    private const LOCALES = ['en', 'de', 'es', 'fr', 'no', 'ro', 'se', 'ru', 'zh', 'ko'];

    private NewsArticleRepository $articles;
    private IdentityService $identity;
    private AdminPageRenderer $renderer;
    private NewsImageStorage $images;
    private NewsVideoUrl $videos;
    private CmsHtmlSanitizer $sanitizer;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->articles = module_service('news', 'articles');
        $this->identity = service('identity');
        $this->renderer = module_service('admin', 'pageRenderer');
        $this->images = new NewsImageStorage(ROOTPATH . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news', ROOTPATH . 'uploads' . DIRECTORY_SEPARATOR . 'news');
        $this->videos = new NewsVideoUrl();
        $this->sanitizer = service('cmsHtmlSanitizer');
    }

    public function index(): string
    {
        $articles = array_map(static fn (array $article): array => [
            'id' => (int) $article['id'],
            'headline' => JsonTranslations::value((string) ($article['headline'] ?? ''), 'en'),
            'authorId' => (int) $article['author_id'],
            'publishedAt' => gmdate('Y-m-d H:i', (int) $article['timestamp']),
            'commentsEnabled' => (int) $article['comments'] !== -1,
            'editUrl' => site_url('news/admin/' . $article['id']),
        ], $this->articles->allForAdministration());

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'admin_index.tpl', [
            'articles' => $articles,
            'hasArticles' => $articles !== [],
            'createUrl' => site_url('news/admin/new'),
        ], title: $this->text('adminTitle'), locale: $this->request->getLocale());
    }

    public function createForm(): string
    {
        return $this->renderForm($this->emptyArticle(), site_url('news/admin'), $this->text('createArticle'));
    }

    public function create(): ResponseInterface|string
    {
        $input = $this->input();
        if (!$this->validateData($input, $this->rules())) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm($input, site_url('news/admin'), $this->text('createArticle'), $this->validator->getErrors()));
        }
        if ($input['type'] === '1' && !$this->validateImageUploads(true)) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm(
                $input,
                site_url('news/admin'),
                $this->text('createArticle'),
                ['images' => $this->text('imageRules')],
            ));
        }
        if ($input['type'] === '2' && $this->videos->embed($input['type_content']) === null) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm($input, site_url('news/admin'), $this->text('createArticle'), ['type_content' => $this->text('validVideoUrl')]));
        }

        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(403)->setBody((string) lang('Security.forbidden'));
        }
        $media = '';
        try {
            $media = $this->mediaForCreate($input);
            $id = $this->articles->createForAdministration($principal->accountId, $this->persistenceData($input, $media));
        } catch (\RuntimeException $exception) {
            $this->images->deletePublished($this->publishedNames($media));
            return $this->response->setStatusCode(422)->setBody($this->renderForm($input, site_url('news/admin'), $this->text('createArticle'), ['images' => $exception->getMessage()]));
        }

        return $this->response->redirect(site_url('news/admin/' . $id));
    }

    public function editForm(int $id): string
    {
        $article = $this->articles->findForAdministration($id);
        if ($article === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->renderForm($this->formData($article), site_url('news/admin/' . $id), $this->text('editArticle'), [], $id);
    }

    public function update(int $id): ResponseInterface|string
    {
        $existing = $this->articles->findForAdministration($id);
        if ($existing === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $input = $this->input();
        if (!$this->validateData($input, $this->rules())) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm($input, site_url('news/admin/' . $id), $this->text('editArticle'), $this->validator->getErrors(), $id));
        }
        if ($input['type'] === '1' && !$this->validateImageUploads(false)) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm(
                $input,
                site_url('news/admin/' . $id),
                $this->text('editArticle'),
                ['images' => $this->text('imageRules')],
                $id,
            ));
        }
        if ($input['type'] === '2' && $this->videos->embed($input['type_content']) === null) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm($input, site_url('news/admin/' . $id), $this->text('editArticle'), ['type_content' => $this->text('validVideoUrl')], $id));
        }

        $created = [];
        try {
            [$media, $removed, $created] = $this->mediaForUpdate($input, $existing);
            if (!$this->articles->updateForAdministration($id, $this->persistenceData($input, $media))) {
                throw new \RuntimeException($this->text('articleUpdateFailed'));
            }
            $this->images->deletePublished($removed);
        } catch (\RuntimeException $exception) {
            $this->images->deletePublished($created);
            return $this->response->setStatusCode(422)->setBody($this->renderForm($input, site_url('news/admin/' . $id), $this->text('editArticle'), ['images' => $exception->getMessage()], $id));
        }

        return $this->response->redirect(site_url('news/admin/' . $id));
    }

    public function delete(int $id): ResponseInterface|string
    {
        if (!$this->validateData(['confirm' => $this->request->getPost('confirm')], ['confirm' => 'required|in_list[delete]'])) {
            return $this->response->setStatusCode(422)->setBody($this->text('invalidDeletion'));
        }
        $article = $this->articles->findForAdministration($id);
        if ($article === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($this->articles->deleteForAdministration($id)) {
            $this->images->deletePublished($this->imageNames($article));
        }

        return $this->response->redirect(site_url('news/admin'));
    }

    /** @return array<string, string> */
    private function input(): array
    {
        $input = [
            'comments_enabled' => (string) $this->request->getPost('comments_enabled'),
            'type' => (string) $this->request->getPost('type'),
            'type_content' => trim((string) $this->request->getPost('type_content')),
        ];
        foreach (self::LOCALES as $locale) {
            $input['headline_' . $locale] = trim((string) $this->request->getPost('headline_' . $locale));
            $input['content_' . $locale] = (string) $this->request->getPost('content_' . $locale);
        }

        return $input;
    }

    /** @return array<string, string> */
    private function rules(): array
    {
        $rules = ['comments_enabled' => 'required|in_list[0,1]', 'type' => 'required|in_list[0,1,2]', 'type_content' => 'permit_empty|max_length[2000]'];
        foreach (self::LOCALES as $locale) {
            $rules['headline_' . $locale] = $locale === 'en' ? 'required|max_length[70]' : 'permit_empty|max_length[70]';
            $rules['content_' . $locale] = $locale === 'en' ? 'required|max_length[65000]' : 'permit_empty|max_length[65000]';
        }

        return $rules;
    }

    private function validateImageUploads(bool $required): bool
    {
        $rules = [
            'max_size[images,10240]',
            'is_image[images]',
            'mime_in[images,image/jpeg,image/png,image/gif,image/webp]',
            'ext_in[images,jpg,jpeg,png,gif,webp]',
            'max_dims[images,1920,1080]',
        ];
        if ($required) {
            array_unshift($rules, 'uploaded[images]');
        }

        return $this->validate(['images' => implode('|', $rules)]);
    }

    /** @param array<string, string> $input
     *  @return array<string, mixed>
     */
    private function persistenceData(array $input, string $media = ''): array
    {
        $typeContent = $input['type'] === '2' ? $input['type_content'] : ($input['type'] === '1' ? $media : '');
        $data = ['comments' => $input['comments_enabled'] === '1' ? 0 : -1, 'type' => (int) $input['type'], 'type_content' => $typeContent];
        $headlines = [];
        $content = [];
        foreach (self::LOCALES as $locale) {
            $headlines[$locale] = $input['headline_' . $locale];
            $content[$locale] = $this->sanitizer->sanitize(
                $input['content_' . $locale],
            )->content;
        }
        $data['headline'] = JsonTranslations::encode($headlines);
        $data['content'] = JsonTranslations::encode($content);

        return $data;
    }

    /** @param array<string, mixed> $article
     *  @return array<string, string>
     */
    private function formData(array $article): array
    {
        $data = ['comments_enabled' => (int) $article['comments'] === -1 ? '0' : '1', 'type' => (string) $article['type'], 'type_content' => (string) ($article['type_content'] ?? '')];
        foreach (self::LOCALES as $locale) {
            $data['headline_' . $locale] = JsonTranslations::value((string) ($article['headline'] ?? ''), $locale);
            $data['content_' . $locale] = $this->sanitizer->sanitize(
                JsonTranslations::value((string) ($article['content'] ?? ''), $locale),
            )->content;
        }

        return $data;
    }

    /** @return array<string, string> */
    private function emptyArticle(): array
    {
        $article = ['comments_enabled' => '1', 'type' => '0', 'type_content' => ''];
        foreach (self::LOCALES as $locale) {
            $article['headline_' . $locale] = '';
            $article['content_' . $locale] = '';
        }

        return $article;
    }

    /** @param array<string, string> $article
     *  @param array<string, string> $errors
     */
    private function renderForm(array $article, string $action, string $heading, array $errors = [], ?int $id = null): string
    {
        $translations = [];
        foreach (self::LOCALES as $locale) {
            $translations[] = ['locale' => $locale, 'label' => $this->text('language.' . $locale), 'headline' => $article['headline_' . $locale], 'content' => $article['content_' . $locale]];
        }

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'admin_form.tpl', [
            'heading' => $heading,
            'action' => $action,
            'article' => $article,
            'images' => $id === null ? [] : $this->presentImages($article['type'] === '1' ? $article['type_content'] : ''),
            'hasImages' => $id !== null && $article['type'] === '1' && $this->imageNames($article) !== [],
            'translations' => $translations,
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'isEdit' => $id !== null,
            'deleteUrl' => $id === null ? '' : site_url('news/admin/' . $id . '/delete'),
            'indexUrl' => site_url('news/admin'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ],
            title: $heading,
            locale: $this->request->getLocale(),
            fusionEditor: true,
        );
    }

    /** @param array<string, string> $input */
    private function mediaForCreate(array $input): string
    {
        if ($input['type'] !== '1') {
            return '';
        }

        return json_encode(
            $this->images->storeUploads($this->request->getFileMultiple('images') ?? []),
            JSON_THROW_ON_ERROR,
        );
    }

    /** @param array<string, string> $input
     *  @param array<string, mixed> $existing
     *  @return array{0: string, 1: list<string>, 2: list<string>}
     */
    private function mediaForUpdate(array $input, array $existing): array
    {
        $old = $this->imageNames($existing);
        if ($input['type'] !== '1') {
            return ['', array_values(array_filter($old, $this->images->isPublishedName(...))), []];
        }

        $submitted = $this->request->getPost('retained_images');
        $selected = is_array($submitted) ? array_values(array_intersect($old, array_filter($submitted, 'is_string'))) : [];
        $published = [];
        $legacy = [];
        foreach ($selected as $name) {
            if ($this->images->isPublishedName($name)) {
                $published[] = $name;
            } else {
                $legacy[] = $name;
            }
        }
        $imported = $this->images->importLegacy($legacy);
        try {
            $uploaded = $this->images->storeUploads(
                $this->request->getFileMultiple('images') ?? [],
                false,
            );
        } catch (\RuntimeException $exception) {
            $this->images->deletePublished($imported);
            throw $exception;
        }
        $all = array_merge($published, $imported, $uploaded);
        if ($all === [] || count($all) > 4) {
            $this->images->deletePublished(array_merge($imported, $uploaded));
            throw new \RuntimeException($this->text('betweenOneAndFourImages'));
        }

        return [json_encode($all, JSON_THROW_ON_ERROR), array_values(array_filter(array_diff($old, $selected), $this->images->isPublishedName(...))), array_merge($imported, $uploaded)];
    }

    /** @param array<string, mixed> $article
     *  @return list<string>
     */
    private function imageNames(array $article): array
    {
        if ((int) ($article['type'] ?? 0) !== 1 || !is_string($article['type_content'] ?? null)) {
            return [];
        }
        try {
            $names = json_decode($article['type_content'], true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return is_array($names) ? array_values(array_filter($names, 'is_string')) : [];
    }

    /** @return list<array{name: string, url: string}> */
    private function presentImages(string $json): array
    {
        $names = $this->imageNames(['type' => 1, 'type_content' => $json]);

        return array_map(static fn (string $name): array => ['name' => $name, 'url' => site_url('uploads/news/' . rawurlencode($name))], $names);
    }

    /** @return list<string> */
    private function publishedNames(string $json): array
    {
        try {
            $names = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return is_array($names) ? array_values(array_filter($names, $this->images->isPublishedName(...))) : [];
    }

    private function text(string $key): string
    {
        return (string) lang('News.' . $key);
    }
}
