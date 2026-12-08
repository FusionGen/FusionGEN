<?php

declare(strict_types=1);

$lang = [];

$lang['adminSection'] = 'Game Master';
$lang['dashboard'] = 'Panou Game Master';
$lang['tickets'] = 'Tichete';
$lang['bans'] = 'Interdicții';
$lang['realm'] = 'Realm';
$lang['emulator'] = 'Emulator';
$lang['openTickets'] = 'Tichete deschise';
$lang['viewTickets'] = 'Vezi tichetele';
$lang['ticketsUnsupported'] = 'Acest emulator nu definește o structură pentru tichete.';
$lang['latestActions'] = 'Ultimele acțiuni de moderare';
$lang['action'] = 'Acțiune';
$lang['affected'] = 'Cont sau personaj afectat';
$lang['moderator'] = 'Moderator';
$lang['ip'] = 'Adresă IP';
$lang['time'] = 'Ora';
$lang['noActions'] = 'Nu a fost înregistrată nicio acțiune de moderare.';
$lang['ticket'] = 'Tichet';
$lang['ticketNumber'] = 'Tichet #%d';
$lang['from'] = 'De la';
$lang['message'] = 'Mesaj';
$lang['view'] = 'Vezi';
$lang['noTickets'] = 'Nu există tichete deschise.';
$lang['realmUnavailable'] = 'Realmul nu este disponibil momentan.';
$lang['kick'] = 'Deconectează';
$lang['characterName'] = 'Numele personajului';
$lang['account'] = 'Cont';
$lang['name'] = 'Nume';
$lang['level'] = 'Nivel';
$lang['status'] = 'Stare';
$lang['online'] = 'Online';
$lang['offline'] = 'Offline';
$lang['answer'] = 'Răspuns';
$lang['close'] = 'Închide tichetul';
$lang['unstuck'] = 'Deblochează';
$lang['send'] = 'Trimite';
$lang['confirmClose'] = 'Vrei cu adevărat să închizi acest tichet?';
$lang['ticketMissing'] = 'Tichetul nu există.';
$lang['characterMissing'] = 'Personajul tichetului nu există.';
$lang['invalidMessage'] = 'Introdu un mesaj de cel mult 7.800 de caractere.';
$lang['invalidCharacter'] = 'Introdu numele valid al unui personaj existent.';
$lang['confirmationRequired'] = 'Acțiunea solicitată nu a fost confirmată.';
$lang['mustBeOffline'] = 'Personajul trebuie să fie offline.';
$lang['mailSent'] = 'Răspunsul a fost trimis personajului.';
$lang['ticketClosed'] = 'Tichetul a fost închis.';
$lang['teleported'] = 'Personajul a fost teleportat.';
$lang['characterKicked'] = 'Personajul a fost deconectat.';
$lang['actionFailed'] = 'Acțiunea nu a putut fi finalizată. Verifică jurnalul serverului.';
$lang['banAccount'] = 'Interzice un cont';
$lang['banIp'] = 'Interzice o adresă IP';
$lang['accountName'] = 'Numele contului';
$lang['ipAddress'] = 'Adresă IP';
$lang['banReason'] = 'Motivul interdicției';
$lang['expires'] = 'Expiră';
$lang['ban'] = 'Interzice';
$lang['activeBans'] = 'Interdicții active pentru conturi';
$lang['expiredBans'] = 'Interdicții expirate pentru conturi';
$lang['bannedAt'] = 'Interzis la';
$lang['unbannedAt'] = 'Expiră la';
$lang['bannedBy'] = 'Interzis de';
$lang['reason'] = 'Motiv';
$lang['unban'] = 'Elimină interdicția';
$lang['confirmUnban'] = 'Vrei cu adevărat să elimini interdicția acestui cont?';
$lang['noActiveBans'] = 'Nu există interdicții active pentru conturi.';
$lang['noExpiredBans'] = 'Nu există interdicții expirate pentru conturi.';
$lang['invalidBan'] = 'Introdu o țintă, un motiv și o dată viitoare de expirare valide.';
$lang['accountMissing'] = 'Contul nu există.';
$lang['accountBanned'] = 'Contul a fost interzis.';
$lang['accountUnbanned'] = 'Interdicția contului a fost eliminată.';
$lang['ipBanned'] = 'Adresa IP a fost interzisă.';
$lang['ipBansUnsupported'] = 'Acest emulator nu oferă un tabel pentru interdicțiile IP.';
$lang['logTicketAnswered'] = 'Tichet #%d răspuns';
$lang['logTicketClosed'] = 'Tichet #%d închis';
$lang['logCharacterUnstuck'] = 'Personaj deblocat';
$lang['logCharacterKicked'] = 'Personaj deconectat';
$lang['logAccountBanned'] = 'Cont interzis';
$lang['logAccountUnbanned'] = 'Interdicție cont eliminată';
$lang['logIpBanned'] = 'Adresă IP interzisă';
$lang['configAnswerTitle'] = 'Subiectul răspunsului din joc';
$lang['configKickCommand'] = 'Comanda de deconectare a emulatorului';
$lang['configPositionX'] = 'Poziția X pentru deblocare';
$lang['configPositionY'] = 'Poziția Y pentru deblocare';
$lang['configPositionZ'] = 'Poziția Z pentru deblocare';
$lang['configOrientation'] = 'Orientarea pentru deblocare';
$lang['configMap'] = 'Harta pentru deblocare';
$lang['configLogLimit'] = 'Limita jurnalului din panou';
$lang['configTicketListLimit'] = 'Limita rândurilor de tichete';
$lang['configBanListLimit'] = 'Limita rândurilor de interdicții';

$lang['manifestName'] = 'Game Master';

$lang['manifestDescription'] = 'Modul FusionGEN nativ pentru instrumente Game Master.';

$lang['permissionView'] = 'Permite „Vizualizare” în Moderare.';

$lang['permissionViewTickets'] = 'Permite „Vizualizare tichete” în Moderare.';

$lang['permissionManageTickets'] = 'Permite „Administrare tichete” în Moderare.';

$lang['permissionViewBans'] = 'Permite „Vizualizare interdicții” în Moderare.';

$lang['permissionManageBans'] = 'Permite „Administrare interdicții” în Moderare.';

return $lang;
