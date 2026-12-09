<?php

$lang = [];

$lang['newDeviceSubject'] = 'Nouvelle connexion à votre compte';
$lang['newDeviceMessage'] = "Un nouvel appareil s’est connecté le %s UTC.\n"
    . "Adresse IP : %s\nAppareil : %s\n\n"
    . 'Si ce n’était pas vous, modifiez votre mot de passe et révoquez immédiatement la session.';
$lang['sessionRevokedSubject'] = 'Un appareil a été déconnecté';
$lang['sessionRevokedMessage'] = "Une session d’appareil a été révoquée le %s UTC.\n"
    . "IP de la demande : %s\nAppareil de la demande : %s\n\n"
    . 'Si ce n’était pas vous, sécurisez immédiatement votre compte.';
$lang['otherSessionsRevokedSubject'] = 'Les autres appareils ont été déconnectés';
$lang['otherSessionsRevokedMessage'] = "Toutes les autres sessions ont été révoquées le %s UTC.\n"
    . "IP de la demande : %s\nAppareil de la demande : %s\n\n"
    . 'Si ce n’était pas vous, sécurisez immédiatement votre compte.';
$lang['totpRecoveryCodeUsedSubject'] = 'Un code de récupération TOTP a été utilisé';
$lang['totpRecoveryCodeUsedMessage'] = "Un code de récupération TOTP a été utilisé pour se connecter le %s UTC.\n"
    . "Adresse IP : %s\nAppareil : %s\n\nLe code a été invalidé. "
    . 'Si ce n’était pas vous, modifiez votre mot de passe et révoquez immédiatement toutes les autres sessions.';
$lang['passwordChangedSubject'] = 'Le mot de passe de votre compte a été modifié';
$lang['passwordChangedMessage'] = "Le mot de passe de votre compte a été modifié le %s UTC.\n"
    . "Adresse IP : %s\nAppareil : %s\n\n"
    . 'Si ce n’était pas vous, lancez la récupération du mot de passe et sécurisez immédiatement votre compte.';
$lang['totpEnabledSubject'] = 'L’authentification à deux facteurs a été activée';
$lang['totpEnabledMessage'] = "L’authentification à deux facteurs a été activée le %s UTC.\n"
    . "Adresse IP : %s\nAppareil : %s\n\n"
    . 'Si ce n’était pas vous, sécurisez immédiatement votre compte.';
$lang['totpDisabledSubject'] = 'L’authentification à deux facteurs a été désactivée';
$lang['totpDisabledMessage'] = "L’authentification à deux facteurs a été désactivée le %s UTC.\n"
    . "Adresse IP : %s\nAppareil : %s\n\n"
    . 'Si ce n’était pas vous, sécurisez immédiatement votre compte.';
$lang['totpRecoveryCodesRegeneratedSubject'] = 'De nouveaux codes de récupération TOTP ont été générés';
$lang['totpRecoveryCodesRegeneratedMessage'] = "De nouveaux codes de récupération TOTP ont été générés le %s UTC.\n"
    . "Adresse IP : %s\nAppareil : %s\n\nTous les anciens codes sont désormais invalides. "
    . 'Si ce n’était pas vous, sécurisez immédiatement votre compte.';
$lang['adminPinCreatedSubject'] = 'Votre mot de passe de sécurité ACP a été créé';
$lang['adminPinCreatedMessage'] = "Votre mot de passe de sécurité ACP a été créé le %s UTC.\n"
    . "Adresse IP : %s\nAppareil : %s\n\n"
    . 'Si ce n’était pas vous, modifiez votre mot de passe et contactez immédiatement le propriétaire du site.';
$lang['adminPinChangedSubject'] = 'Votre mot de passe de sécurité ACP a été modifié';
$lang['adminPinChangedMessage'] = "Votre mot de passe de sécurité ACP a été modifié le %s UTC.\n"
    . "Adresse IP : %s\nAppareil : %s\n\n"
    . 'Si ce n’était pas vous, modifiez votre mot de passe et contactez immédiatement le propriétaire du site.';
$lang['adminPinResetSubject'] = 'Votre mot de passe de sécurité ACP a été réinitialisé';
$lang['adminPinResetMessage'] = "Votre mot de passe de sécurité ACP a été réinitialisé le %s UTC.\n"
    . "Adresse IP : %s\nAppareil : %s\n\n"
    . 'Si ce n’était pas vous, modifiez votre mot de passe et contactez immédiatement le propriétaire du site.';
$lang['adminPinResetByAdministratorSubject'] = 'Votre mot de passe ACP a été réinitialisé par un administrateur';
$lang['adminPinResetByAdministratorMessage'] = "Un administrateur a réinitialisé votre mot de passe ACP le %s UTC.\n"
    . "IP de la demande : %s\nAppareil de l’administrateur : %s\n\n"
    . "Vous devrez créer un nouveau mot de passe avant d’accéder à l’ACP. "
    . 'Si vous ne vous y attendiez pas, contactez immédiatement le propriétaire du site.';
$lang['suspiciousPasswordAttemptsSubject'] = 'Des tentatives suspectes de mot de passe ont été bloquées';
$lang['suspiciousPasswordAttemptsMessage'] = "Des tentatives répétées de mot de passe ont été bloquées le %s UTC.\n"
    . "IP source : %s\nAppareil : %s\n\nAucune connexion n’a réussi. "
    . 'Si ce n’était pas vous, vérifiez la sécurité de votre compte.';
$lang['suspiciousTotpAttemptsSubject'] = 'Des tentatives TOTP suspectes ont été bloquées';
$lang['suspiciousTotpAttemptsMessage'] = "Des tentatives TOTP répétées ont été bloquées le %s UTC.\n"
    . "IP source : %s\nAppareil : %s\n\nAucune connexion n’a réussi. "
    . 'Si ce n’était pas vous, vérifiez la sécurité de votre compte.';
$lang['suspiciousAdminPinAttemptsSubject'] = 'Des tentatives de sécurité ACP ont été bloquées';
$lang['suspiciousAdminPinAttemptsMessage'] = "Des tentatives répétées de sécurité ACP ont été bloquées le %s UTC.\n"
    . "IP source : %s\nAppareil : %s\n\nL’accès à l’ACP n’a pas été accordé. "
    . 'Si ce n’était pas vous, vérifiez la sécurité de votre compte.';
$lang['reviewSecurity'] = 'Vérifier la sécurité du compte';
$lang['unknownDevice'] = 'Appareil inconnu';

return $lang;
