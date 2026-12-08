<?php

$lang['title'] = 'Create account';
$lang['username'] = 'Username';
$lang['email'] = 'Email address';
$lang['password'] = 'Password';
$lang['confirmPassword'] = 'Confirm password';
$lang['captcha'] = 'Security code';
$lang['refreshCaptcha'] = 'Refresh security code';
$lang['submit'] = 'Create account';
$lang['usernameRequired'] = 'Enter a username.';
$lang['usernameCharacters'] = 'The username may contain only letters and numbers.';
$lang['usernameLength'] = 'The username must contain between 4 and 24 characters.';
$lang['usernameAvailable'] = 'The username is available.';
$lang['usernameUnavailable'] = 'The username is not available.';
$lang['emailInvalid'] = 'Enter a valid email address.';
$lang['emailAvailable'] = 'The email address is available.';
$lang['emailUnavailable'] = 'The email address is not available.';
$lang['passwordLength'] = 'The password must contain between 6 and 16 characters.';
$lang['passwordMismatch'] = 'The passwords do not match.';
$lang['captchaInvalid'] = 'The security code is invalid or has expired.';
$lang['checkingAvailability'] = 'Checking availability…';
$lang['tooManyAttempts'] = 'Too many registration requests. Please try again later.';
$lang['unavailable'] = 'Account registration is currently unavailable. Please try again later.';
$lang['created'] = 'Your account has been created';
$lang['createdMessage'] = 'The account is ready to use.';
$lang['activationRequired'] = 'Confirm your email address';
$lang['checkEmail'] = 'The account has been reserved. Use the activation link sent to your email address.';
$lang['activationSubject'] = 'Confirm your account';
$lang['activationMessage'] = 'Use the secure link below to activate your account.';
$lang['activateAccount'] = 'Activate account';
$lang['activationFailed'] = 'Account activation failed';
$lang['invalidActivation'] = 'The activation link is invalid, expired, or has already been used.';
$lang['continue'] = 'Continue';
$lang['configEmailActivation'] = 'Require email activation';
$lang['configBattleNet'] = 'Create a linked Battle.net account';
$lang['configBattleNetScheme'] = 'Battle.net password scheme';
$lang['configBattleNetSchemeHelp'] = 'The selected scheme must match the emulator and its authentication database.';
$lang['configBattleNetSchemeSph'] = 'SHA pass hash (SPH)';
$lang['configBattleNetSchemeSrp6V1'] = 'SRP6 verifier version 1';
$lang['configBattleNetSchemeSrp6V2'] = 'SRP6 verifier version 2';
$lang['configActivationLifetime'] = 'Activation link lifetime in seconds';
$lang['configRequestThreshold'] = 'Requests allowed per registration window';
$lang['configBlockDuration'] = 'Registration block duration in seconds';

$lang['manifestName'] = 'Registration';

$lang['manifestDescription'] = 'Native CI4 account registration with emulator-specific credentials and optional email activation.';

$lang['permissionView'] = 'Create a player account.';

return $lang;
