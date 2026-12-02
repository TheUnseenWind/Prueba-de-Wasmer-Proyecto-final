<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('estudiante');
$titulo = 'Mis solicitudes';
$seccion = 'solicitudes';
$plazo = parametro('plazo_cancelacion');

// ---------------------------------------------------------------
// Flujo de cancelación (CU-8): plazo → liberar cupo → avisar al tutor
// ---------------------------------------------------------------
if (es_post()) {
    verificar_csrf();
    $s = fila(
        "SELECT s.*, t.fecha, t.hora_inicio, t.hora_fin, m.nombre AS materia
           FROM solicitud s JOIN tutoria t ON t.id = s.tutoria_id JOIN materia m ON m.id = t.materia_id
          WHERE s.id = ? AND s.estudiante_id = ?",
        [entero(entrada('id')), $yo['id']]
    );

    if (!$s) {
        avisar('error', 'No encontramos esa solicitud.');
    } elseif (!in_array($s['estado'], ['pendiente', 'confirmada'], true)) {
        avisar('error', 'Esa solicitud ya fue ' . ESTADOS[$s['estado']][0] . ' y no se puede cancelar.');
    } elseif (horas_hasta($s['fecha'], $s['hora_inicio']) < $plazo) {
        $faltan = max(0, (int) floor(horas_hasta($s['fecha'], $s['hora_inicio'])));
        avisar('error', "La sesión empieza en menos de {$plazo} horas (faltan {$faltan} h). Ya no se puede cancelar desde la plataforma; escríbele al tutor.");
    } else {
        consulta("UPDATE solicitud SET estado = 'cancelada', motivo = ? WHERE id = ?", [entrada('motivo') ?: 'Cancelada por el estudiante', $s['id']]);
        notificar($s['tutor_id'], nombre_completo($yo) . ' canceló su tutoría de ' . $s['materia'] . ' (' . horario($s) . '). El cupo quedó libre.');
        registrar_bitacora('Canceló la tutoría de ' . $s['materia'] . ' (' . $s['fecha'] . ' ' . substr($s['hora_inicio'], 0, 5) . ')');
        avisar('exito', 'Tutoría cancelada. El cupo quedó libre y se avisó al tutor.');
    }
    recargar();
}

$solicitudes = filas(
    "SELECT s.*, t.fecha, t.hora_inicio, t.hora_fin, t.modalidad, m.nombre AS materia, r.nombre AS recinto, u.nombre, u.apellido
       FROM solicitud s
       JOIN tutoria t ON t.id = s.tutoria_id
       JOIN materia m ON m.id = t.materia_id
       JOIN recinto r ON r.id = t.recinto_id
       JOIN usuario u ON u.id = s.tutor_id
      WHERE s.estudiante_id = ? AND s.estado IN ('pendiente', 'confirmada', 'rechazada')
      ORDER BY FIELD(s.estado, 'confirmada', 'pendiente', 'rechazada'), t.fecha, t.hora_inicio",
    [$yo['id']]
);

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<div class="cabecera-seccion">
    <h2>Solicitudes activas y rechazadas</h2>
    <a class="boton" href="<?= url('estudiante/buscar.php') ?>"><i class="ph ph-magnifying-glass" aria-hidden="true"></i>Buscar tutorías</a>
</div>

<div class="tabla-contenedor" role="region" aria-labelledby="cap-solicitudes" tabindex="0">
    <table class="tabla-ancha">
        <caption id="cap-solicitudes" class="visualmente-oculto">Mis solicitudes de tutoría</caption>
        <thead>
            <tr>
                <th scope="col">Materia</th>
                <th scope="col">Tutor</th>
                <th scope="col">Horario</th>
                <th scope="col">Estado</th>
                <th scope="col" class="derecha">Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($solicitudes as $s): ?>
            <tr>
                <th scope="row" class="celda-principal"><?= e($s['materia']) ?><span class="celda-secundaria"><?= e($s['recinto']) ?></span></th>
                <td><?= e(nombre_completo($s)) ?></td>
                <td><?= e(horario($s)) ?></td>
                <td><?= insignia($s['estado']) ?></td>
                <td class="derecha">
                    <?php if ($s['estado'] === 'rechazada'): ?>
                    <span class="texto-suave texto-pequeno">Motivo: <?= e($s['motivo'] ?: '—') ?></span>
                    <?php else: ?>
                    <button type="button" class="enlace enlace-peligro" data-dialogo="dlg-cancelar"
                            data-datos='<?= e(json_encode(['id' => $s['id'], 'resumen' => $s['materia'] . ' · ' . horario($s)])) ?>'>
                        Cancelar<span class="visualmente-oculto"> la tutoría de <?= e($s['materia']) ?></span>
                    </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$solicitudes): ?>
            <tr><td colspan="5" class="vacio">No tienes solicitudes activas. <a href="<?= url('estudiante/buscar.php') ?>">Busca una tutoría</a>.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<p class="nota">Puedes cancelar hasta <?= $plazo ?> horas antes de la sesión. Las tutorías realizadas y canceladas están en tu <a href="<?= url('estudiante/historial.php') ?>">historial</a>.</p>

<dialog id="dlg-cancelar" aria-labelledby="dlg-cancelar-titulo">
    <form method="post">
        <div class="dialogo-cabecera">
            <h2 id="dlg-cancelar-titulo">Cancelar tutoría</h2>
            <button type="button" class="boton-icono" data-cerrar-dialogo><i class="ph ph-x" aria-hidden="true"></i><span class="visualmente-oculto">Cerrar</span></button>
        </div>
        <div class="dialogo-cuerpo">
            <?= campo_csrf() ?>
            <input type="hidden" name="id">
            <p>¿Seguro que quieres cancelar <strong data-llenar="resumen"></strong>? Se liberará el cupo y se avisará al tutor.</p>
            <div class="campo">
                <label for="motivo-cancelar">Motivo (opcional)</label>
                <input type="text" id="motivo-cancelar" name="motivo" maxlength="255" placeholder="Ej.: Se me cruzó con un laboratorio">
            </div>
        </div>
        <div class="dialogo-pie">
            <button type="button" class="boton boton-claro" data-cerrar-dialogo>Volver</button>
            <button type="submit" class="boton boton-peligro">Sí, cancelar</button>
        </div>
    </form>
</dialog>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
