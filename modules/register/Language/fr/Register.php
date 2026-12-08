<?php

$lang['title'] = 'Créer un compte';
$lang['username'] = 'Nom d’utilisateur';
$lang['email'] = 'Adresse e-mail';
$lang['password'] = 'Mot de passe';
$lang['confirmPassword'] = 'Confirmer le mot de passe';
$lang['captcha'] = 'Code de sécurité';
$lang['refreshCaptcha'] = 'Actualiser le code de sécurité';
$lang['submit'] = 'Créer le compte';
$lang['usernameRequired'] = 'Saisissez un nom d’utilisateur.';
$lang['usernameCharacters'] = 'Le nom d’utilisateur ne peut contenir que des lettres et des chiffres.';
$lang['usernameLength'] = 'Le nom d’utilisateur doit contenir entre 4 et 24 caractères.';
$lang['usernameAvailable'] = 'Le nom d’utilisateur est disponible.';
$lang['usernameUnavailable'] = 'Le nom d’utilisateur n’est pas disponible.';
$lang['emailInvalid'] = 'Saisissez une adresse e-mail valide.';
$lang['emailAvailable'] = 'L’adresse e-mail est disponible.';
$lang['emailUnavailable'] = 'L’adresse e-mail n’est pas disponible.';
$lang['passwordLength'] = 'Le mot de passe doit contenir entre 6 et 16 caractères.';
$lang['passwordMismatch'] = 'Les mots de passe ne correspondent pas.';
$lang['captchaInvalid'] = 'Le code de sécurité est invalide ou a expiré.';
$lang['checkingAvailability'] = 'Vérification de la disponibilité…';
$lang['tooManyAttempts'] = 'Trop de demandes d’inscription. Réessayez plus tard.';
$lang['unavailable'] = 'L’inscription est actuellement indisponible. Réessayez plus tard.';
$lang['created'] = 'Votre compte a été créé';
$lang['createdMessage'] = 'Le compte est prêt à être utilisé.';
$lang['activationRequired'] = 'Confirmez votre adresse e-mail';
$lang['checkEmail'] = 'Le compte a été réservé. Utilisez le lien d’activation envoyé par e-mail.';
$lang['activationSubject'] = 'Confirmez votre compte';
$lang['activationMessage'] = 'Utilisez le lien sécurisé ci-dessous pour activer votre compte.';
$lang['activateAccount'] = 'Activer le compte';
$lang['activationFailed'] = 'Échec de l’activation du compte';
$lang['invalidActivation'] = 'Le lien d’activation est invalide, expiré ou a déjà été utilisé.';
$lang['continue'] = 'Continuer';
$lang['configEmailActivation'] = 'Exiger l’activation par e-mail';
$lang['configBattleNet'] = 'Créer un compte Battle.net associé';
$lang['configBattleNetScheme'] = 'Schéma de mot de passe Battle.net';
$lang['configBattleNetSchemeHelp'] = 'Le schéma choisi doit correspondre à l’émulateur '
    . 'et à sa base de données d’authentification.';
$lang['configBattleNetSchemeSph'] = 'Hachage de mot de passe SHA (SPH)';
$lang['configBattleNetSchemeSrp6V1'] = 'Vérificateur SRP6 version 1';
$lang['configBattleNetSchemeSrp6V2'] = 'Vérificateur SRP6 version 2';
$lang['configActivationLifetime'] = 'Durée de validité du lien d’activation en secondes';
$lang['configRequestThreshold'] = 'Requêtes autorisées par période d’inscription';
$lang['configBlockDuration'] = 'Durée du blocage d’inscription en secondes';

$lang['manifestName'] = 'Inscription';

$lang['manifestDescription'] = 'Module FusionGEN natif pour Inscription.';

$lang['permissionView'] = 'Autorise « Voir » dans Inscription.';

return $lang;
