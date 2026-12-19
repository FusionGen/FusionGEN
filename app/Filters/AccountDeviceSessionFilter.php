<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authentication\AccountDeviceSessionState;
use FusionGen\Audit\AccountActivityEvent;
use Throwable;

/** Enforces an explicit device-session revocation on the next request. */
final class AccountDeviceSessionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!$request instanceof IncomingRequest || !service('installationState')->isInstalled()) {
            return null;
        }

        $identity = service('identity');
        $principal = $identity->current();
        if ($principal === null) {
            return null;
        }

        $guard = service('accountSessionGuard');
        $state = service('accountDeviceSessions')->touch(
            $guard->realmId(),
            $principal->accountId,
            $guard->version($principal->accountId),
        );
        if ($state !== AccountDeviceSessionState::Revoked) {
            if ($state === AccountDeviceSessionState::Created) {
                service('accountActivityLogger')->record(
                    $principal->accountId,
                    AccountActivityEvent::DeviceSessionCreated,
                    $request->getIPAddress(),
                );
                if (!$identity->consumeNewLoginNotification()) {
                    return null;
                }
                try {
                    module_service('ucp', 'securityNotifications')->newDevice(
                        $principal,
                        $request->getIPAddress(),
                        $request->getHeaderLine('User-Agent'),
                    );
                } catch (Throwable $exception) {
                    log_message('warning', 'New-device notification could not be queued: {message}', [
                        'message' => $exception->getMessage(),
                    ]);
                }
            }

            return null;
        }

        service('identity')->signOut();

        return service('authenticationRequiredResponder')->respond($request);
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null,
    ) {
        return null;
    }
}
