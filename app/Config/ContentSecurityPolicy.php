<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Stores the default settings for the ContentSecurityPolicy, if you
 * choose to use it. The values here will be read in and set as defaults
 * for the site. If needed, they can be overridden on a page-by-page basis.
 *
 * Suggested reference for explanations:
 *
 * @see https://www.html5rocks.com/en/tutorials/security/content-security-policy/
 */
class ContentSecurityPolicy extends BaseConfig
{
    public function __construct()
    {
        parent::__construct();

        $site = config(Site::class);
        $scripts = ['self'];
        $frames = [
            'https://www.youtube-nocookie.com',
            'https://player.vimeo.com',
        ];
        $connections = ['self'];
        // The bundled themes use small SVG data URLs for controls.
        $images = ['self', 'data:', 'https://icons.wowdb.com'];
        $styles = ['self'];
        $fonts = ['self'];

        if ($site->cdnEnabled && $site->cdnUrl !== '') {
            $cdnOrigin = $this->origin($site->cdnUrl);
            if ($cdnOrigin !== null) {
                $scripts[] = $cdnOrigin;
                $styles[] = $cdnOrigin;
                $fonts[] = $cdnOrigin;
                $images[] = $cdnOrigin;
            }
        }

        if (str_starts_with($site->activeCaptchaProvider(), 'recaptcha_')) {
            $scripts[] = 'https://www.google.com';
            $scripts[] = 'https://www.gstatic.com';
            $frames[] = 'https://www.google.com';
            $frames[] = 'https://recaptcha.google.com';
            $connections[] = 'https://www.google.com';
        } elseif ($site->activeCaptchaProvider() === 'turnstile') {
            $scripts[] = 'https://challenges.cloudflare.com';
            $frames[] = 'https://challenges.cloudflare.com';
            $connections[] = 'https://challenges.cloudflare.com';
        }

        if ($site->analytics !== '') {
            $scripts[] = 'https://www.googletagmanager.com';
            $connections[] = 'https://www.google-analytics.com';
            $connections[] = 'https://region1.google-analytics.com';
            $images[] = 'https://www.google-analytics.com';
        }

        $this->scriptSrc = array_values(array_unique($scripts));
        $this->scriptSrcElem = $this->scriptSrc;
        $this->frameSrc = array_values(array_unique($frames));
        $this->connectSrc = array_values(array_unique($connections));
        $this->imageSrc = array_values(array_unique($images));
        $this->styleSrc = array_values(array_unique($styles));
        $this->styleSrcElem = $this->styleSrc;
        $this->fontSrc = array_values(array_unique($fonts));
        $this->workerSrc = ['self'];
        $this->defaultSrc = ['self'];
        $this->baseURI = ['self'];
        $this->formAction = ['self'];
        $this->frameAncestors = ['self'];
        $this->mediaSrc = ['self'];
        $this->manifestSrc = ['self'];
        $this->objectSrc = 'none';
        $this->scriptSrcAttr = 'none';
        // Bootstrap and Popper position elements through style attributes.
        // Keeping this separate does not permit inline JavaScript.
        $this->styleSrcAttr = 'unsafe-inline';
    }

    private function origin(string $url): ?string
    {
        $parts = parse_url($url);
        if (
            !is_array($parts)
            || ($parts['scheme'] ?? null) !== 'https'
            || !is_string($parts['host'] ?? null)
            || $parts['host'] === ''
        ) {
            return null;
        }

        return 'https://' . strtolower($parts['host']);
    }

    // -------------------------------------------------------------------------
    // Broadbrush CSP management
    // -------------------------------------------------------------------------

    /**
     * Default CSP report context
     */
    public bool $reportOnly = false;

    /**
     * Specifies a URL where a browser will send reports
     * when a content security policy is violated.
     */
    public ?string $reportURI = null;

    /**
     * Specifies a reporting endpoint to which violation reports ought to be sent.
     */
    public ?string $reportTo = null;

