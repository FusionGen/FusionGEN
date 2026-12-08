<?php

declare(strict_types=1);

namespace FusionGen\Security;

use CodeIgniter\Cache\CacheInterface;
use FusionGen\Rendering\SanitizedHtml;
use HTMLPurifier;
use HTMLPurifier_Config;
use Throwable;

/** Purifies operator-authored CMS HTML before controlled raw rendering. */
final class CmsHtmlSanitizer
{
    private const CACHE_VERSION = 'v4';

    private const CACHE_TTL = 604_800;

    private const ALLOWED_HTML = 'a[href|target|title],abbr[title],blockquote,br,code,'
        . 'div[class],em,h1[class],h2[class],h3[class],h4[class],h5[class],h6[class],hr,'
        . 'img[alt|class|decoding|height|loading|src|title|width],li[class],ol[class],p[class],pre[class],'
        . 'small[class],span[class],strong,table[class],tbody[class],td[class|colspan|rowspan],'
        . 'tfoot[class],th[class|colspan|rowspan|scope],thead[class],tr[class],u,ul[class]';

    private const ENCODED_ELEMENT_PATTERN = '~&lt;/?(?:a|abbr|blockquote|br|code|div|em|'
        . 'h[1-6]|hr|img|li|ol|p|pre|small|span|strong|table|tbody|td|tfoot|th|thead|'
        . 'tr|u|ul)(?:\s|/?&gt;)~i';

    private readonly ?HTMLPurifier $purifier;

    public function __construct(
        private readonly ?CacheInterface $cache = null,
        string $serializerPath = '',
    ) {
        $this->purifier = $this->createPurifier($serializerPath);
    }

    public function sanitize(string $html): SanitizedHtml
    {
        if ($html === '') {
            return new SanitizedHtml('');
        }
        $html = $this->decodeEncodedDocument($html);

        $purifierVersion = defined(HTMLPurifier::class . '::VERSION')
            ? HTMLPurifier::VERSION
            : 'unavailable';
        $cacheKey = 'cms_html_purifier_'
            . self::CACHE_VERSION
            . '_'
            . $purifierVersion
            . '_'
            . hash('sha256', $html);
        if ($this->cache !== null) {
            try {
                $cached = $this->cache->get($cacheKey);
                if (is_string($cached)) {
                    return new SanitizedHtml($cached);
                }
            } catch (Throwable) {
                // Purification remains available when the optional result cache fails.
            }
        }

        try {
            $content = $this->purifier instanceof HTMLPurifier
                ? $this->purifier->purify($html)
                : $this->escape($html);
        } catch (Throwable $exception) {
            log_message('critical', 'CMS HTML purification failed: {message}', [
                'message' => $exception->getMessage(),
            ]);
            $content = $this->escape($html);
        }
        $sanitized = new SanitizedHtml($content);

        if ($this->cache !== null) {
            try {
                $this->cache->save($cacheKey, $sanitized->content, self::CACHE_TTL);
            } catch (Throwable) {
                // Cache failures must not prevent safe output rendering.
            }
        }

        return $sanitized;
    }

    /**
     * Repairs documents escaped wholesale by the former fail-closed fallback.
     * Encoded fragments inside real markup, such as code examples, stay encoded.
     */
    private function decodeEncodedDocument(string $html): string
    {
        if (
            str_contains($html, '<')
            || preg_match(self::ENCODED_ELEMENT_PATTERN, $html) !== 1
        ) {
            return $html;
        }

        return html_entity_decode(
            $html,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8',
        );
    }

    private function createPurifier(string $serializerPath): ?HTMLPurifier
    {
        if (!class_exists(HTMLPurifier::class)) {
            log_message(
                'critical',
                'HTML Purifier is unavailable; CMS rich text will be escaped as plain text.',
            );

            return null;
        }

        $configuration = HTMLPurifier_Config::createDefault();
        $configuration->set('Core.Encoding', 'UTF-8');
        $configuration->set('Core.RemoveInvalidImg', true);
        $configuration->set('Core.RemoveProcessingInstructions', true);
        $configuration->set('HTML.DefinitionID', 'FusionGEN.RichText');
        $configuration->set('HTML.DefinitionRev', 2);
        $configuration->set('HTML.Allowed', self::ALLOWED_HTML);
        $configuration->set('HTML.Nofollow', true);
        $configuration->set('HTML.TargetNoopener', true);
        $configuration->set('HTML.TargetNoreferrer', true);
        $configuration->set('Attr.AllowedFrameTargets', ['_blank']);
        $configuration->set('URI.AllowedSchemes', [
            'http' => true,
            'https' => true,
            'mailto' => true,
        ]);
        $configuration->set('URI.DisableExternalResources', false);

        if ($this->prepareSerializerPath($serializerPath)) {
            $configuration->set('Cache.SerializerPath', $serializerPath);
            $configuration->set('Cache.SerializerPermissions', 0750);
        } else {
            $configuration->set('Cache.DefinitionImpl', null);
        }

        $definition = $configuration->maybeGetRawHTMLDefinition();
        if ($definition !== null) {
            $definition->addAttribute('img', 'loading', 'Enum#lazy,eager');
            $definition->addAttribute('img', 'decoding', 'Enum#async,sync,auto');
        }

        return new HTMLPurifier($configuration);
    }

    private function prepareSerializerPath(string $path): bool
    {
        if ($path === '') {
            return false;
        }
        if (!is_dir($path) && !@mkdir($path, 0750, true) && !is_dir($path)) {
            log_message('warning', 'HTML Purifier cache directory could not be created.');

            return false;
        }
        if (!is_writable($path)) {
            log_message('warning', 'HTML Purifier cache directory is not writable.');

            return false;
        }

        return true;
    }

    private function escape(string $html): string
    {
        return htmlspecialchars(
            $html,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8',
        );
    }
}
