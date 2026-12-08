<?php

$lang = [];
$lang['title'] = 'Donar';
$lang['intro'] = 'Apoya al servidor y recibe puntos de donación.';
$lang['points'] = 'puntos de donación';
$lang['pay'] = 'Pagar con {0}';
$lang['noMethods'] = 'Actualmente no hay ningún método de pago disponible.';
$lang['success'] = 'Gracias por apoyar nuestro servidor. Tus puntos de donación han sido acreditados.';
$lang['pending'] = 'Tu pago está siendo verificado. Los puntos se acreditarán cuando el proveedor confirme el pago.';
$lang['cancelled'] = 'El pago fue cancelado. No se acreditaron puntos.';
$lang['error'] = 'No se pudo completar el pago. Ningún pago sin verificar se acreditará automáticamente.';
$lang['processing'] = 'Abriendo {0}…';
$lang['checkoutFailed'] = 'No se pudo iniciar el pago. Inténtalo de nuevo más tarde.';
$lang['rateLimited'] = 'Se iniciaron demasiados intentos de pago. Espera un momento.';
$lang['invalidPackage'] = 'El paquete de donación seleccionado no es válido.';
$lang['authenticationRequired'] = 'Inicia sesión antes de donar.';
$lang['checkoutDescription'] = 'Compra de {0} puntos de donación';
$lang['adminTitle'] = 'Transacciones de donaciones';
$lang['transactionsTitle'] = 'Transacciones';
$lang['packagesTitle'] = 'Paquetes de donación';
$lang['search'] = 'Buscar';
$lang['searchPlaceholder'] = 'ID de cuenta, correo, pedido, transacción o referencia';
$lang['date'] = 'Fecha';
$lang['account'] = 'Cuenta';
$lang['gateway'] = 'Pasarela';
$lang['amount'] = 'Importe';
$lang['price'] = 'Precio';
$lang['orderId'] = 'ID del pedido';
$lang['transactionId'] = 'ID de transacción';
$lang['payerEmail'] = 'Correo del pagador';
$lang['statusLabel'] = 'Estado';
$lang['actions'] = 'Acciones';
$lang['completeManually'] = 'Completar manualmente';
$lang['confirmManualCompletion'] = 'Confirmo este crédito sin verificar';
$lang['noTransactions'] = 'No se encontraron transacciones de donaciones.';
$lang['noPackages'] = 'No se encontraron paquetes de donación.';
$lang['previous'] = 'Anterior';
$lang['next'] = 'Siguiente';
$lang['addPackage'] = 'Añadir paquete';
$lang['editPackage'] = 'Editar paquete';
$lang['backToPackages'] = 'Volver a los paquetes';
$lang['save'] = 'Guardar';
$lang['delete'] = 'Eliminar';
$lang['confirmDeletePackage'] = 'Confirmar eliminación';
$lang['invalidSearch'] = 'La búsqueda de donaciones no es válida.';
$lang['packageCreated'] = 'El paquete de donación fue creado.';
$lang['packageUpdated'] = 'El paquete de donación fue actualizado.';
$lang['packageDeleted'] = 'El paquete de donación fue eliminado.';
$lang['packageNotFound'] = 'El paquete de donación no existe.';
$lang['invalidDeletion'] = 'La solicitud de eliminación del paquete no es válida.';
$lang['invalidManualCompletion'] = 'La solicitud de finalización manual no es válida.';
$lang['manualCompletionFailed'] = 'No se pudo completar manualmente la donación.';
$lang['transactionNotFound'] = 'La transacción de donación no existe.';
$lang['transactionCompleted'] = 'La donación fue completada y sus puntos fueron acreditados.';
$lang['status'] = [
    'pending' => 'Pendiente',
    'confirmed' => 'Confirmada',
    'cancelled' => 'Cancelada',
    'failed' => 'Fallida',
];
$lang['adminSection'] = 'Donaciones';
$lang['adminTransactions'] = 'Transacciones de donaciones';
$lang['adminPackages'] = 'Paquetes de donación';
$lang['configDefaultGateway'] = 'Pasarela de pago predeterminada';
$lang['configDefaultGatewayHelp'] = 'Los módulos de pasarela de donaciones activados aparecen aquí automáticamente.';
$lang['configAdminPageSize'] = 'Transacciones por página de administración';
$lang['configPayPalEnabled'] = 'Activar PayPal';
$lang['configPayPalMode'] = 'Modo de PayPal';
$lang['configPayPalModeHelp'] = 'El entorno de pruebas usa pagos de prueba; el modo real procesa pagos reales.';
$lang['configPayPalModeSandbox'] = 'Entorno de pruebas';
$lang['configPayPalModeLive'] = 'Real';
$lang['configCurrency'] = 'Moneda de PayPal';
$lang['configCurrencySign'] = 'Símbolo de moneda';

$lang['manifestName'] = 'Donaciones';

$lang['manifestDescription'] = 'Módulo nativo de FusionGEN para Donaciones.';

$lang['permissionView'] = 'Permite «Ver» en Donaciones.';

$lang['permissionViewAdmin'] = 'Permite «Ver administración» en Donaciones.';

$lang['permissionManagePackages'] = 'Permite «Gestionar paquetes» en Donaciones.';

$lang['permissionCompleteManually'] = 'Permite «Completar manualmente» en Donaciones.';

return $lang;
