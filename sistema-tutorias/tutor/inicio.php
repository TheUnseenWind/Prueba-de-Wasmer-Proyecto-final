<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('tutor');
$titulo = 'Inicio';
$seccion = 'inicio';

$conteo = consulta('SELECT estado, COUNT(*) FROM solicitud WHERE tutor_id = ? GROUP BY estado', [$yo['id']])
    ->fetchAll(PDO::FETCH_KEY_PAIR);

$indicadores = [
    ['Solicitudes por revisar', $conteo['pendiente'] ?? 0, 'ambar'],
    ['Sesiones en agenda', $conteo['confirmada'] ?? 0, 'verde'],
    ['Sesiones realizadas', $conteo['realizada'] ?? 0, 'azul'],
];

require RAIZ . '/includes/plantillas/app_inicio.php';
require RAIZ . '/includes/plantillas/panel_inicio.php';
require RAIZ . '/includes/plantillas/app_fin.php';
