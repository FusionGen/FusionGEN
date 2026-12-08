<?php

declare(strict_types=1);

namespace Modules\Recruitafriend\Config;

use CodeIgniter\Events\Events as CodeIgniterEvents;
use FusionGen\Modules\Events\ModuleEventProvider;
use Modules\Register\Domain\AccountCreatedEvent;
use Throwable;

final class Events implements ModuleEventProvider
{
    public function register(): void
    {
        CodeIgniterEvents::on('fusiongen.account.created', static function (AccountCreatedEvent $event): void {
            if ($event->referrerId === null) {
                return;
            }

            try {
                module_service('recruitafriend', 'referrals')->record($event);
            } catch (Throwable $exception) {
                log_message('error', 'Referral recording failed for account {account}: {message}', [
                    'account' => $event->accountId,
                    'message' => $exception->getMessage(),
                ]);
            }
        });
    }
}
