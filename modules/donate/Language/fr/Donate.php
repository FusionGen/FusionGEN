<?php

$lang = [];
$lang['title'] = 'Faire un don';
$lang['intro'] = 'Soutenez le serveur et recevez des points de don.';
$lang['points'] = 'points de don';
$lang['pay'] = 'Payer avec {0}';
$lang['noMethods'] = 'Aucun moyen de paiement n’est actuellement disponible.';
$lang['success'] = 'Merci de soutenir notre serveur. Vos points de don ont été crédités.';
$lang['pending'] = 'Votre paiement est en cours de vérification. Les points seront crédités '
    . 'après confirmation du prestataire.';
$lang['cancelled'] = 'Le paiement a été annulé. Aucun point n’a été crédité.';
$lang['error'] = 'Le paiement n’a pas pu être finalisé. Aucun paiement non vérifié ne sera crédité automatiquement.';
$lang['processing'] = 'Ouverture de {0}…';
$lang['checkoutFailed'] = 'Le paiement n’a pas pu être démarré. Veuillez réessayer plus tard.';
$lang['rateLimited'] = 'Trop de tentatives de paiement ont été lancées. Veuillez patienter un instant.';
$lang['invalidPackage'] = 'Le lot de don sélectionné n’est pas valide.';
$lang['authenticationRequired'] = 'Veuillez vous connecter avant de faire un don.';
$lang['checkoutDescription'] = 'Achat de {0} points de don';
$lang['adminTitle'] = 'Transactions de dons';
$lang['transactionsTitle'] = 'Transactions';
$lang['packagesTitle'] = 'Lots de don';
$lang['search'] = 'Rechercher';
$lang['searchPlaceholder'] = 'ID de compte, e-mail, commande, transaction ou référence';
$lang['date'] = 'Date';
$lang['account'] = 'Compte';
$lang['gateway'] = 'Passerelle';
$lang['amount'] = 'Montant';
$lang['price'] = 'Prix';
$lang['orderId'] = 'ID de commande';
$lang['transactionId'] = 'ID de transaction';
$lang['payerEmail'] = 'E-mail du payeur';
$lang['statusLabel'] = 'Statut';
$lang['actions'] = 'Actions';
$lang['completeManually'] = 'Finaliser manuellement';
$lang['confirmManualCompletion'] = 'Je confirme ce crédit non vérifié';
$lang['noTransactions'] = 'Aucune transaction de don n’a été trouvée.';
$lang['noPackages'] = 'Aucun lot de don n’a été trouvé.';
$lang['previous'] = 'Précédent';
$lang['next'] = 'Suivant';
$lang['addPackage'] = 'Ajouter un lot';
$lang['editPackage'] = 'Modifier le lot';
$lang['backToPackages'] = 'Retour aux lots';
$lang['save'] = 'Enregistrer';
$lang['delete'] = 'Supprimer';
$lang['confirmDeletePackage'] = 'Confirmer la suppression';
$lang['invalidSearch'] = 'La recherche de dons n’est pas valide.';
$lang['packageCreated'] = 'Le lot de don a été créé.';
$lang['packageUpdated'] = 'Le lot de don a été mis à jour.';
$lang['packageDeleted'] = 'Le lot de don a été supprimé.';
$lang['packageNotFound'] = 'Le lot de don n’existe pas.';
$lang['invalidDeletion'] = 'La demande de suppression du lot n’est pas valide.';
$lang['invalidManualCompletion'] = 'La demande de finalisation manuelle n’est pas valide.';
$lang['manualCompletionFailed'] = 'Le don n’a pas pu être finalisé manuellement.';
$lang['transactionNotFound'] = 'La transaction de don n’existe pas.';
$lang['transactionCompleted'] = 'Le don a été finalisé et ses points ont été crédités.';
$lang['status'] = [
    'pending' => 'En attente',
    'confirmed' => 'Confirmée',
    'cancelled' => 'Annulée',
    'failed' => 'Échouée',
];
$lang['adminSection'] = 'Dons';
$lang['adminTransactions'] = 'Transactions de dons';
$lang['adminPackages'] = 'Lots de don';
$lang['configDefaultGateway'] = 'Passerelle de paiement par défaut';
$lang['configDefaultGatewayHelp'] = 'Les modules de passerelle de don activés apparaissent automatiquement ici.';
$lang['configAdminPageSize'] = 'Transactions par page d’administration';
$lang['configPayPalEnabled'] = 'Activer PayPal';
$lang['configPayPalMode'] = 'Mode PayPal';
$lang['configPayPalModeHelp'] = 'Le bac à sable utilise des paiements de test ; '
    . 'le mode réel traite de vrais paiements.';
$lang['configPayPalModeSandbox'] = 'Bac à sable (test)';
$lang['configPayPalModeLive'] = 'Réel';
$lang['configCurrency'] = 'Devise PayPal';
$lang['configCurrencySign'] = 'Symbole monétaire';

$lang['manifestName'] = 'Dons';

$lang['manifestDescription'] = 'Module FusionGEN natif pour Dons.';

$lang['permissionView'] = 'Autorise « Voir » dans Dons.';

$lang['permissionViewAdmin'] = 'Autorise « Voir administration » dans Dons.';

$lang['permissionManagePackages'] = 'Autorise « Gérer offres » dans Dons.';

$lang['permissionCompleteManually'] = 'Autorise « Terminer manuellement » dans Dons.';

return $lang;
