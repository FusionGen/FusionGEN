<?php

declare(strict_types=1);

namespace Modules\Register\Services;

use CodeIgniter\Events\Events;
use Modules\Register\Domain\AccountCreatedEvent;
use Modules\Register\Domain\RegistrationPageOpenedEvent;
use Throwable;

/** Dispatches bounded registration lifecycle events without breaking registration. */
final class RegistrationEventDispatcher
{
    public function pageOpened(RegistrationPageOpenedEvent $event): void
    {
        $this->dispatch('fusiongen.registration.pageOpened', $event);
    }

    public function accountCreated(AccountCreatedEvent $event): void
    {
        $this->dispatch('fusiongen.account.created', $event);
    }

    private function dispatch(string $name, object $event): void
    {
        try {
            Events::trigger($name, $event);
        } catch (Throwable $exception) {
            log_message(
                'warning',
                'Registration event {event} failed: {message}',
                [
                    'event' => $name,
                    'message' => $exception->getMessage(),
                ],
            );
        }
    }
}
