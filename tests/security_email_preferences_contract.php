<?php

declare(strict_types=1);

use Modules\Ucp\Infrastructure\SecurityEmailPreferences;
use Modules\Ucp\Infrastructure\SecurityNotificationEvent as Event;
use Modules\Ucp\Infrastructure\UcpConfiguration;

$module = __DIR__ . '/../modules/ucp';
require_once $module . '/Infrastructure/SecurityNotificationEvent.php';
require_once $module . '/Infrastructure/UcpConfiguration.php';
require_once $module . '/Infrastructure/SecurityEmailPreferences.php';

$settings = require $module . '/Config/Settings.php';
$settings['security_email_notifications'] = true;
$defaults = require $module . '/Config/SecurityEmails.php';
$fields = require $module . '/Config/Configuration.php';
$events = Event::cases();
$config = new UcpConfiguration($settings + ['security_emails' => $defaults]);
$off = new UcpConfiguration(['security_email_notifications' => false] + $settings);
$submitted = [];
foreach ($events as $event) {
    $key = 'security_email_' . $event->value;
    if (($defaults[$key] ?? null) !== true || $fields[$key]['file'] !== 'Config/SecurityEmails.php'
        || $fields[$key]['label'] !== 'SecurityNotification.' . $event->subjectKey()
        || !$config->allowsSecurityEmail($event) || $off->allowsSecurityEmail($event)) {
        throw new RuntimeException("Invalid control for $key");
    }
    $submitted[$event->value] = '1';
}

$first = $events[0];
$second = $events[1];
$partial = new UcpConfiguration($settings + ['security_emails' => ['security_email_' . $first->value => false]]);
if ($partial->allowsSecurityEmail($first) || !$partial->allowsSecurityEmail($second)) {
    throw new RuntimeException('An operator switch must affect only its event.');
}
$submitted[$first->value] = '0';
$disabled = SecurityEmailPreferences::selection($events, $submitted, []);
if ($disabled !== [$first->value]) {
    throw new RuntimeException('Single opt-out failed.');
}
$visible = array_slice($events, 1);
unset($submitted[$first->value]);
$submitted[$second->value] = '0';
$disabled = SecurityEmailPreferences::selection($visible, $submitted, $disabled);
if ($disabled !== [$first->value, $second->value]
    || SecurityEmailPreferences::selection($events, array_fill_keys(array_column($events, 'value'), '1'), $disabled) !== []) {
    throw new RuntimeException('Lost a hidden opt-out or failed to opt back in.');
}
foreach ([[], $submitted + [$first->value => '1'], ['extra' => '0'] + $submitted, [$second->value => ['1']] + $submitted] as $invalid) {
    try {
        SecurityEmailPreferences::selection($visible, $invalid, []);
        throw new RuntimeException('Accepted invalid or stale input.');
    } catch (InvalidArgumentException) {
    }
}

echo "Security email preferences contract passed.\n";
