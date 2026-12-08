<?php

declare(strict_types=1);

$lang = [];

$lang['adminSection'] = 'Game Master';
$lang['dashboard'] = 'Tableau Game Master';
$lang['tickets'] = 'Tickets';
$lang['bans'] = 'Bannissements';
$lang['realm'] = 'Royaume';
$lang['emulator'] = 'Émulateur';
$lang['openTickets'] = 'Tickets ouverts';
$lang['viewTickets'] = 'Voir les tickets';
$lang['ticketsUnsupported'] = 'Cet émulateur ne définit pas de structure de tickets.';
$lang['latestActions'] = 'Dernières actions de modération';
$lang['action'] = 'Action';
$lang['affected'] = 'Compte ou personnage concerné';
$lang['moderator'] = 'Modérateur';
$lang['ip'] = 'Adresse IP';
$lang['time'] = 'Heure';
$lang['noActions'] = 'Aucune action de modération n’a été enregistrée.';
$lang['ticket'] = 'Ticket';
$lang['ticketNumber'] = 'Ticket n°%d';
$lang['from'] = 'De';
$lang['message'] = 'Message';
$lang['view'] = 'Voir';
$lang['noTickets'] = 'Il n’y a aucun ticket ouvert.';
$lang['realmUnavailable'] = 'Le royaume est actuellement indisponible.';
$lang['kick'] = 'Expulser';
$lang['characterName'] = 'Nom du personnage';
$lang['account'] = 'Compte';
$lang['name'] = 'Nom';
$lang['level'] = 'Niveau';
$lang['status'] = 'Statut';
$lang['online'] = 'En ligne';
$lang['offline'] = 'Hors ligne';
$lang['answer'] = 'Réponse';
$lang['close'] = 'Fermer le ticket';
$lang['unstuck'] = 'Débloquer';
$lang['send'] = 'Envoyer';
$lang['confirmClose'] = 'Veux-tu vraiment fermer ce ticket ?';
$lang['ticketMissing'] = 'Le ticket n’existe pas.';
$lang['characterMissing'] = 'Le personnage du ticket n’existe pas.';
$lang['invalidMessage'] = 'Saisis un message de 7 800 caractères maximum.';
$lang['invalidCharacter'] = 'Saisis le nom valide d’un personnage existant.';
$lang['confirmationRequired'] = 'L’action demandée n’a pas été confirmée.';
$lang['mustBeOffline'] = 'Le personnage doit être hors ligne.';
$lang['mailSent'] = 'La réponse a été envoyée au personnage.';
$lang['ticketClosed'] = 'Le ticket a été fermé.';
$lang['teleported'] = 'Le personnage a été téléporté.';
$lang['characterKicked'] = 'Le personnage a été expulsé.';
$lang['actionFailed'] = 'L’action n’a pas pu être terminée. Consulte le journal du serveur.';
$lang['banAccount'] = 'Bannir un compte';
$lang['banIp'] = 'Bannir une adresse IP';
$lang['accountName'] = 'Nom du compte';
$lang['ipAddress'] = 'Adresse IP';
$lang['banReason'] = 'Motif du bannissement';
$lang['expires'] = 'Expiration';
$lang['ban'] = 'Bannir';
$lang['activeBans'] = 'Bannissements de compte actifs';
$lang['expiredBans'] = 'Bannissements de compte expirés';
$lang['bannedAt'] = 'Banni le';
$lang['unbannedAt'] = 'Expire le';
$lang['bannedBy'] = 'Banni par';
$lang['reason'] = 'Motif';
$lang['unban'] = 'Débannir';
$lang['confirmUnban'] = 'Veux-tu vraiment débannir ce compte ?';
$lang['noActiveBans'] = 'Il n’y a aucun bannissement de compte actif.';
$lang['noExpiredBans'] = 'Il n’y a aucun bannissement de compte expiré.';
$lang['invalidBan'] = 'Saisis une cible, un motif et une date d’expiration future valides.';
$lang['accountMissing'] = 'Le compte n’existe pas.';
$lang['accountBanned'] = 'Le compte a été banni.';
$lang['accountUnbanned'] = 'Le compte a été débanni.';
$lang['ipBanned'] = 'L’adresse IP a été bannie.';
$lang['ipBansUnsupported'] = 'Cet émulateur ne fournit pas de table pour les bannissements IP.';
$lang['logTicketAnswered'] = 'Ticket n°%d répondu';
$lang['logTicketClosed'] = 'Ticket n°%d fermé';
$lang['logCharacterUnstuck'] = 'Personnage débloqué';
$lang['logCharacterKicked'] = 'Personnage expulsé';
$lang['logAccountBanned'] = 'Compte banni';
$lang['logAccountUnbanned'] = 'Compte débanni';
$lang['logIpBanned'] = 'Adresse IP bannie';
$lang['configAnswerTitle'] = 'Objet de la réponse en jeu';
$lang['configKickCommand'] = 'Commande d’expulsion de l’émulateur';
$lang['configPositionX'] = 'Position X de déblocage';
$lang['configPositionY'] = 'Position Y de déblocage';
$lang['configPositionZ'] = 'Position Z de déblocage';
$lang['configOrientation'] = 'Orientation de déblocage';
$lang['configMap'] = 'Carte de déblocage';
$lang['configLogLimit'] = 'Limite du journal du tableau';
$lang['configTicketListLimit'] = 'Limite des lignes de tickets';
$lang['configBanListLimit'] = 'Limite des lignes de bannissement';

$lang['manifestName'] = 'Game Master';

$lang['manifestDescription'] = 'Module FusionGEN natif pour les outils Game Master.';

$lang['permissionView'] = 'Autorise « Voir » dans Modération.';

$lang['permissionViewTickets'] = 'Autorise « Voir tickets » dans Modération.';

$lang['permissionManageTickets'] = 'Autorise « Gérer tickets » dans Modération.';

$lang['permissionViewBans'] = 'Autorise « Voir bannissements » dans Modération.';

$lang['permissionManageBans'] = 'Autorise « Gérer bannissements » dans Modération.';

return $lang;
