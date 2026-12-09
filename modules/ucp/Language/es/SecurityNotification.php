<?php

$lang = [];

$lang['newDeviceSubject'] = 'Nuevo inicio de sesión en tu cuenta';
$lang['newDeviceMessage'] = "Un nuevo dispositivo inició sesión el %s UTC.\n"
    . "Dirección IP: %s\nDispositivo: %s\n\n"
    . 'Si no fuiste tú, cambia tu contraseña y revoca la sesión inmediatamente.';
$lang['sessionRevokedSubject'] = 'Se cerró la sesión de un dispositivo';
$lang['sessionRevokedMessage'] = "Se revocó una sesión de dispositivo el %s UTC.\n"
    . "IP de la solicitud: %s\nDispositivo de la solicitud: %s\n\n"
    . 'Si no fuiste tú, protege tu cuenta inmediatamente.';
$lang['otherSessionsRevokedSubject'] = 'Se cerraron los demás dispositivos';
$lang['otherSessionsRevokedMessage'] = "Se revocaron las demás sesiones el %s UTC.\n"
    . "IP de la solicitud: %s\nDispositivo de la solicitud: %s\n\n"
    . 'Si no fuiste tú, protege tu cuenta inmediatamente.';
$lang['totpRecoveryCodeUsedSubject'] = 'Se utilizó un código de recuperación TOTP';
$lang['totpRecoveryCodeUsedMessage'] = "Se utilizó un código de recuperación TOTP para iniciar sesión el %s UTC.\n"
    . "Dirección IP: %s\nDispositivo: %s\n\nEl código se ha invalidado. "
    . 'Si no fuiste tú, cambia tu contraseña y revoca inmediatamente todas las demás sesiones.';
$lang['passwordChangedSubject'] = 'Se cambió la contraseña de tu cuenta';
$lang['passwordChangedMessage'] = "La contraseña de tu cuenta se cambió el %s UTC.\n"
    . "Dirección IP: %s\nDispositivo: %s\n\n"
    . 'Si no fuiste tú, inicia la recuperación de contraseña y protege tu cuenta inmediatamente.';
$lang['totpEnabledSubject'] = 'Se activó la autenticación de dos factores';
$lang['totpEnabledMessage'] = "La autenticación de dos factores se activó el %s UTC.\n"
    . "Dirección IP: %s\nDispositivo: %s\n\n"
    . 'Si no fuiste tú, protege tu cuenta inmediatamente.';
$lang['totpDisabledSubject'] = 'Se desactivó la autenticación de dos factores';
$lang['totpDisabledMessage'] = "La autenticación de dos factores se desactivó el %s UTC.\n"
    . "Dirección IP: %s\nDispositivo: %s\n\n"
    . 'Si no fuiste tú, protege tu cuenta inmediatamente.';
$lang['totpRecoveryCodesRegeneratedSubject'] = 'Se generaron nuevos códigos de recuperación TOTP';
$lang['totpRecoveryCodesRegeneratedMessage'] = "Se generó un nuevo conjunto de códigos TOTP el %s UTC.\n"
    . "Dirección IP: %s\nDispositivo: %s\n\nTodos los códigos anteriores ya no son válidos. "
    . 'Si no fuiste tú, protege tu cuenta inmediatamente.';
$lang['adminPinCreatedSubject'] = 'Se creó tu contraseña de seguridad del ACP';
$lang['adminPinCreatedMessage'] = "Tu contraseña de seguridad del ACP se creó el %s UTC.\n"
    . "Dirección IP: %s\nDispositivo: %s\n\n"
    . 'Si no fuiste tú, cambia la contraseña de tu cuenta y contacta inmediatamente con el propietario del sitio.';
$lang['adminPinChangedSubject'] = 'Se cambió tu contraseña de seguridad del ACP';
$lang['adminPinChangedMessage'] = "Tu contraseña de seguridad del ACP se cambió el %s UTC.\n"
    . "Dirección IP: %s\nDispositivo: %s\n\n"
    . 'Si no fuiste tú, cambia la contraseña de tu cuenta y contacta inmediatamente con el propietario del sitio.';
$lang['adminPinResetSubject'] = 'Se restableció tu contraseña de seguridad del ACP';
$lang['adminPinResetMessage'] = "Tu contraseña de seguridad del ACP se restableció el %s UTC.\n"
    . "Dirección IP: %s\nDispositivo: %s\n\n"
    . 'Si no fuiste tú, cambia la contraseña de tu cuenta y contacta inmediatamente con el propietario del sitio.';
$lang['adminPinResetByAdministratorSubject'] = 'Un administrador restableció tu contraseña de seguridad del ACP';
$lang['adminPinResetByAdministratorMessage'] = "Un administrador restableció tu contraseña del ACP el %s UTC.\n"
    . "IP de la solicitud: %s\nDispositivo del administrador: %s\n\n"
    . "Debes crear una contraseña ACP nueva antes de acceder al ACP. "
    . 'Si no esperabas este cambio, contacta inmediatamente con el propietario del sitio.';
$lang['suspiciousPasswordAttemptsSubject'] = 'Se bloquearon intentos sospechosos de contraseña';
$lang['suspiciousPasswordAttemptsMessage'] = "Se bloquearon intentos repetidos de contraseña el %s UTC.\n"
    . "IP de origen: %s\nDispositivo: %s\n\nNo se inició sesión correctamente. "
    . 'Si no fuiste tú, revisa la seguridad de tu cuenta.';
$lang['suspiciousTotpAttemptsSubject'] = 'Se bloquearon intentos TOTP sospechosos';
$lang['suspiciousTotpAttemptsMessage'] = "Se bloquearon intentos TOTP repetidos el %s UTC.\n"
    . "IP de origen: %s\nDispositivo: %s\n\nNo se inició sesión correctamente. "
    . 'Si no fuiste tú, revisa la seguridad de tu cuenta.';
$lang['suspiciousAdminPinAttemptsSubject'] = 'Se bloquearon intentos sospechosos de seguridad del ACP';
$lang['suspiciousAdminPinAttemptsMessage'] = "Se bloquearon intentos repetidos de seguridad del ACP el %s UTC.\n"
    . "IP de origen: %s\nDispositivo: %s\n\nNo se concedió acceso al ACP. "
    . 'Si no fuiste tú, revisa la seguridad de tu cuenta.';
$lang['reviewSecurity'] = 'Revisar la seguridad de la cuenta';
$lang['unknownDevice'] = 'Dispositivo desconocido';

return $lang;
