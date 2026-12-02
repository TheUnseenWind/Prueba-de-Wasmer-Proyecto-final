<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('administrador');
$titulo = 'Inicio';
$seccion = 'inicio';

$indicadores = [
    ['Usuarios registrados', valor('SELECT COUNT(*) FROM usuario'), ''],
    ['Pendientes de rol', valor("SELECT COUNT(*) FROM usuario u JOIN rol r ON r.id = u.rol_id WHERE r.clave = 'pendiente'"), 'ambar'],
    ['Movimientos en bitácora (7 días)', valor('SELECT COUNT(*) FROM bitacora WHERE creado_en >= NOW() - INTERVAL 7 DAY'), 'azul'],
];

require RAIZ . '/includes/plantillas/app_inicio.php';
require RAIZ . '/includes/plantillas/panel_inicio.php';
require RAIZ . '/includes/plantillas/app_fin.php';
