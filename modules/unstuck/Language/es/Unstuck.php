<?php

declare(strict_types=1);

$lang = [];
$lang['title'] = 'Desatascar personaje';
$lang['intro'] = 'Mueve de forma segura un personaje desconectado a su hogar.';
$lang['votePoints'] = 'PV';
$lang['characters'] = 'Tus personajes';
$lang['level'] = 'Nivel';
$lang['zone'] = 'Zona';
$lang['online'] = 'En línea';
$lang['offline'] = 'Desconectado';
$lang['mustBeOffline'] = 'El personaje debe estar desconectado.';
$lang['takeMeHome'] = 'Llévame a casa';
$lang['freeService'] = 'Este servicio es gratuito.';
$lang['serviceCost'] = 'Coste del servicio';
$lang['confirm'] = 'Desatascar';
$lang['confirmAction'] = '¿Mover este personaje a su hogar?';
$lang['cancel'] = 'Cancelar';
$lang['noCharacters'] = 'No hay personajes disponibles.';
$lang['actionFailed'] = 'No se pudo completar la solicitud.';
$lang['invalidRequest'] = 'La solicitud caducó o no es válida. Inténtalo de nuevo.';
$lang['realmMissing'] = 'El reino seleccionado ya no existe.';
$lang['emulatorUnsupported'] = 'El emulador de este reino no admite el servicio.';
$lang['accountMissing'] = 'No se encontraron los datos de tu cuenta del CMS.';
$lang['characterMissing'] = 'El personaje seleccionado no pertenece a tu cuenta.';
$lang['characterOnline'] = 'Desconecta el personaje antes de usar el servicio.';
$lang['homeLocationMissing'] = 'El personaje no tiene una ubicación de hogar válida para este emulador.';
$lang['cannotAfford'] = 'No tienes suficientes puntos de voto.';
$lang['persistenceFailed'] = 'El personaje no se pudo mover de forma segura. No se descontaron puntos.';
$lang['revivedAndMovedHome'] = '%s fue revivido y enviado a casa.';
$lang['movedHome'] = '%s fue enviado a casa. No se realizó la resurrección.';
$lang['configPriceVotePoints'] = 'Precio en puntos de voto';
$lang['configRequestTtl'] = 'Validez de la solicitud en segundos';
$lang['configAttemptRevive'] = 'Intentar revivir mediante la consola del reino';
$lang['configReviveCommand'] = 'Comando de resurrección del reino';
$lang['configHomeOrientation'] = 'Orientación en el hogar';
$lang['manifestName'] = 'Desatascar personaje';
$lang['manifestDescription'] = 'Devuelve personajes desconectados a ubicaciones de hogar específicas del emulador.';
$lang['permissionView'] = 'Ver la página para desatascar personajes.';
$lang['permissionUse'] = 'Usar el servicio para desatascar personajes.';

return $lang;
