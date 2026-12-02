<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('estudiante');
$titulo = 'Buscar tutorías';
$seccion = 'buscar';

$filtro = [
    'materia'   => entero(get('materia')),
    'modalidad' => in_array(get('modalidad'), ['Presencial', 'Virtual'], true) ? get('modalidad') : '',
    'tutor'     => entero(get('tutor')),
    'fecha'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', get('fecha')) ? get('fecha') : '',
];

// Solo se muestran tutorías futuras, publicadas y de tutores aprobados y activos (CU-5)
$sql = "SELECT t.*, m.nombre AS materia, r.nombre AS recinto, u.nombre, u.apellido,
               (SELECT COUNT(*) FROM solicitud s
                 WHERE s.tutoria_id = t.id AND s.estado IN ('pendiente', 'confirmada')) AS ocupados,
               (SELECT s.estado FROM solicitud s
                 WHERE s.tutoria_id = t.id AND s.estudiante_id = ? AND s.estado IN ('pendiente', 'confirmada') LIMIT 1) AS mi_estado
          FROM tutoria t
          JOIN materia m ON m.id = t.materia_id
          JOIN recinto r ON r.id = t.recinto_id
          JOIN usuario u ON u.id = t.tutor_id
          JOIN tutor tu ON tu.usuario_id = u.id
         WHERE t.estado = 'publicada' AND tu.estado = 'aprobado' AND u.activo = 1
           AND TIMESTAMP(t.fecha, t.hora_inicio) > NOW()";
$parametros = [$yo['id']];

if ($filtro['materia']) {
    $sql .= ' AND t.materia_id = ?';
    $parametros[] = $filtro['materia'];
}
if ($filtro['modalidad']) {
    $sql .= ' AND t.modalidad = ?';
    $parametros[] = $filtro['modalidad'];
}
if ($filtro['tutor']) {
    $sql .= ' AND t.tutor_id = ?';
    $parametros[] = $filtro['tutor'];
}
if ($filtro['fecha']) {
    $sql .= ' AND t.fecha = ?';
    $parametros[] = $filtro['fecha'];
}
$sql .= ' ORDER BY t.fecha, t.hora_inicio';

$tutorias = filas($sql, $parametros);

$materias = consulta('SELECT id, nombre FROM materia WHERE activa = 1 ORDER BY nombre')->fetchAll(PDO::FETCH_KEY_PAIR);
$tutores = consulta(
    "SELECT u.id, CONCAT(u.nombre, ' ', u.apellido) FROM usuario u JOIN tutor t ON t.usuario_id = u.id
      WHERE t.estado = 'aprobado' AND u.activo = 1 ORDER BY u.nombre"
)->fetchAll(PDO::FETCH_KEY_PAIR);

$hay_filtros = array_filter($filtro);
require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<form class="tarjeta filtros" method="get" data-autoenviar role="search" aria-label="Filtrar tutorías">
    <div class="campo">
        <label for="materia">Asignatura</label>
        <select id="materia" name="materia"><?= opciones($materias, $filtro['materia'], 'Todas las asignaturas') ?></select>
    </div>
    <div class="campo">
        <label for="modalidad">Modalidad</label>
        <select id="modalidad" name="modalidad"><?= opciones(['Presencial' => 'Presencial', 'Virtual' => 'Virtual'], $filtro['modalidad'], 'Todas') ?></select>
    </div>
    <div class="campo">
        <label for="tutor">Tutor</label>
        <select id="tutor" name="tutor"><?= opciones($tutores, $filtro['tutor'], 'Todos') ?></select>
    </div>
    <div class="campo">
        <label for="fecha">Fecha</label>
        <input type="date" id="fecha" name="fecha" min="<?= date('Y-m-d') ?>" value="<?= e($filtro['fecha']) ?>">
    </div>
    <noscript><button type="submit" class="boton">Filtrar</button></noscript>
</form>

<div class="filtros-pie">
    <p role="status" class="sin-margen"><?= count($tutorias) ?> <?= count($tutorias) === 1 ? 'tutoría encontrada' : 'tutorías encontradas' ?></p>
    <?php if ($hay_filtros): ?><a href="<?= url('estudiante/buscar.php') ?>">Limpiar filtros</a><?php endif; ?>
</div>

<?php if ($tutorias): ?>
<ul class="rejilla rejilla-3 lista-sin-estilo">
    <?php foreach ($tutorias as $t):
        $libres = max(0, $t['cupo'] - $t['ocupados']); ?>
    <li class="tarjeta tutoria-tarjeta">
        <div class="fila-entre">
            <span class="insignia insignia-modalidad"><?= e($t['modalidad']) ?></span>
            <span class="<?= $libres ? 'cupos-libres' : 'cupos-agotados' ?>"><?= $libres ?> de <?= $t['cupo'] ?> <?= $libres === 1 ? 'cupo libre' : 'cupos libres' ?></span>
        </div>
        <h3><?= e($t['materia']) ?></h3>
        <p class="fila-datos"><i class="ph ph-user" aria-hidden="true"></i><span class="visualmente-oculto">Tutor:</span> <?= e(nombre_completo($t)) ?></p>
        <p class="fila-datos"><i class="ph ph-calendar" aria-hidden="true"></i><span class="visualmente-oculto">Horario:</span> <?= e(horario($t)) ?></p>
        <p class="fila-datos"><i class="ph ph-map-pin" aria-hidden="true"></i><span class="visualmente-oculto">Lugar:</span> <?= e($t['recinto']) ?></p>
        <div class="pie">
            <?php if ($t['mi_estado']): ?>
            <span class="estado-cupo">Ya la solicitaste (<?= e(mb_strtolower(ESTADOS[$t['mi_estado']][0])) ?>)</span>
            <?php elseif (!$libres): ?>
            <span class="estado-cupo">Sin cupos</span>
            <?php else: ?>
            <a class="boton boton-claro boton-bloque" href="<?= url('estudiante/tutoria.php?id=' . $t['id']) ?>">Ver detalle y solicitar<span class="visualmente-oculto">: <?= e($t['materia']) ?>, <?= e(fecha_corta($t['fecha'])) ?></span></a>
            <?php endif; ?>
        </div>
    </li>
    <?php endforeach; ?>
</ul>
<?php else: ?>
<div class="tarjeta vacio">
    <p>No hay tutorías que coincidan con los filtros.</p>
    <?php if ($hay_filtros): ?><p><a href="<?= url('estudiante/buscar.php') ?>">Ver todas las tutorías disponibles</a></p><?php endif; ?>
</div>
<?php endif; ?>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
