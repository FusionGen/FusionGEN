<?php

declare(strict_types=1);

namespace Modules\News\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Site;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Security\CmsHtmlSanitizer;
use Modules\News\Domain\NewsArticle;
use Modules\News\Infrastructure\NewsArticleRepository;
use Psr\Log\LoggerInterface;

/** Delivers a locale-aware, cacheable RSS 2.0 feed for published news. */
final class NewsFeedController extends Controller
{
    private NewsArticleRepository $articles;
    private SmartyRenderer $renderer;
    private Site $site;
    private CmsHtmlSanitizer $sanitizer;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->articles = module_service('news', 'articles');
        $this->renderer = service('smartyRenderer');
        $this->site = config(Site::class);
        $this->sanitizer = service('cmsHtmlSanitizer');
    }

    public function index(): ResponseInterface
    {
        $configuration = $this->configuration();
        $locale = $this->locale();
        $articles = $this->articles->latest($locale, $configuration['limit'], 0);
        $feedUrl = site_url('news/rss');
        $lastModified = $this->lastModified($articles);
        $body = $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'rss.tpl',
            [
                'title' => $this->site->title . ' — ' . (string) lang('News.title'),
                'description' => $configuration['description'] !== ''
                    ? $configuration['description']
                    : sprintf((string) lang('News.feedDescription'), $this->site->title),
                'homeUrl' => site_url('/'),
                'feedUrl' => $feedUrl,
                'language' => $locale,
                'lastBuildDate' => gmdate(DATE_RSS, $lastModified),
                'articles' => array_map(
                    fn (NewsArticle $article): array => $this->present($article),
                    $articles,
                ),
            ],
        );
        $etag = '"' . hash('sha256', $locale . "\0" . $body) . '"';

        $response = $this->response
            ->setHeader('Cache-Control', 'public, max-age=' . $configuration['cacheSeconds'])
            ->setHeader('ETag', $etag)
            ->setHeader('Last-Modified', gmdate('D, d M Y H:i:s', $lastModified) . ' GMT')
            ->setHeader('Vary', 'Accept-Language, Cookie')
            ->setHeader('X-Content-Type-Options', 'nosniff');
        if ($this->notModified($etag, $lastModified)) {
            return $response->setStatusCode(304)->setBody('');
        }

        return $response
            ->setContentType('application/rss+xml', 'UTF-8')
            ->setBody($body);
    }

    /** @return array{headline: string, url: string, description: string, publishedAt: string, author: string} */
    private function present(NewsArticle $article): array
    {
        return [
            'headline' => $article->headline,
            'url' => site_url('news/' . $article->id),
            'description' => $this->sanitizer->sanitize($article->content)->content,
            'publishedAt' => gmdate(DATE_RSS, max(0, $article->publishedAt)),
            'author' => $article->author !== ''
                ? $article->author
                : (string) lang('News.system'),
        ];
    }

    /** @param list<NewsArticle> $articles */
    private function lastModified(array $articles): int
    {
        $published = array_map(
            static fn (NewsArticle $article): int => max(0, $article->publishedAt),
            $articles,
        );

        return $published === [] ? time() : max($published);
    }

    private function notModified(string $etag, int $lastModified): bool
    {
        $ifNoneMatch = trim($this->request->getHeaderLine('If-None-Match'));
        if ($ifNoneMatch !== '' && hash_equals($etag, $ifNoneMatch)) {
            return true;
        }

        $ifModifiedSince = strtotime($this->request->getHeaderLine('If-Modified-Since'));

        return is_int($ifModifiedSince) && $ifModifiedSince >= $lastModified;
    }

    private function locale(): string
    {
        $locale = strtolower($this->request->getLocale());

        return in_array($locale, ['en', 'fr', 'es', 'ro', 'de'], true)
            ? $locale
            : 'en';
    }

    /** @return array{limit: int, description: string, cacheSeconds: int} */
    private function configuration(): array
    {
        $configuration = require dirname(__DIR__)
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . 'News.php';
        $limit = is_array($configuration) ? ($configuration['rss_limit'] ?? null) : null;
        $description = is_array($configuration) ? ($configuration['rss_description'] ?? null) : null;
        $cacheSeconds = is_array($configuration) ? ($configuration['cache_seconds'] ?? null) : null;

        return [
            'limit' => is_int($limit) && $limit >= 1 && $limit <= 50 ? $limit : 20,
            'description' => is_string($description)
                ? mb_substr(trim($description), 0, 500)
                : '',
            'cacheSeconds' => is_int($cacheSeconds)
                ? max(0, min($cacheSeconds, 3_600))
                : 300,
        ];
    }
}
