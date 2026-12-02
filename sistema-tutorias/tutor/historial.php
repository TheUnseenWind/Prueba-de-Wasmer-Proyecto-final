<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('tutor');
$titulo = 'Historial';
$seccion = 'historial';

$historial = filas(
    "SELECT s.*, t.fecha, t.hora_inicio, m.nombre AS materia, u.nombre, u.apellido
       FROM solicitud s
       JOIN tutoria t ON t.id = s.tutoria_id
       JOIN materia m ON m.id = t.materia_id
       JOIN usuario u ON u.id = s.estudiante_id
      WHERE s.tutor_id = ? AND s.estado IN ('realizada', 'rechazada', 'cancelada')
      ORDER BY t.fecha DESC, t.hora_inicio DESC",
    [$yo['id']]
);

$resumen = fila(
    "SELECT SUM(estado = 'realizada') AS realizadas, SUM(estado = 'rechazada') AS rechazadas, ROUND(AVG(valoracion), 1) AS promedio
       FROM solicitud WHERE tutor_id = ?",
    [$yo['id']]
);

$indicadores = [
    ['Sesiones realizadas', (int) $resumen['realizadas'], 'azul'],
    ['Valoración promedio', $resumen['promedio'] ? $resumen['promedio'] . ' / 5' : '—', 'ambar'],
    ['Solicitudes rechazadas', (int) $resumen['rechazadas'], 'rojo'],
];

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<dl class="indicadores">
    <?php foreach ($indicadores as [$texto, $numero, $color]): ?>
    <div class="indicador <?= $color ?>"><dt><?= e($texto) ?></dt><dd><?= e($numero) ?></dd></div>
    <?php endforeach; ?>
</dl>

<div class="tabla-contenedor" role="region" aria-labelledby="cap-historial" tabindex="0">
    <table class="tabla-ancha">
        <caption id="cap-historial">Sesiones anteriores</caption>
        <thead>
            <tr>
                <th scope="col">Fecha</th>
                <th scope="col">Estudiante</th>
                <th scope="col">Materia</th>
                <th scope="col">Estado</th>
                <th scope="col">Tema o motivo</th>
                <th scope="col" class="derecha">Valoración</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($historial as $s): ?>
            <tr>
                <td><?= e(fecha_corta($s['fecha'])) ?></td>
                <th scope="row"><?= e(nombre_completo($s)) ?></th>
                <td><?= e($s['materia']) ?></td>
                <td>
                    <?= insignia($s['estado']) ?>
                    <?php if ($s['asistencia']): ?><span class="celda-secundaria"><?= $s['asistencia'] === 'asistio' ? 'Asistió' : 'No asistió' ?></span><?php endif; ?>
                </td>
                <td><?= e($s['tema'] ?: ($s['motivo'] ?: '—')) ?></td>
                <td class="derecha"><?= estrellas($s['valoracion'] ? (int) $s['valoracion'] : null) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$historial): ?>
            <tr><td colspan="6" class="vacio">Aún no tienes sesiones en tu historial.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
