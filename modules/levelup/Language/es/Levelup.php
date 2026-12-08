<?php

declare(strict_types=1);

$lang = [];
$lang['title'] = 'Subir nivel del personaje';
$lang['intro'] = 'Compra un nivel objetivo configurado para uno de tus personajes desconectados.';
$lang['donationPoints'] = 'PD';
$lang['characters'] = 'Tus personajes';
$lang['level'] = 'Nivel';
$lang['zone'] = 'Zona';
$lang['targetLevel'] = 'Nivel objetivo';
$lang['price'] = 'Precio';
$lang['online'] = 'En línea';
$lang['offline'] = 'Desconectado';
$lang['mustBeOffline'] = 'El personaje debe estar desconectado.';
$lang['maximumReached'] = 'No hay un paquete de nivel superior para este personaje.';
$lang['purchase'] = 'Comprar nivel';
$lang['confirm'] = 'Confirmar compra';
$lang['confirmAction'] = '¿Comprar el paquete de nivel seleccionado? No se puede deshacer.';
$lang['cancel'] = 'Cancelar';
$lang['noCharacters'] = 'No hay personajes disponibles.';
$lang['actionFailed'] = 'No se pudo completar la compra del nivel.';
$lang['invalidRequest'] = 'La solicitud caducó o no es válida. Inténtalo de nuevo.';
$lang['busy'] = 'Ya hay otra compra de nivel en curso para este personaje.';
$lang['realmMissing'] = 'El reino seleccionado ya no existe.';
$lang['emulatorUnsupported'] = 'El emulador de este reino no admite el cambio de nivel.';
$lang['accountMissing'] = 'No se encontraron los datos de tu cuenta del CMS.';
$lang['characterMissing'] = 'El personaje seleccionado no pertenece a tu cuenta.';
$lang['characterOnline'] = 'Desconecta el personaje antes de comprar un nivel.';
$lang['invalidPlan'] = 'El paquete seleccionado no está disponible para este reino.';
$lang['levelAlreadyReached'] = 'El personaje ya ha alcanzado este nivel.';
$lang['cannotAfford'] = 'No tienes suficientes puntos de donación.';
$lang['consoleUnavailable'] = 'La consola no pudo aplicar el nivel. Tus puntos fueron reembolsados.';
$lang['commandNotApplied'] = 'El reino no aplicó el nuevo nivel. Tus puntos fueron reembolsados.';
$lang['persistenceFailed'] = 'La compra no se pudo guardar de forma segura. Revisa tus puntos antes de reintentar.';
$lang['completed'] = '%s subió al nivel %s.';
$lang['configLevelPrices'] = 'Precios como pares nivel:PD';
$lang['configExpansionLevelCaps'] = 'Límites como pares expansión:nivel';
$lang['configRequestTtl'] = 'Validez de la solicitud en segundos';
$lang['configLockWait'] = 'Espera del bloqueo de compra en segundos';
$lang['manifestName'] = 'Subir nivel del personaje';
$lang['manifestDescription'] = 'Compra niveles compatibles con el emulador mediante puntos de donación.';
$lang['permissionView'] = 'Ver la página de compra de niveles.';
$lang['permissionUse'] = 'Comprar niveles de personaje.';

return $lang;
