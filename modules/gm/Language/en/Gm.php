<?php

declare(strict_types=1);

$lang = [];

$lang['adminSection'] = 'Game Master';
$lang['dashboard'] = 'Game Master dashboard';
$lang['tickets'] = 'Tickets';
$lang['bans'] = 'Bans';
$lang['realm'] = 'Realm';
$lang['emulator'] = 'Emulator';
$lang['openTickets'] = 'Open tickets';
$lang['viewTickets'] = 'View tickets';
$lang['ticketsUnsupported'] = 'This emulator does not define a ticket schema.';
$lang['latestActions'] = 'Latest moderator actions';
$lang['action'] = 'Action';
$lang['affected'] = 'Affected account or character';
$lang['moderator'] = 'Moderator';
$lang['ip'] = 'IP address';
$lang['time'] = 'Time';
$lang['noActions'] = 'No moderator actions have been recorded.';
$lang['ticket'] = 'Ticket';
$lang['ticketNumber'] = 'Ticket #%d';
$lang['from'] = 'From';
$lang['message'] = 'Message';
$lang['view'] = 'View';
$lang['noTickets'] = 'There are no open tickets.';
$lang['realmUnavailable'] = 'The realm is currently unavailable.';
$lang['kick'] = 'Kick';
$lang['characterName'] = 'Character name';
$lang['account'] = 'Account';
$lang['name'] = 'Name';
$lang['level'] = 'Level';
$lang['status'] = 'Status';
$lang['online'] = 'Online';
$lang['offline'] = 'Offline';
$lang['answer'] = 'Answer';
$lang['close'] = 'Close ticket';
$lang['unstuck'] = 'Unstuck';
$lang['send'] = 'Send';
$lang['confirmClose'] = 'Do you really want to close this ticket?';
$lang['ticketMissing'] = 'The ticket does not exist.';
$lang['characterMissing'] = 'The ticket character does not exist.';
$lang['invalidMessage'] = 'Enter a message of no more than 7,800 characters.';
$lang['invalidCharacter'] = 'Enter a valid existing character name.';
$lang['confirmationRequired'] = 'The requested action was not confirmed.';
$lang['mustBeOffline'] = 'The character must be offline.';
$lang['mailSent'] = 'The answer was sent to the character.';
$lang['ticketClosed'] = 'The ticket was closed.';
$lang['teleported'] = 'The character was teleported.';
$lang['characterKicked'] = 'The character was kicked.';
$lang['actionFailed'] = 'The action could not be completed. Check the server log.';
$lang['banAccount'] = 'Ban an account';
$lang['banIp'] = 'Ban an IP address';
$lang['accountName'] = 'Account name';
$lang['ipAddress'] = 'IP address';
$lang['banReason'] = 'Ban reason';
$lang['expires'] = 'Expires';
$lang['ban'] = 'Ban';
$lang['activeBans'] = 'Active account bans';
$lang['expiredBans'] = 'Expired account bans';
$lang['bannedAt'] = 'Banned at';
$lang['unbannedAt'] = 'Expires at';
$lang['bannedBy'] = 'Banned by';
$lang['reason'] = 'Reason';
$lang['unban'] = 'Unban';
$lang['confirmUnban'] = 'Do you really want to unban this account?';
$lang['noActiveBans'] = 'There are no active account bans.';
$lang['noExpiredBans'] = 'There are no expired account bans.';
$lang['invalidBan'] = 'Enter a valid target, reason and future expiration date.';
$lang['accountMissing'] = 'The account does not exist.';
$lang['accountBanned'] = 'The account was banned.';
$lang['accountUnbanned'] = 'The account was unbanned.';
$lang['ipBanned'] = 'The IP address was banned.';
$lang['ipBansUnsupported'] = 'This emulator does not provide an IP-ban table.';
$lang['logTicketAnswered'] = 'Ticket #%d answered';
$lang['logTicketClosed'] = 'Ticket #%d closed';
$lang['logCharacterUnstuck'] = 'Character unstuck';
$lang['logCharacterKicked'] = 'Character kicked';
$lang['logAccountBanned'] = 'Account banned';
$lang['logAccountUnbanned'] = 'Account unbanned';
$lang['logIpBanned'] = 'IP address banned';
$lang['configAnswerTitle'] = 'Ingame ticket-answer subject';
$lang['configKickCommand'] = 'Emulator kick command';
$lang['configPositionX'] = 'Unstuck X position';
$lang['configPositionY'] = 'Unstuck Y position';
$lang['configPositionZ'] = 'Unstuck Z position';
$lang['configOrientation'] = 'Unstuck orientation';
$lang['configMap'] = 'Unstuck map';
$lang['configLogLimit'] = 'Dashboard log limit';
$lang['configTicketListLimit'] = 'Ticket-list row limit';
$lang['configBanListLimit'] = 'Ban-list row limit';

$lang['manifestName'] = 'Game Master';

$lang['manifestDescription'] = 'Native CI4 Game Master dashboard, ticket tools and ban management.';

$lang['permissionView'] = 'Open the Game Master dashboard.';

$lang['permissionViewTickets'] = 'View realm support tickets.';

$lang['permissionManageTickets'] = 'Answer, close and act on realm support tickets.';

$lang['permissionViewBans'] = 'View account ban records.';

$lang['permissionManageBans'] = 'Ban and unban accounts and IP addresses.';

return $lang;
