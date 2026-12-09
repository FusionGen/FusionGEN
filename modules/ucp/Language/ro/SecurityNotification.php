<?php

$lang = [];

$lang['newDeviceSubject'] = 'Autentificare nouă în contul tău';
$lang['newDeviceMessage'] = "Un dispozitiv nou s-a autentificat la %s UTC.\n"
    . "Adresă IP: %s\nDispozitiv: %s\n\n"
    . 'Dacă nu ai fost tu, schimbă parola și revocă imediat sesiunea.';
$lang['sessionRevokedSubject'] = 'Un dispozitiv a fost deconectat';
$lang['sessionRevokedMessage'] = "O sesiune a fost revocată la %s UTC.\n"
    . "IP solicitare: %s\nDispozitiv solicitare: %s\n\n"
    . 'Dacă nu ai fost tu, securizează imediat contul.';
$lang['otherSessionsRevokedSubject'] = 'Celelalte dispozitive au fost deconectate';
$lang['otherSessionsRevokedMessage'] = "Toate celelalte sesiuni au fost revocate la %s UTC.\n"
    . "IP solicitare: %s\nDispozitiv solicitare: %s\n\n"
    . 'Dacă nu ai fost tu, securizează imediat contul.';
$lang['totpRecoveryCodeUsedSubject'] = 'A fost utilizat un cod de recuperare TOTP';
$lang['totpRecoveryCodeUsedMessage'] = "Un cod de recuperare TOTP a fost utilizat pentru autentificare la %s UTC.\n"
    . "Adresă IP: %s\nDispozitiv: %s\n\nCodul a fost invalidat. "
    . 'Dacă nu ai fost tu, schimbă parola și revocă imediat toate celelalte sesiuni.';
$lang['passwordChangedSubject'] = 'Parola contului tău a fost schimbată';
$lang['passwordChangedMessage'] = "Parola contului tău a fost schimbată la %s UTC.\n"
    . "Adresă IP: %s\nDispozitiv: %s\n\n"
    . 'Dacă nu ai fost tu, pornește recuperarea parolei și securizează imediat contul.';
$lang['totpEnabledSubject'] = 'Autentificarea cu doi factori a fost activată';
$lang['totpEnabledMessage'] = "Autentificarea cu doi factori a fost activată la %s UTC.\n"
    . "Adresă IP: %s\nDispozitiv: %s\n\n"
    . 'Dacă nu ai fost tu, securizează imediat contul.';
$lang['totpDisabledSubject'] = 'Autentificarea cu doi factori a fost dezactivată';
$lang['totpDisabledMessage'] = "Autentificarea cu doi factori a fost dezactivată la %s UTC.\n"
    . "Adresă IP: %s\nDispozitiv: %s\n\n"
    . 'Dacă nu ai fost tu, securizează imediat contul.';
$lang['totpRecoveryCodesRegeneratedSubject'] = 'Au fost generate coduri noi de recuperare TOTP';
$lang['totpRecoveryCodesRegeneratedMessage'] = "Un set nou de coduri de recuperare TOTP a fost generat la %s UTC.\n"
    . "Adresă IP: %s\nDispozitiv: %s\n\nToate codurile anterioare sunt acum nevalide. "
    . 'Dacă nu ai fost tu, securizează imediat contul.';
$lang['adminPinCreatedSubject'] = 'Parola ta de securitate ACP a fost creată';
$lang['adminPinCreatedMessage'] = "Parola ta de securitate ACP a fost creată la %s UTC.\n"
    . "Adresă IP: %s\nDispozitiv: %s\n\n"
    . 'Dacă nu ai fost tu, schimbă parola contului și contactează imediat proprietarul site-ului.';
$lang['adminPinChangedSubject'] = 'Parola ta de securitate ACP a fost schimbată';
$lang['adminPinChangedMessage'] = "Parola ta de securitate ACP a fost schimbată la %s UTC.\n"
    . "Adresă IP: %s\nDispozitiv: %s\n\n"
    . 'Dacă nu ai fost tu, schimbă parola contului și contactează imediat proprietarul site-ului.';
$lang['adminPinResetSubject'] = 'Parola ta de securitate ACP a fost resetată';
$lang['adminPinResetMessage'] = "Parola ta de securitate ACP a fost resetată la %s UTC.\n"
    . "Adresă IP: %s\nDispozitiv: %s\n\n"
    . 'Dacă nu ai fost tu, schimbă parola contului și contactează imediat proprietarul site-ului.';
$lang['adminPinResetByAdministratorSubject'] = 'Parola ta ACP a fost resetată de un administrator';
$lang['adminPinResetByAdministratorMessage'] = "Un administrator ți-a resetat parola ACP la %s UTC.\n"
    . "IP solicitare: %s\nDispozitiv administrator: %s\n\n"
    . "Trebuie să creezi o parolă ACP nouă înainte de a accesa ACP. "
    . 'Dacă nu te așteptai la această schimbare, contactează imediat proprietarul site-ului.';
$lang['suspiciousPasswordAttemptsSubject'] = 'Încercările suspecte de parolă au fost blocate';
$lang['suspiciousPasswordAttemptsMessage'] = "Încercările repetate de parolă au fost blocate la %s UTC.\n"
    . "IP sursă: %s\nDispozitiv: %s\n\nNicio autentificare nu a reușit. "
    . 'Dacă nu ai fost tu, verifică securitatea contului.';
$lang['suspiciousTotpAttemptsSubject'] = 'Încercările TOTP suspecte au fost blocate';
$lang['suspiciousTotpAttemptsMessage'] = "Încercările TOTP repetate au fost blocate la %s UTC.\n"
    . "IP sursă: %s\nDispozitiv: %s\n\nNicio autentificare nu a reușit. "
    . 'Dacă nu ai fost tu, verifică securitatea contului.';
$lang['suspiciousAdminPinAttemptsSubject'] = 'Încercările suspecte de securitate ACP au fost blocate';
$lang['suspiciousAdminPinAttemptsMessage'] = "Încercările repetate de securitate ACP au fost blocate la %s UTC.\n"
    . "IP sursă: %s\nDispozitiv: %s\n\nAccesul ACP nu a fost acordat. "
    . 'Dacă nu ai fost tu, verifică securitatea contului.';
$lang['reviewSecurity'] = 'Verifică securitatea contului';
$lang['unknownDevice'] = 'Dispozitiv necunoscut';

return $lang;
