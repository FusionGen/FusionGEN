<?php

declare(strict_types=1);

$lang = [];

$lang['adminSection'] = 'Game Master';
$lang['dashboard'] = 'Panel de Game Master';
$lang['tickets'] = 'Tickets';
$lang['bans'] = 'Bloqueos';
$lang['realm'] = 'Reino';
$lang['emulator'] = 'Emulador';
$lang['openTickets'] = 'Tickets abiertos';
$lang['viewTickets'] = 'Ver tickets';
$lang['ticketsUnsupported'] = 'Este emulador no define una estructura de tickets.';
$lang['latestActions'] = 'Últimas acciones de moderación';
$lang['action'] = 'Acción';
$lang['affected'] = 'Cuenta o personaje afectado';
$lang['moderator'] = 'Moderador';
$lang['ip'] = 'Dirección IP';
$lang['time'] = 'Hora';
$lang['noActions'] = 'No se han registrado acciones de moderación.';
$lang['ticket'] = 'Ticket';
$lang['ticketNumber'] = 'Ticket #%d';
$lang['from'] = 'De';
$lang['message'] = 'Mensaje';
$lang['view'] = 'Ver';
$lang['noTickets'] = 'No hay tickets abiertos.';
$lang['realmUnavailable'] = 'El reino no está disponible en este momento.';
$lang['kick'] = 'Expulsar';
$lang['characterName'] = 'Nombre del personaje';
$lang['account'] = 'Cuenta';
$lang['name'] = 'Nombre';
$lang['level'] = 'Nivel';
$lang['status'] = 'Estado';
$lang['online'] = 'En línea';
$lang['offline'] = 'Desconectado';
$lang['answer'] = 'Respuesta';
$lang['close'] = 'Cerrar ticket';
$lang['unstuck'] = 'Desatascar';
$lang['send'] = 'Enviar';
$lang['confirmClose'] = '¿Realmente quieres cerrar este ticket?';
$lang['ticketMissing'] = 'El ticket no existe.';
$lang['characterMissing'] = 'El personaje del ticket no existe.';
$lang['invalidMessage'] = 'Introduce un mensaje de no más de 7.800 caracteres.';
$lang['invalidCharacter'] = 'Introduce el nombre de un personaje existente y válido.';
$lang['confirmationRequired'] = 'No se confirmó la acción solicitada.';
$lang['mustBeOffline'] = 'El personaje debe estar desconectado.';
$lang['mailSent'] = 'La respuesta se envió al personaje.';
$lang['ticketClosed'] = 'El ticket se cerró.';
$lang['teleported'] = 'El personaje fue teletransportado.';
$lang['characterKicked'] = 'El personaje fue expulsado.';
$lang['actionFailed'] = 'No se pudo completar la acción. Revisa el registro del servidor.';
$lang['banAccount'] = 'Bloquear una cuenta';
$lang['banIp'] = 'Bloquear una dirección IP';
$lang['accountName'] = 'Nombre de cuenta';
$lang['ipAddress'] = 'Dirección IP';
$lang['banReason'] = 'Motivo del bloqueo';
$lang['expires'] = 'Caduca';
$lang['ban'] = 'Bloquear';
$lang['activeBans'] = 'Bloqueos de cuenta activos';
$lang['expiredBans'] = 'Bloqueos de cuenta caducados';
$lang['bannedAt'] = 'Bloqueada el';
$lang['unbannedAt'] = 'Caduca el';
$lang['bannedBy'] = 'Bloqueada por';
$lang['reason'] = 'Motivo';
$lang['unban'] = 'Desbloquear';
$lang['confirmUnban'] = '¿Realmente quieres desbloquear esta cuenta?';
$lang['noActiveBans'] = 'No hay bloqueos de cuenta activos.';
$lang['noExpiredBans'] = 'No hay bloqueos de cuenta caducados.';
$lang['invalidBan'] = 'Introduce un objetivo, motivo y fecha de caducidad futura válidos.';
$lang['accountMissing'] = 'La cuenta no existe.';
$lang['accountBanned'] = 'La cuenta fue bloqueada.';
$lang['accountUnbanned'] = 'La cuenta fue desbloqueada.';
$lang['ipBanned'] = 'La dirección IP fue bloqueada.';
$lang['ipBansUnsupported'] = 'Este emulador no proporciona una tabla de bloqueos de IP.';
$lang['logTicketAnswered'] = 'Ticket #%d respondido';
$lang['logTicketClosed'] = 'Ticket #%d cerrado';
$lang['logCharacterUnstuck'] = 'Personaje desatascado';
$lang['logCharacterKicked'] = 'Personaje expulsado';
$lang['logAccountBanned'] = 'Cuenta bloqueada';
$lang['logAccountUnbanned'] = 'Cuenta desbloqueada';
$lang['logIpBanned'] = 'Dirección IP bloqueada';
$lang['configAnswerTitle'] = 'Asunto de la respuesta dentro del juego';
$lang['configKickCommand'] = 'Comando de expulsión del emulador';
$lang['configPositionX'] = 'Posición X de desatasco';
$lang['configPositionY'] = 'Posición Y de desatasco';
$lang['configPositionZ'] = 'Posición Z de desatasco';
$lang['configOrientation'] = 'Orientación de desatasco';
$lang['configMap'] = 'Mapa de desatasco';
$lang['configLogLimit'] = 'Límite del registro del panel';
$lang['configTicketListLimit'] = 'Límite de filas de tickets';
$lang['configBanListLimit'] = 'Límite de filas de bloqueos';

$lang['manifestName'] = 'Game Master';

$lang['manifestDescription'] = 'Módulo nativo de FusionGEN para herramientas de Game Master.';

$lang['permissionView'] = 'Permite «Ver» en Moderación.';

$lang['permissionViewTickets'] = 'Permite «Ver tickets» en Moderación.';

$lang['permissionManageTickets'] = 'Permite «Gestionar tickets» en Moderación.';

$lang['permissionViewBans'] = 'Permite «Ver bloqueos» en Moderación.';

$lang['permissionManageBans'] = 'Permite «Gestionar bloqueos» en Moderación.';

return $lang;
