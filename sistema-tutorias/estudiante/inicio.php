<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('estudiante');
$titulo = 'Inicio';
$seccion = 'inicio';

$conteo = consulta('SELECT estado, COUNT(*) FROM solicitud WHERE estudiante_id = ? GROUP BY estado', [$yo['id']])
    ->fetchAll(PDO::FETCH_KEY_PAIR);

$indicadores = [
    ['Solicitudes pendientes', $conteo['pendiente'] ?? 0, 'ambar'],
    ['Tutorías confirmadas', $conteo['confirmada'] ?? 0, 'verde'],
    ['Tutorías realizadas', $conteo['realizada'] ?? 0, 'azul'],
];

require RAIZ . '/includes/plantillas/app_inicio.php';
require RAIZ . '/includes/plantillas/panel_inicio.php';
require RAIZ . '/includes/plantillas/app_fin.php';
