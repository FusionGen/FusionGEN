<?php

namespace FusionGen\Email;

use FusionGen\Rendering\SmartyRenderer;
use RuntimeException;

/** Renders an allowlisted email Smarty template with automatically escaped data. */
final class EmailTemplateRenderer
{
    public function __construct(
        private readonly SmartyRenderer $renderer,
        private readonly string $templateDirectory,
    ) {
    }

    public function render(string $template, EmailMessage $message, string $serverName): string
    {
        if (!preg_match('/^[a-z][a-z0-9_-]*\.tpl$/', $template)) {
            throw new RuntimeException('Email template is invalid.');
        }

        return $this->renderer->render($this->templateDirectory, $template, [
            'username' => $message->username,
            'subject' => $message->subject,
            'message' => $message->message,
            'serverName' => $serverName,
            'hasAction' => $message->actionUrl !== null,
            'actionUrl' => $message->actionUrl ?? '',
            'actionLabel' => $message->actionLabel,
            'locale' => $message->locale,
        ]);
    }
}
