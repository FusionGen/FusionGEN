<?php

declare(strict_types=1);

$lang = [];

$lang['adminSection'] = 'Game Master';
$lang['dashboard'] = 'Game-Master-Übersicht';
$lang['tickets'] = 'Tickets';
$lang['bans'] = 'Sperren';
$lang['realm'] = 'Realm';
$lang['emulator'] = 'Emulator';
$lang['openTickets'] = 'Offene Tickets';
$lang['viewTickets'] = 'Tickets ansehen';
$lang['ticketsUnsupported'] = 'Dieser Emulator definiert keine Ticketstruktur.';
$lang['latestActions'] = 'Letzte Moderationsaktionen';
$lang['action'] = 'Aktion';
$lang['affected'] = 'Betroffener Account oder Charakter';
$lang['moderator'] = 'Moderator';
$lang['ip'] = 'IP-Adresse';
$lang['time'] = 'Zeit';
$lang['noActions'] = 'Es wurden noch keine Moderationsaktionen protokolliert.';
$lang['ticket'] = 'Ticket';
$lang['ticketNumber'] = 'Ticket #%d';
$lang['from'] = 'Von';
$lang['message'] = 'Nachricht';
$lang['view'] = 'Ansehen';
$lang['noTickets'] = 'Es gibt keine offenen Tickets.';
$lang['realmUnavailable'] = 'Der Realm ist gerade nicht erreichbar.';
$lang['kick'] = 'Kicken';
$lang['characterName'] = 'Charaktername';
$lang['account'] = 'Account';
$lang['name'] = 'Name';
$lang['level'] = 'Stufe';
$lang['status'] = 'Status';
$lang['online'] = 'Online';
$lang['offline'] = 'Offline';
$lang['answer'] = 'Antwort';
$lang['close'] = 'Ticket schließen';
$lang['unstuck'] = 'Befreien';
$lang['send'] = 'Senden';
$lang['confirmClose'] = 'Willst du dieses Ticket wirklich schließen?';
$lang['ticketMissing'] = 'Das Ticket existiert nicht.';
$lang['characterMissing'] = 'Der Charakter des Tickets existiert nicht.';
$lang['invalidMessage'] = 'Gib eine Nachricht mit höchstens 7.800 Zeichen ein.';
$lang['invalidCharacter'] = 'Gib einen gültigen vorhandenen Charakternamen ein.';
$lang['confirmationRequired'] = 'Du hast die angeforderte Aktion nicht bestätigt.';
$lang['mustBeOffline'] = 'Der Charakter muss offline sein.';
$lang['mailSent'] = 'Die Antwort wurde an den Charakter gesendet.';
$lang['ticketClosed'] = 'Das Ticket wurde geschlossen.';
$lang['teleported'] = 'Der Charakter wurde teleportiert.';
$lang['characterKicked'] = 'Der Charakter wurde gekickt.';
$lang['actionFailed'] = 'Die Aktion konnte nicht abgeschlossen werden. Prüfe das Serverprotokoll.';
$lang['banAccount'] = 'Account sperren';
$lang['banIp'] = 'IP-Adresse sperren';
$lang['accountName'] = 'Accountname';
$lang['ipAddress'] = 'IP-Adresse';
$lang['banReason'] = 'Sperrgrund';
$lang['expires'] = 'Läuft ab';
$lang['ban'] = 'Sperren';
$lang['activeBans'] = 'Aktive Accountsperren';
$lang['expiredBans'] = 'Abgelaufene Accountsperren';
$lang['bannedAt'] = 'Gesperrt am';
$lang['unbannedAt'] = 'Läuft ab am';
$lang['bannedBy'] = 'Gesperrt von';
$lang['reason'] = 'Grund';
$lang['unban'] = 'Entsperren';
$lang['confirmUnban'] = 'Willst du diesen Account wirklich entsperren?';
$lang['noActiveBans'] = 'Es gibt keine aktiven Accountsperren.';
$lang['noExpiredBans'] = 'Es gibt keine abgelaufenen Accountsperren.';
$lang['invalidBan'] = 'Gib ein gültiges Ziel, einen Grund und ein zukünftiges Ablaufdatum ein.';
$lang['accountMissing'] = 'Der Account existiert nicht.';
$lang['accountBanned'] = 'Der Account wurde gesperrt.';
$lang['accountUnbanned'] = 'Der Account wurde entsperrt.';
$lang['ipBanned'] = 'Die IP-Adresse wurde gesperrt.';
$lang['ipBansUnsupported'] = 'Dieser Emulator stellt keine Tabelle für IP-Sperren bereit.';
$lang['logTicketAnswered'] = 'Ticket #%d beantwortet';
$lang['logTicketClosed'] = 'Ticket #%d geschlossen';
$lang['logCharacterUnstuck'] = 'Charakter befreit';
$lang['logCharacterKicked'] = 'Charakter gekickt';
$lang['logAccountBanned'] = 'Account gesperrt';
$lang['logAccountUnbanned'] = 'Account entsperrt';
$lang['logIpBanned'] = 'IP-Adresse gesperrt';
$lang['configAnswerTitle'] = 'Betreff der Ingame-Ticketantwort';
$lang['configKickCommand'] = 'Kickbefehl des Emulators';
$lang['configPositionX'] = 'Befreiungsposition X';
$lang['configPositionY'] = 'Befreiungsposition Y';
$lang['configPositionZ'] = 'Befreiungsposition Z';
$lang['configOrientation'] = 'Befreiungsausrichtung';
$lang['configMap'] = 'Befreiungskarte';
$lang['configLogLimit'] = 'Protokolllimit der Übersicht';
$lang['configTicketListLimit'] = 'Zeilenlimit der Ticketliste';
$lang['configBanListLimit'] = 'Zeilenlimit der Sperrliste';

$lang['manifestName'] = 'Game Master';

$lang['manifestDescription'] = 'Natives FusionGEN-Modul für Game-Master-Werkzeuge.';

$lang['permissionView'] = 'Erlaubt „Anzeigen“ in Moderation.';

$lang['permissionViewTickets'] = 'Erlaubt „Anzeigen Tickets“ in Moderation.';

$lang['permissionManageTickets'] = 'Erlaubt „Verwalten Tickets“ in Moderation.';

$lang['permissionViewBans'] = 'Erlaubt „Anzeigen Sperren“ in Moderation.';

$lang['permissionManageBans'] = 'Erlaubt „Verwalten Sperren“ in Moderation.';

return $lang;
