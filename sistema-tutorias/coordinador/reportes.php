<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('coordinador');
$titulo = 'Reportes';
$seccion = 'reportes';

// ---------------------------------------------------------------
// Flujo 3 (CU-11): filtros → validar → calcular → mostrar o exportar
// ---------------------------------------------------------------
$es_fecha = fn ($f) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $f);
$filtro = [
    'desde'   => $es_fecha(get('desde')) ? get('desde') : date('Y-m-d', strtotime('-30 days')),
    'hasta'   => $es_fecha(get('hasta')) ? get('hasta') : date('Y-m-d', strtotime('+30 days')),
    'materia' => entero(get('materia')),
    'tutor'   => entero(get('tutor')),
];
$error_filtro = $filtro['desde'] > $filtro['hasta'] ? 'La fecha «desde» no puede ser posterior a «hasta».' : '';

$condicion = 't.fecha BETWEEN ? AND ?';
$parametros = [$filtro['desde'], $filtro['hasta']];
if ($filtro['materia']) {
    $condicion .= ' AND t.materia_id = ?';
    $parametros[] = $filtro['materia'];
}
if ($filtro['tutor']) {
    $condicion .= ' AND s.tutor_id = ?';
    $parametros[] = $filtro['tutor'];
}

$registros = $error_filtro ? [] : filas(
    "SELECT s.*, t.fecha, t.hora_inicio, m.nombre AS materia,
            CONCAT(tu.nombre, ' ', tu.apellido) AS tutor, CONCAT(es.nombre, ' ', es.apellido) AS estudiante
       FROM solicitud s
       JOIN tutoria t ON t.id = s.tutoria_id
       JOIN materia m ON m.id = t.materia_id
       JOIN usuario tu ON tu.id = s.tutor_id
       JOIN usuario es ON es.id = s.estudiante_id
      WHERE $condicion
      ORDER BY t.fecha, t.hora_inicio",
    $parametros
);

// Exportación a CSV (separado por punto y coma para que Excel en español lo abra bien)
if (get('formato') === 'csv' && !$error_filtro) {
    registrar_bitacora("Exportó un reporte de tutorías ({$filtro['desde']} a {$filtro['hasta']})");
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"reporte_tutorias_{$filtro['desde']}_a_{$filtro['hasta']}.csv\"");
    $salida = fopen('php://output', 'w');
    fwrite($salida, "\xEF\xBB\xBF");
    fputcsv($salida, ['Fecha', 'Hora', 'Asignatura', 'Tutor', 'Estudiante', 'Estado', 'Asistencia', 'Valoración'], ';', '"', '');
    foreach ($registros as $r) {
        fputcsv($salida, [
            $r['fecha'], substr($r['hora_inicio'], 0, 5), $r['materia'], $r['tutor'], $r['estudiante'],
            ESTADOS[$r['estado']][0], $r['asistencia'] === 'asistio' ? 'Asistió' : ($r['asistencia'] ? 'No asistió' : ''), $r['valoracion'] ?? '',
        ], ';', '"', '');
    }
    fclose($salida);
    exit;
}

$realizadas = array_filter($registros, fn ($r) => $r['estado'] === 'realizada');
$asistieron = array_filter($realizadas, fn ($r) => $r['asistencia'] === 'asistio');
$valoradas = array_filter($realizadas, fn ($r) => $r['valoracion']);
$tasa = $realizadas ? round(100 * count($asistieron) / count($realizadas)) . ' %' : '—';
$promedio = $valoradas ? number_format(array_sum(array_column($valoradas, 'valoracion')) / count($valoradas), 1) : '—';

$por_materia = array_count_values(array_column($registros, 'materia'));
arsort($por_materia);
$maximo = $por_materia ? max($por_materia) : 1;

$por_tutor = [];
foreach ($registros as $r) {
    $por_tutor[$r['tutor']] ??= ['total' => 0, 'realizadas' => 0, 'rechazadas' => 0];
    $por_tutor[$r['tutor']]['total']++;
    if ($r['estado'] === 'realizada') $por_tutor[$r['tutor']]['realizadas']++;
    if ($r['estado'] === 'rechazada') $por_tutor[$r['tutor']]['rechazadas']++;
}

