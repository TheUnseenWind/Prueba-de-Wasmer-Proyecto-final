<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('coordinador');
$titulo = 'Inicio';
$seccion = 'inicio';

$indicadores = [
    ['Reservas activas', valor("SELECT COUNT(*) FROM solicitud WHERE estado IN ('pendiente', 'confirmada')"), ''],
    ['Tutores activos', valor("SELECT COUNT(*) FROM tutor t JOIN usuario u ON u.id = t.usuario_id WHERE t.estado = 'aprobado' AND u.activo = 1"), 'verde'],
    ['Impedimentos por resolver', valor("SELECT COUNT(*) FROM solicitud WHERE estado = 'confirmada' AND impedimento IS NOT NULL"), 'rojo'],
];

require RAIZ . '/includes/plantillas/app_inicio.php';
require RAIZ . '/includes/plantillas/panel_inicio.php';
require RAIZ . '/includes/plantillas/app_fin.php';
