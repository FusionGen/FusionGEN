<?php

$lang = [];

$lang['newDeviceSubject'] = 'Neue Anmeldung bei deinem Account';
$lang['newDeviceMessage'] = "Ein neues Gerät hat sich am %s UTC angemeldet.\n"
    . "IP-Adresse: %s\nGerät: %s\n\n"
    . 'Wenn du das nicht warst, ändere sofort dein Passwort und widerrufe die Sitzung.';
$lang['sessionRevokedSubject'] = 'Ein Gerät wurde abgemeldet';
$lang['sessionRevokedMessage'] = "Eine Gerätesitzung wurde am %s UTC widerrufen.\n"
    . "IP der Anfrage: %s\nGerät der Anfrage: %s\n\n"
    . 'Wenn du das nicht warst, sichere sofort deinen Account.';
$lang['otherSessionsRevokedSubject'] = 'Andere Geräte wurden abgemeldet';
$lang['otherSessionsRevokedMessage'] = "Alle anderen Gerätesitzungen wurden am %s UTC widerrufen.\n"
    . "IP der Anfrage: %s\nGerät der Anfrage: %s\n\n"
    . 'Wenn du das nicht warst, sichere sofort deinen Account.';
$lang['totpRecoveryCodeUsedSubject'] = 'Ein TOTP-Wiederherstellungscode wurde verwendet';
$lang['totpRecoveryCodeUsedMessage'] = "Ein TOTP-Wiederherstellungscode wurde am %s UTC zur Anmeldung verwendet.\n"
    . "IP-Adresse: %s\nGerät: %s\n\nDer Code wurde ungültig gemacht. "
    . 'Wenn du das nicht warst, ändere sofort dein Passwort und melde alle anderen Geräte ab.';
$lang['passwordChangedSubject'] = 'Dein Accountpasswort wurde geändert';
$lang['passwordChangedMessage'] = "Dein Accountpasswort wurde am %s UTC geändert.\n"
    . "IP-Adresse: %s\nGerät: %s\n\n"
    . 'Wenn du das nicht warst, starte die Passwort-Wiederherstellung und sichere sofort deinen Account.';
$lang['totpEnabledSubject'] = 'Zwei-Faktor-Authentifizierung wurde aktiviert';
$lang['totpEnabledMessage'] = "Die Zwei-Faktor-Authentifizierung wurde am %s UTC aktiviert.\n"
    . "IP-Adresse: %s\nGerät: %s\n\n"
    . 'Wenn du das nicht warst, sichere sofort deinen Account.';
$lang['totpDisabledSubject'] = 'Zwei-Faktor-Authentifizierung wurde deaktiviert';
$lang['totpDisabledMessage'] = "Die Zwei-Faktor-Authentifizierung wurde am %s UTC deaktiviert.\n"
    . "IP-Adresse: %s\nGerät: %s\n\n"
    . 'Wenn du das nicht warst, sichere sofort deinen Account.';
$lang['totpRecoveryCodesRegeneratedSubject'] = 'Neue TOTP-Wiederherstellungscodes wurden erzeugt';
$lang['totpRecoveryCodesRegeneratedMessage'] = "Neue TOTP-Wiederherstellungscodes wurden am %s UTC erzeugt.\n"
    . "IP-Adresse: %s\nGerät: %s\n\nAlle bisherigen Wiederherstellungscodes sind jetzt ungültig. "
    . 'Wenn du das nicht warst, sichere sofort deinen Account.';
$lang['adminPinCreatedSubject'] = 'Dein ACP-Sicherheitspasswort wurde erstellt';
$lang['adminPinCreatedMessage'] = "Dein ACP-Sicherheitspasswort wurde am %s UTC erstellt.\n"
    . "IP-Adresse: %s\nGerät: %s\n\n"
    . 'Wenn du das nicht warst, ändere sofort dein Accountpasswort und kontaktiere den Seitenbetreiber.';
$lang['adminPinChangedSubject'] = 'Dein ACP-Sicherheitspasswort wurde geändert';
$lang['adminPinChangedMessage'] = "Dein ACP-Sicherheitspasswort wurde am %s UTC geändert.\n"
    . "IP-Adresse: %s\nGerät: %s\n\n"
    . 'Wenn du das nicht warst, ändere sofort dein Accountpasswort und kontaktiere den Seitenbetreiber.';
$lang['adminPinResetSubject'] = 'Dein ACP-Sicherheitspasswort wurde zurückgesetzt';
$lang['adminPinResetMessage'] = "Dein ACP-Sicherheitspasswort wurde am %s UTC zurückgesetzt.\n"
    . "IP-Adresse: %s\nGerät: %s\n\n"
    . 'Wenn du das nicht warst, ändere sofort dein Accountpasswort und kontaktiere den Seitenbetreiber.';
$lang['adminPinResetByAdministratorSubject'] = 'Dein ACP-Sicherheitspasswort wurde administrativ zurückgesetzt';
$lang['adminPinResetByAdministratorMessage'] = 'Ein Administrator hat dein ACP-Sicherheitspasswort '
    . "am %s UTC zurückgesetzt.\n"
    . "IP der Anfrage: %s\nGerät des Administrators: %s\n\n"
    . "Vor dem nächsten ACP-Zugriff musst du ein neues ACP-Passwort erstellen. "
    . 'Wenn du das nicht erwartet hast, kontaktiere sofort den Seitenbetreiber.';
$lang['suspiciousPasswordAttemptsSubject'] = 'Verdächtige Passwortversuche wurden blockiert';
$lang['suspiciousPasswordAttemptsMessage'] = "Wiederholte falsche Passwortversuche wurden am %s UTC blockiert.\n"
    . "Quell-IP: %s\nGerät: %s\n\nEs fand keine erfolgreiche Anmeldung statt. "
    . 'Wenn du das nicht warst, prüfe die Sicherheit deines Accounts.';
$lang['suspiciousTotpAttemptsSubject'] = 'Verdächtige TOTP-Versuche wurden blockiert';
$lang['suspiciousTotpAttemptsMessage'] = "Wiederholte falsche TOTP-Versuche wurden am %s UTC blockiert.\n"
    . "Quell-IP: %s\nGerät: %s\n\nEs fand keine erfolgreiche Anmeldung statt. "
    . 'Wenn du das nicht warst, prüfe die Sicherheit deines Accounts.';
$lang['suspiciousAdminPinAttemptsSubject'] = 'Verdächtige ACP-Sicherheitsversuche wurden blockiert';
$lang['suspiciousAdminPinAttemptsMessage'] = "Wiederholte falsche ACP-Sicherheitsversuche wurden am %s UTC blockiert.\n"
    . "Quell-IP: %s\nGerät: %s\n\nDer ACP-Zugriff wurde nicht freigegeben. "
    . 'Wenn du das nicht warst, prüfe die Sicherheit deines Accounts.';
$lang['reviewSecurity'] = 'Accountsicherheit prüfen';
$lang['unknownDevice'] = 'Unbekanntes Gerät';

return $lang;
