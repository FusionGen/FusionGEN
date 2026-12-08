<?php

namespace Modules\News\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Security\CmsHtmlSanitizer;
use FusionGen\Themes\ThemePageRenderer;
use Modules\News\Domain\NewsArticle;
use Modules\News\Infrastructure\NewsArticleRepository;
use Modules\News\Infrastructure\NewsImageStorage;
use Modules\News\Infrastructure\NewsVideoUrl;
use Psr\Log\LoggerInterface;

/** Public native news listing and article delivery. */
final class NewsController extends Controller
{
    private NewsArticleRepository $articles;
    private SmartyRenderer $renderer;
    private ThemePageRenderer $theme;
    private CmsHtmlSanitizer $html;
    private NewsImageStorage $images;
    private NewsVideoUrl $videos;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->articles = module_service('news', 'articles');
        $this->renderer = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
        $this->html = service('cmsHtmlSanitizer');
        $this->images = new NewsImageStorage(
            ROOTPATH . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news',
            ROOTPATH . 'uploads' . DIRECTORY_SEPARATOR . 'news',
        );
        $this->videos = new NewsVideoUrl();
    }

    public function index(): ResponseInterface|string
    {
        $input = ['page' => (string) ($this->request->getGet('page') ?: '1')];
        if (!$this->validateData($input, [
            'page' => 'required|is_natural_no_zero|max_length[8]',
        ])) {
            throw PageNotFoundException::forPageNotFound();
        }

        [$perPage, $excerptCharacters] = $this->configuration();
        $total = $this->articles->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min((int) $input['page'], $lastPage);
        $articles = array_map(
            fn (NewsArticle $article): array => $this->presentArticle(
                $article,
                false,
                $excerptCharacters,
            ),
            $this->articles->latest(
                $this->request->getLocale(),
                $perPage,
                ($page - 1) * $perPage,
            ),
        );

        $content = $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'index.tpl',
            [
                'articles' => $articles,
                'hasArticles' => $articles !== [],
                'pagination' => $this->pagination($page, $lastPage),
                'hasPagination' => $lastPage > 1,
                'previousUrl' => $page > 1 ? $this->pageUrl($page - 1) : '',
                'nextUrl' => $page < $lastPage ? $this->pageUrl($page + 1) : '',
                'text' => $this->text(),
            ],
        );

        return $this->theme->render(
            $content,
            (string) lang('News.title'),
            $this->request->getLocale(),
            alternateLinks: $this->alternateLinks(),
        );
    }

    public function show(int $id): string
    {
        $article = $this->articles->find($id, $this->request->getLocale());
        if ($article === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $content = $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'show.tpl',
            [
                'article' => $this->presentArticle($article, true, 0),
                'indexUrl' => site_url('news'),
                'commentsUrl' => site_url('news/comments/get/' . $article->id),
                'text' => $this->text(),
            ],
        );

        return $this->theme->render(
            $content,
            $article->headline,
            $this->request->getLocale(),
            scripts: 'js/news.js',
            alternateLinks: $this->alternateLinks(),
        );
    }

    /** @return array<string, mixed> */
    private function presentArticle(
        NewsArticle $article,
        bool $full,
        int $excerptCharacters,
    ): array {
        $author = $article->author !== ''
            ? $article->author
            : (string) lang('News.system');
        $content = $full
            ? $this->html->sanitize($article->content)
            : $this->excerpt($article->content, $excerptCharacters);
        $images = $this->imageUrls($article);
        $videoUrl = $article->type === 2
            ? ($this->videos->embed($article->typeContent) ?? '')
            : '';

        return [
            'id' => $article->id,
            'author' => $author,
            'authorUrl' => $article->authorId > 0
                ? site_url('profile/' . $article->authorId)
                : '',
            'commentCount' => $article->commentCount,
            'commentsLabel' => (string) lang('News.commentsWithCount', [$article->commentCount]),
            'commentsEnabled' => $article->commentCount !== -1,
            'publishedAt' => gmdate('Y-m-d H:i', $article->publishedAt),
            'publishedAtIso' => gmdate('c', $article->publishedAt),
            'headline' => $article->headline,
            'content' => $content,
            'fullContent' => $full,
            'images' => $images,
            'hasImages' => $images !== [],
            'videoUrl' => $videoUrl,
            'hasVideo' => $videoUrl !== '',
            'url' => site_url('news/' . $article->id),
        ];
    }

    /** @return array{0: int, 1: int} */
    private function configuration(): array
    {
        $configuration = require dirname(__DIR__)
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . 'News.php';
        $perPage = is_array($configuration) ? ($configuration['articles_per_page'] ?? null) : null;
        $excerpt = is_array($configuration) ? ($configuration['excerpt_characters'] ?? null) : null;

        return [
            is_int($perPage) && $perPage >= 1 && $perPage <= 50 ? $perPage : 5,
            is_int($excerpt) && $excerpt >= 100 && $excerpt <= 5000 ? $excerpt : 650,
        ];
    }

    /** @return list<array{page: int, url: string, current: bool}> */
    private function pagination(int $page, int $lastPage): array
    {
        $start = max(1, $page - 2);
        $end = min($lastPage, $page + 2);
        if ($end - $start < 4) {
            $start = max(1, $end - 4);
            $end = min($lastPage, $start + 4);
        }

        $links = [];
        for ($number = $start; $number <= $end; $number++) {
            $links[] = [
                'page' => $number,
                'url' => $this->pageUrl($number),
                'current' => $number === $page,
            ];
        }

        return $links;
    }

    private function pageUrl(int $page): string
    {
        return $page <= 1 ? site_url('news') : site_url('news') . '?page=' . $page;
    }

    /** @return list<string> */
    private function imageUrls(NewsArticle $article): array
    {
        if ($article->type !== 1 || $article->typeContent === '') {
            return [];
        }
        try {
            $names = json_decode($article->typeContent, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }
        if (!is_array($names)) {
            return [];
        }

        $urls = [];
        foreach (array_slice($names, 0, 4) as $name) {
            if (is_string($name) && $this->images->isPublishedName($name)) {
                $urls[] = site_url('uploads/news/' . rawurlencode($name));
            }
        }

        return $urls;
    }

    private function excerpt(string $html, int $characters): string
    {
        $plain = strip_tags(html_entity_decode(
            $html,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8',
        ));
        $plain = trim(preg_replace('/\s+/u', ' ', $plain) ?? '');

        return mb_strlen($plain) > $characters
            ? rtrim(mb_substr($plain, 0, $characters)) . '…'
            : $plain;
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = ['postedBy', 'on', 'viewProfile', 'previous', 'next'];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang('News.' . $key),
                $keys,
            ),
        );
    }

    /** @return list<array{type: string, title: string, href: string}> */
    private function alternateLinks(): array
    {
        return [[
            'type' => 'application/rss+xml',
            'title' => $this->siteTitle() . ' — ' . (string) lang('News.title'),
            'href' => site_url('news/rss'),
        ]];
    }

    private function siteTitle(): string
    {
        $site = config(\Config\Site::class);

        return $site instanceof \Config\Site ? $site->title : 'FusionGEN';
    }
}
