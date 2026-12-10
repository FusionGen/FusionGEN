<?php

$lang = require dirname(__DIR__) . '/en/Vote.php';
$lang['votePanel'] = 'Panel de votación';
$lang['voteNow'] = 'Votar ahora';
$lang['remaining'] = 'restantes';
$lang['votingPoint'] = 'punto de voto';
$lang['votingPoints'] = 'puntos de voto';
$lang['hours'] = 'horas';
$lang['minutes'] = 'minutos';
$lang['alreadyVoted'] = 'Ya has votado en este sitio.';
$lang['invalidSite'] = 'El sitio de votación seleccionado no es válido.';
$lang['invalidUrl'] = 'Introduce una URL HTTPS válida.';
$lang['callbackUnavailable'] = 'La verificación no está disponible para este sitio.';
$lang['unavailable'] = 'La votación no está disponible temporalmente.';
$lang['noSites'] = 'No hay sitios de votación configurados.';
$lang['topsites'] = 'Sitios de votación';
$lang['newTopsite'] = 'Nuevo sitio';
$lang['editTopsite'] = 'Editar sitio';
$lang['back'] = 'Volver a los sitios';
$lang['image'] = 'Imagen';
$lang['name'] = 'Nombre';
$lang['interval'] = 'Intervalo en horas';
$lang['points'] = 'Puntos de voto';
$lang['actions'] = 'Acciones';
$lang['edit'] = 'Editar';
$lang['delete'] = 'Eliminar';
$lang['save'] = 'Guardar';
$lang['voteUrl'] = 'URL de voto';
$lang['voteImage'] = 'URL de imagen';
$lang['callback'] = 'Retorno verificado';
$lang['callbackProvider'] = 'Proveedor';
$lang['callbackEndpoint'] = 'URL de retorno';
$lang['callbackMethod'] = 'Método HTTP';
$lang['callbackUnsupported'] = 'Esta URL no coincide con ningún proveedor de retorno verificado compatible.';
$lang['yes'] = 'Sí';
$lang['no'] = 'No';
$lang['confirmDelete'] = '¿Eliminar este sitio de votación?';
$lang['adminSection'] = 'Votación';
$lang['configIpLock'] = 'Bloquear votos por cuenta e IP';
$lang['configDeleteOldVotes'] = 'Eliminar registros de votos caducados';

$lang['manifestName'] = 'Panel de votación';

$lang['manifestDescription'] = 'Módulo nativo de FusionGEN para Panel de votación.';

$lang['permissionView'] = 'Permite «Ver» en Panel de votación.';

$lang['permissionViewAdmin'] = 'Permite «Ver administración» en Panel de votación.';

$lang['permissionCreate'] = 'Permite «Crear» en Panel de votación.';

$lang['permissionEdit'] = 'Permite «Editar» en Panel de votación.';

$lang['permissionDelete'] = 'Permite «Eliminar» en Panel de votación.';

$lang['autofillFailed'] = 'No se pudieron cargar los datos del sitio de voto. Puedes rellenar los campos manualmente.';

return $lang;