    /**
     * Instructs user agents to rewrite URL schemes, changing
     * HTTP to HTTPS. This directive is for websites with
     * large numbers of old URLs that need to be rewritten.
     */
    public bool $upgradeInsecureRequests = ENVIRONMENT === 'production';

    // -------------------------------------------------------------------------
    // CSP DIRECTIVES SETTINGS
    // NOTE: once you set a policy to 'none', it cannot be further restricted
    // -------------------------------------------------------------------------

    /**
     * Will default to `'self'` if not overridden
     *
     * @var list<string>|string|null
     */
    public $defaultSrc;

    /**
     * Lists allowed scripts' URLs.
     *
     * @var list<string>|string
     */
    public $scriptSrc = 'self';

    /**
     * Specifies valid sources for JavaScript <script> elements.
     *
     * @var list<string>|string
     */
    public array|string $scriptSrcElem = 'self';

    /**
     * Specifies valid sources for JavaScript inline event
     * handlers and JavaScript URLs.
     *
     * @var list<string>|string
     */
    public array|string $scriptSrcAttr = 'self';

    /**
     * Lists allowed stylesheets' URLs.
     *
     * @var list<string>|string
     */
    public $styleSrc = 'self';

    /**
     * Specifies valid sources for stylesheets <link> elements.
     *
     * @var list<string>|string
     */
    public array|string $styleSrcElem = 'self';

    /**
     * Specifies valid sources for stylesheets inline
     * style attributes and `<style>` elements.
     *
     * @var list<string>|string
     */
    public array|string $styleSrcAttr = 'self';

    /**
     * Defines the origins from which images can be loaded.
     *
     * @var list<string>|string
     */
    public $imageSrc = 'self';

    /**
     * Restricts the URLs that can appear in a page's `<base>` element.
     *
     * Will default to self if not overridden
     *
     * @var list<string>|string|null
     */
    public $baseURI;

    /**
     * Lists the URLs for workers and embedded frame contents
     *
     * @var list<string>|string
     */
    public $childSrc = 'self';

    /**
     * Limits the origins that you can connect to (via XHR,
     * WebSockets, and EventSource).
     *
     * @var list<string>|string
     */
    public $connectSrc = 'self';

    /**
     * Specifies the origins that can serve web fonts.
     *
     * @var list<string>|string
     */
    public $fontSrc;

    /**
     * Lists valid endpoints for submission from `<form>` tags.
     *
     * @var list<string>|string
     */
    public $formAction = 'self';

    /**
     * Specifies the sources that can embed the current page.
     * This directive applies to `<frame>`, `<iframe>`, `<embed>`,
     * and `<applet>` tags. This directive can't be used in
     * `<meta>` tags and applies only to non-HTML resources.
     *
     * @var list<string>|string|null
     */
    public $frameAncestors;

    /**
     * The frame-src directive restricts the URLs which may
     * be loaded into nested browsing contexts.
     *
     * @var list<string>|string|null
     */
    public $frameSrc;

    /**
     * Restricts the origins allowed to deliver video and audio.
     *
     * @var list<string>|string|null
     */
    public $mediaSrc;

    /**
     * Allows control over Flash and other plugins.
     *
     * @var list<string>|string
     */
    public $objectSrc = 'self';

    /**
     * @var list<string>|string|null
     */
    public $manifestSrc;

    /**
     * @var list<string>|string
     */
    public array|string $workerSrc = [];

    /**
     * Limits the kinds of plugins a page may invoke.
     *
     * @var list<string>|string|null
     */
    public $pluginTypes;

    /**
     * List of actions allowed.
     *
     * @var list<string>|string|null
     */
    public $sandbox;

    /**
     * Nonce placeholder for style tags.
     */
    public string $styleNonceTag = '{csp-style-nonce}';

    /**
     * Nonce placeholder for script tags.
     */
    public string $scriptNonceTag = '{csp-script-nonce}';

    /**
     * Replace nonce tag automatically?
     */
    public bool $autoNonce = true;
}
