<?php

$lang = [];
$lang['title'] = 'Donează';
$lang['intro'] = 'Susține serverul și primește puncte de donație.';
$lang['points'] = 'puncte de donație';
$lang['pay'] = 'Plătește cu {0}';
$lang['noMethods'] = 'În prezent nu este disponibilă nicio metodă de plată.';
$lang['success'] = 'Îți mulțumim că susții serverul nostru. Punctele de donație au fost creditate.';
$lang['pending'] = 'Plata ta este verificată. Punctele vor fi creditate numai după confirmarea furnizorului.';
$lang['cancelled'] = 'Plata a fost anulată. Nu au fost creditate puncte.';
$lang['error'] = 'Plata nu a putut fi finalizată. Nicio plată neverificată nu va fi creditată automat.';
$lang['processing'] = 'Se deschide {0}…';
$lang['checkoutFailed'] = 'Plata nu a putut fi pornită. Încearcă din nou mai târziu.';
$lang['rateLimited'] = 'Au fost pornite prea multe încercări de plată. Așteaptă puțin.';
$lang['invalidPackage'] = 'Pachetul de donație selectat nu este valid.';
$lang['authenticationRequired'] = 'Autentifică-te înainte de a dona.';
$lang['checkoutDescription'] = 'Cumpărare a {0} puncte de donație';
$lang['adminTitle'] = 'Tranzacții de donații';
$lang['transactionsTitle'] = 'Tranzacții';
$lang['packagesTitle'] = 'Pachete de donație';
$lang['search'] = 'Caută';
$lang['searchPlaceholder'] = 'ID cont, e-mail, comandă, tranzacție sau referință';
$lang['date'] = 'Data';
$lang['account'] = 'Cont';
$lang['gateway'] = 'Procesator';
$lang['amount'] = 'Sumă';
$lang['price'] = 'Preț';
$lang['orderId'] = 'ID comandă';
$lang['transactionId'] = 'ID tranzacție';
$lang['payerEmail'] = 'E-mail plătitor';
$lang['statusLabel'] = 'Stare';
$lang['actions'] = 'Acțiuni';
$lang['completeManually'] = 'Finalizează manual';
$lang['confirmManualCompletion'] = 'Confirm această creditare neverificată';
$lang['noTransactions'] = 'Nu au fost găsite tranzacții de donații.';
$lang['noPackages'] = 'Nu au fost găsite pachete de donație.';
$lang['previous'] = 'Anterior';
$lang['next'] = 'Următor';
$lang['addPackage'] = 'Adaugă pachet';
$lang['editPackage'] = 'Editează pachetul';
$lang['backToPackages'] = 'Înapoi la pachete';
$lang['save'] = 'Salvează';
$lang['delete'] = 'Șterge';
$lang['confirmDeletePackage'] = 'Confirmă ștergerea';
$lang['invalidSearch'] = 'Căutarea donațiilor nu este validă.';
$lang['packageCreated'] = 'Pachetul de donație a fost creat.';
$lang['packageUpdated'] = 'Pachetul de donație a fost actualizat.';
$lang['packageDeleted'] = 'Pachetul de donație a fost șters.';
$lang['packageNotFound'] = 'Pachetul de donație nu există.';
$lang['invalidDeletion'] = 'Cererea de ștergere a pachetului nu este validă.';
$lang['invalidManualCompletion'] = 'Cererea de finalizare manuală nu este validă.';
$lang['manualCompletionFailed'] = 'Donația nu a putut fi finalizată manual.';
$lang['transactionNotFound'] = 'Tranzacția de donație nu există.';
$lang['transactionCompleted'] = 'Donația a fost finalizată, iar punctele au fost creditate.';
$lang['status'] = [
    'pending' => 'În așteptare',
    'confirmed' => 'Confirmată',
    'cancelled' => 'Anulată',
    'failed' => 'Eșuată',
];
$lang['adminSection'] = 'Donații';
$lang['adminTransactions'] = 'Tranzacții de donații';
$lang['adminPackages'] = 'Pachete de donație';
$lang['configDefaultGateway'] = 'Procesator de plată implicit';
$lang['configDefaultGatewayHelp'] = 'Modulele active pentru procesarea donațiilor apar automat aici.';
$lang['configAdminPageSize'] = 'Tranzacții pe pagina de administrare';
$lang['configPayPalEnabled'] = 'Activează PayPal';
$lang['configPayPalMode'] = 'Mod PayPal';
$lang['configPayPalModeHelp'] = 'Mediul sandbox folosește plăți de test; modul live procesează plăți reale.';
$lang['configPayPalModeSandbox'] = 'Sandbox (test)';
$lang['configPayPalModeLive'] = 'Live';
$lang['configCurrency'] = 'Monedă PayPal';
$lang['configCurrencySign'] = 'Simbol monetar';

$lang['manifestName'] = 'Donații';

$lang['manifestDescription'] = 'Modul FusionGEN nativ pentru Donații.';

$lang['permissionView'] = 'Permite „Vizualizare” în Donații.';

$lang['permissionViewAdmin'] = 'Permite „Vizualizare administrare” în Donații.';

$lang['permissionManagePackages'] = 'Permite „Administrare pachete” în Donații.';

$lang['permissionCompleteManually'] = 'Permite „Finalizare manual” în Donații.';

return $lang;
