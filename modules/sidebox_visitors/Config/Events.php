<?php

namespace Modules\SideboxVisitors\Config;

use CodeIgniter\Events\Events as CodeIgniterEvents;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use FusionGen\Modules\Events\ModuleEventProvider;
use Throwable;

/** Registers presence tracking without a central module-specific service entry. */
final class Events implements ModuleEventProvider
{
    public function register(): void
    {
        CodeIgniterEvents::on('fusiongen.httpRequest', static function (RequestInterface $request): void {
            if (
                !$request instanceof IncomingRequest
                || strtolower($request->getMethod()) !== 'get'
                || $request->isAJAX()
                || !str_contains(strtolower($request->getHeaderLine('Accept')), 'text/html')
            ) {
                return;
            }

            try {
                module_service('sidebox_visitors', 'tracker')->touch();
            } catch (Throwable $exception) {
                log_message('warning', 'Visitor presence could not be updated: {message}', [
                    'message' => $exception->getMessage(),
                ]);
            }
        });
    }
}