$materias = consulta('SELECT id, nombre FROM materia ORDER BY nombre')->fetchAll(PDO::FETCH_KEY_PAIR);
$tutores = consulta("SELECT u.id, CONCAT(u.nombre, ' ', u.apellido) FROM usuario u JOIN tutor t ON t.usuario_id = u.id ORDER BY u.nombre")->fetchAll(PDO::FETCH_KEY_PAIR);

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<form class="tarjeta filtros no-imprimir" method="get" aria-label="Filtros del reporte">
    <div class="campo">
        <label for="desde">Desde</label>
        <input type="date" id="desde" name="desde" required value="<?= e($filtro['desde']) ?>"<?= $error_filtro ? ' aria-invalid="true" aria-describedby="error-filtro"' : '' ?>>
    </div>
    <div class="campo">
        <label for="hasta">Hasta</label>
        <input type="date" id="hasta" name="hasta" required value="<?= e($filtro['hasta']) ?>">
    </div>
    <div class="campo">
        <label for="materia">Asignatura</label>
        <select id="materia" name="materia"><?= opciones($materias, $filtro['materia'], 'Todas') ?></select>
    </div>
    <div class="campo">
        <label for="tutor">Tutor</label>
        <select id="tutor" name="tutor"><?= opciones($tutores, $filtro['tutor'], 'Todos') ?></select>
    </div>
    <div class="acciones">
        <button type="submit" class="boton"><i class="ph ph-chart-bar" aria-hidden="true"></i>Generar reporte</button>
        <?php if (!$error_filtro && $registros): ?>
        <a class="boton boton-claro" href="?<?= e(http_build_query($filtro + ['formato' => 'csv'])) ?>"><i class="ph ph-download-simple" aria-hidden="true"></i>Exportar CSV</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($error_filtro): ?>
<div class="aviso aviso-error" role="alert" id="error-filtro"><i class="ph ph-warning-circle" aria-hidden="true"></i><p><?= e($error_filtro) ?></p></div>
<?php elseif (!$registros): ?>
<div class="tarjeta vacio">No hay información para los filtros seleccionados. Prueba con un rango de fechas más amplio.</div>
<?php else: ?>
<h2 class="h3">Periodo del <?= e(fecha_corta($filtro['desde'])) ?> al <?= e(fecha_corta($filtro['hasta'])) ?></h2>
<dl class="indicadores cuatro">
    <div class="indicador"><dt>Solicitudes en el periodo</dt><dd><?= count($registros) ?></dd></div>
    <div class="indicador azul"><dt>Tutorías realizadas</dt><dd><?= count($realizadas) ?></dd></div>
    <div class="indicador verde"><dt>Tasa de asistencia</dt><dd><?= $tasa ?></dd></div>
    <div class="indicador ambar"><dt>Valoración promedio</dt><dd><?= $promedio ?></dd></div>
</dl>

<div class="rejilla rejilla-2">
    <section class="tarjeta" aria-labelledby="titulo-materias">
        <h2 id="titulo-materias" class="h3">Materias más demandadas</h2>
        <ul class="barras">
            <?php foreach ($por_materia as $materia => $n): ?>
            <li>
                <div class="barra-etiqueta"><span><?= e($materia) ?></span><span><?= $n ?> solicitud<?= $n === 1 ? '' : 'es' ?></span></div>
                <div class="barra" aria-hidden="true"><span style="width: <?= round(100 * $n / $maximo) ?>%"></span></div>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <div class="tabla-contenedor" role="region" aria-labelledby="cap-tutores" tabindex="0">
        <table>
            <caption id="cap-tutores">Resumen por tutor</caption>
            <thead><tr><th scope="col">Tutor</th><th scope="col" class="derecha">Solicitudes</th><th scope="col" class="derecha">Realizadas</th><th scope="col" class="derecha">Rechazadas</th></tr></thead>
            <tbody>
                <?php foreach ($por_tutor as $tutor => $v): ?>
                <tr><th scope="row"><?= e($tutor) ?></th><td class="derecha"><?= $v['total'] ?></td><td class="derecha"><?= $v['realizadas'] ?></td><td class="derecha"><?= $v['rechazadas'] ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
