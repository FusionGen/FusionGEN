<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use FusionGen\Updates\GitHubReleaseChecker;
use Throwable;

/** Runs a due update check only after a visitor response has been detached. */
final class AutomaticUpdateCheckScheduler
{
    private bool $scheduled = false;

    public function __construct(
        private readonly GitHubReleaseChecker $checker,
        private readonly bool $enabled,
    ) {
    }

    public function schedule(): bool
    {
        if (
            $this->scheduled
            || !$this->enabled
            || !$this->canDetachResponse()
            || !$this->checker->isDue()
        ) {
            return false;
        }

        $this->scheduled = true;
        register_shutdown_function(function (): void {
            $this->runAfterResponse();
        });

        return true;
    }

    private function runAfterResponse(): void
    {
        try {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            if (!$this->detachResponse()) {
                return;
            }
            ignore_user_abort(true);
            $this->checker->check();
        } catch (Throwable $exception) {
            log_message('warning', 'Automatic FusionGEN update check failed: {type}', [
                'type' => $exception::class,
            ]);
        }
    }

    private function canDetachResponse(): bool
    {
        return function_exists('fastcgi_finish_request')
            || function_exists('litespeed_finish_request');
    }

    private function detachResponse(): bool
    {
        if (function_exists('fastcgi_finish_request')) {
            return fastcgi_finish_request();
        }
        if (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();

            return true;
        }

        return false;
    }
}
