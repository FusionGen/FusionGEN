<?php

$lang = [];
$lang['title'] = 'Spenden';
$lang['intro'] = 'Unterstütze den Server und erhalte Spendenpunkte.';
$lang['points'] = 'Spendenpunkte';
$lang['pay'] = 'Mit {0} bezahlen';
$lang['noMethods'] = 'Derzeit ist keine Zahlungsmethode verfügbar.';
$lang['success'] = 'Danke für deine Unterstützung. Deine Spendenpunkte wurden gutgeschrieben.';
$lang['pending'] = 'Deine Zahlung wird geprüft. Spendenpunkte werden erst gutgeschrieben, '
    . 'nachdem der Anbieter die Zahlung bestätigt hat.';
$lang['cancelled'] = 'Die Zahlung wurde abgebrochen. Es wurden keine Punkte gutgeschrieben.';
$lang['error'] = 'Die Zahlung konnte nicht abgeschlossen werden. Eine unbestätigte Zahlung wird nicht automatisch gutgeschrieben.';
$lang['processing'] = '{0} wird geöffnet …';
$lang['checkoutFailed'] = 'Der Checkout konnte nicht gestartet werden. Versuche es später erneut.';
$lang['rateLimited'] = 'Du hast zu viele Zahlungen gestartet. Warte bitte einen Moment.';
$lang['invalidPackage'] = 'Das ausgewählte Spendenpaket ist ungültig.';
$lang['authenticationRequired'] = 'Melde dich an, bevor du spendest.';
$lang['checkoutDescription'] = '{0} Spendenpunkte kaufen';
$lang['adminTitle'] = 'Spendentransaktionen';
$lang['transactionsTitle'] = 'Transaktionen';
$lang['packagesTitle'] = 'Spendenpakete';
$lang['search'] = 'Suchen';
$lang['searchPlaceholder'] = 'Account-ID, E-Mail, Bestellung, Transaktion oder Referenz';
$lang['date'] = 'Datum';
$lang['account'] = 'Account';
$lang['gateway'] = 'Gateway';
$lang['amount'] = 'Betrag';
$lang['price'] = 'Preis';
$lang['orderId'] = 'Bestell-ID';
$lang['transactionId'] = 'Transaktions-ID';
$lang['payerEmail'] = 'E-Mail des Zahlers';
$lang['statusLabel'] = 'Status';
$lang['actions'] = 'Aktionen';
$lang['completeManually'] = 'Manuell abschließen';
$lang['confirmManualCompletion'] = 'Ich bestätige diese ungeprüfte Gutschrift';
$lang['noTransactions'] = 'Es wurden keine Spendentransaktionen gefunden.';
$lang['noPackages'] = 'Es wurden keine Spendenpakete gefunden.';
$lang['previous'] = 'Zurück';
$lang['next'] = 'Weiter';
$lang['addPackage'] = 'Paket hinzufügen';
$lang['editPackage'] = 'Paket bearbeiten';
$lang['backToPackages'] = 'Zurück zu den Paketen';
$lang['save'] = 'Speichern';
$lang['delete'] = 'Löschen';
$lang['confirmDeletePackage'] = 'Löschen bestätigen';
$lang['invalidSearch'] = 'Die Spendensuche ist ungültig.';
$lang['packageCreated'] = 'Das Spendenpaket wurde erstellt.';
$lang['packageUpdated'] = 'Das Spendenpaket wurde aktualisiert.';
$lang['packageDeleted'] = 'Das Spendenpaket wurde gelöscht.';
$lang['packageNotFound'] = 'Das Spendenpaket ist nicht vorhanden.';
$lang['invalidDeletion'] = 'Die Anfrage zum Löschen des Pakets ist ungültig.';
$lang['invalidManualCompletion'] = 'Die Anfrage zum manuellen Abschluss ist ungültig.';
$lang['manualCompletionFailed'] = 'Die Spende konnte nicht manuell abgeschlossen werden.';
$lang['transactionNotFound'] = 'Die Spendentransaktion ist nicht vorhanden.';
$lang['transactionCompleted'] = 'Die Spende wurde abgeschlossen und die Punkte wurden gutgeschrieben.';
$lang['status'] = [
    'pending' => 'Ausstehend',
    'confirmed' => 'Bestätigt',
    'cancelled' => 'Abgebrochen',
    'failed' => 'Fehlgeschlagen',
];
$lang['adminSection'] = 'Spenden';
$lang['adminTransactions'] = 'Spendentransaktionen';
$lang['adminPackages'] = 'Spendenpakete';
$lang['configDefaultGateway'] = 'Standard-Zahlungsgateway';
$lang['configDefaultGatewayHelp'] = 'Aktivierte Donate-Gateway-Module erscheinen hier automatisch.';
$lang['configAdminPageSize'] = 'Transaktionen pro Adminseite';
$lang['configPayPalEnabled'] = 'PayPal aktivieren';
$lang['configPayPalMode'] = 'PayPal-Modus';
$lang['configPayPalModeHelp'] = 'Sandbox verwendet Testzahlungen; der Live-Modus verarbeitet echte Zahlungen.';
$lang['configPayPalModeSandbox'] = 'Sandbox (Test)';
$lang['configPayPalModeLive'] = 'Live';
$lang['configCurrency'] = 'PayPal-Währung';
$lang['configCurrencySign'] = 'Währungssymbol';

$lang['manifestName'] = 'Spenden';

$lang['manifestDescription'] = 'Natives FusionGEN-Modul für Spenden.';

$lang['permissionView'] = 'Erlaubt „Anzeigen“ in Spenden.';

$lang['permissionViewAdmin'] = 'Erlaubt „Anzeigen Administration“ in Spenden.';

$lang['permissionManagePackages'] = 'Erlaubt „Verwalten Pakete“ in Spenden.';

$lang['permissionCompleteManually'] = 'Erlaubt „Abschließen manuell“ in Spenden.';

return $lang;
