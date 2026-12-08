<?php

namespace FusionGen\Rendering;

use FusionGen\Themes\ThemePageRenderer;
use InvalidArgumentException;

/** Renders public HTTP errors through the active Smarty theme. */
final class ErrorPageRenderer
{
    public function __construct(
        private readonly SmartyRenderer $smarty,
        private readonly ThemePageRenderer $theme,
    ) {
    }

    public function render(
        int $statusCode,
        string $title,
        string $headline,
        string $message,
        string $actionUrl,
        string $actionLabel,
        string $locale,
    ): string {
        if ($statusCode < 400 || $statusCode > 599) {
            throw new InvalidArgumentException('The HTTP error status is invalid.');
        }

        $content = $this->smarty->render(
            APPPATH . 'Views',
            'errors/message.tpl',
            [
                'statusCode' => $statusCode,
                'headline' => $headline,
                'message' => $message,
                'actionUrl' => $actionUrl,
                'actionLabel' => $actionLabel,
            ],
        );

        return $this->theme->render($content, $title, $locale);
    }
}
