<?php

$lang = [];
$lang['title'] = 'Donate';
$lang['intro'] = 'Support the server and receive donation points.';
$lang['points'] = 'donation points';
$lang['pay'] = 'Pay with {0}';
$lang['noMethods'] = 'No payment method is currently available.';
$lang['success'] = 'Thank you for supporting our server. Your donation points have been credited.';
$lang['pending'] = 'Your payment is being verified. Donation points are credited only after '
    . 'the provider confirms the payment.';
$lang['cancelled'] = 'The payment was cancelled. No points were credited.';
$lang['error'] = 'The payment could not be completed. No unverified payment will be credited automatically.';
$lang['processing'] = 'Opening {0}…';
$lang['checkoutFailed'] = 'The checkout could not be started. Please try again later.';
$lang['rateLimited'] = 'Too many payment attempts were started. Please wait a moment.';
$lang['invalidPackage'] = 'The selected donation package is invalid.';
$lang['authenticationRequired'] = 'Please sign in before donating.';
$lang['checkoutDescription'] = 'Purchase {0} donation points';
$lang['adminTitle'] = 'Donation transactions';
$lang['transactionsTitle'] = 'Transactions';
$lang['packagesTitle'] = 'Donation packages';
$lang['search'] = 'Search';
$lang['searchPlaceholder'] = 'Account ID, email, order, transaction or reference';
$lang['date'] = 'Date';
$lang['account'] = 'Account';
$lang['gateway'] = 'Gateway';
$lang['amount'] = 'Amount';
$lang['price'] = 'Price';
$lang['orderId'] = 'Order ID';
$lang['transactionId'] = 'Transaction ID';
$lang['payerEmail'] = 'Payer email';
$lang['statusLabel'] = 'Status';
$lang['actions'] = 'Actions';
$lang['completeManually'] = 'Complete manually';
$lang['confirmManualCompletion'] = 'I confirm this unverified credit';
$lang['noTransactions'] = 'No donation transactions were found.';
$lang['noPackages'] = 'No donation packages were found.';
$lang['previous'] = 'Previous';
$lang['next'] = 'Next';
$lang['addPackage'] = 'Add package';
$lang['editPackage'] = 'Edit package';
$lang['backToPackages'] = 'Back to packages';
$lang['save'] = 'Save';
$lang['delete'] = 'Delete';
$lang['confirmDeletePackage'] = 'Confirm deletion';
$lang['invalidSearch'] = 'The donation search is invalid.';
$lang['packageCreated'] = 'The donation package was created.';
$lang['packageUpdated'] = 'The donation package was updated.';
$lang['packageDeleted'] = 'The donation package was deleted.';
$lang['packageNotFound'] = 'The donation package does not exist.';
$lang['invalidDeletion'] = 'The package deletion request is invalid.';
$lang['invalidManualCompletion'] = 'The manual completion request is invalid.';
$lang['manualCompletionFailed'] = 'The donation could not be completed manually.';
$lang['transactionNotFound'] = 'The donation transaction does not exist.';
$lang['transactionCompleted'] = 'The donation was completed and its points were credited.';
$lang['status'] = [
    'pending' => 'Pending',
    'confirmed' => 'Confirmed',
    'cancelled' => 'Cancelled',
    'failed' => 'Failed',
];
$lang['adminSection'] = 'Donations';
$lang['adminTransactions'] = 'Donation transactions';
$lang['adminPackages'] = 'Donation packages';
$lang['configDefaultGateway'] = 'Default payment gateway';
$lang['configDefaultGatewayHelp'] = 'Enabled donate gateway modules appear here automatically.';
$lang['configAdminPageSize'] = 'Transactions per admin page';
$lang['configPayPalEnabled'] = 'Enable PayPal';
$lang['configPayPalMode'] = 'PayPal mode';
$lang['configPayPalModeHelp'] = 'Sandbox uses test payments; live mode processes real payments.';
$lang['configPayPalModeSandbox'] = 'Sandbox (test)';
$lang['configPayPalModeLive'] = 'Live';
$lang['configCurrency'] = 'PayPal currency';
$lang['configCurrencySign'] = 'Currency sign';

$lang['manifestName'] = 'Donations';

$lang['manifestDescription'] = 'Native CI4 multi-gateway donation checkout, transaction ledger and package administration.';

$lang['permissionView'] = 'Access the authenticated donation page.';

$lang['permissionViewAdmin'] = 'Review donation transactions.';

$lang['permissionManagePackages'] = 'Create, edit and delete donation packages.';

$lang['permissionCompleteManually'] = 'Credit an unconfirmed donation without a gateway confirmation.';

return $lang;
