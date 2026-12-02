<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('estudiante');
$titulo = 'Historial';
$seccion = 'historial';

// Valorar una tutoría realizada (1 a 5 estrellas y comentario opcional)
if (es_post()) {
    verificar_csrf();
    $nota = entero(entrada('valoracion'));
    $s = fila(
        "SELECT s.*, m.nombre AS materia FROM solicitud s JOIN tutoria t ON t.id = s.tutoria_id JOIN materia m ON m.id = t.materia_id
          WHERE s.id = ? AND s.estudiante_id = ?",
        [entero(entrada('id')), $yo['id']]
    );

    if (!$s || $s['estado'] !== 'realizada') {
        avisar('error', 'Solo se pueden valorar tutorías realizadas.');
    } elseif ($s['valoracion']) {
        avisar('error', 'Esa tutoría ya tiene tu valoración.');
    } elseif ($nota < 1 || $nota > 5) {
        avisar('error', 'Elige de 1 a 5 estrellas.');
    } else {
        consulta('UPDATE solicitud SET valoracion = ?, comentario = ? WHERE id = ?', [$nota, entrada('comentario') ?: null, $s['id']]);
        notificar($s['tutor_id'], nombre_completo($yo) . " valoró tu tutoría de {$s['materia']} con {$nota} estrella(s).");
        avisar('exito', '¡Gracias por tu valoración!');
    }
    recargar();
}

$historial = filas(
    "SELECT s.*, t.fecha, t.hora_inicio, t.hora_fin, m.nombre AS materia, u.nombre, u.apellido
       FROM solicitud s
       JOIN tutoria t ON t.id = s.tutoria_id
       JOIN materia m ON m.id = t.materia_id
       JOIN usuario u ON u.id = s.tutor_id
      WHERE s.estudiante_id = ? AND s.estado IN ('realizada', 'cancelada')
      ORDER BY t.fecha DESC, t.hora_inicio DESC",
    [$yo['id']]
);

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<div class="cabecera-seccion"><h2>Tutorías realizadas y canceladas</h2></div>

<div class="tabla-contenedor" role="region" aria-labelledby="cap-historial" tabindex="0">
    <table class="tabla-ancha">
        <caption id="cap-historial" class="visualmente-oculto">Historial de tutorías</caption>
        <thead>
            <tr>
                <th scope="col">Materia</th>
                <th scope="col">Tutor</th>
                <th scope="col">Fecha</th>
                <th scope="col">Resultado</th>
                <th scope="col">Tema visto</th>
                <th scope="col" class="derecha">Valoración</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($historial as $s): ?>
            <tr>
                <th scope="row" class="celda-principal"><?= e($s['materia']) ?></th>
                <td><?= e(nombre_completo($s)) ?></td>
                <td><?= e(fecha_corta($s['fecha'])) ?></td>
                <td>
                    <?= insignia($s['estado']) ?>
                    <?php if ($s['asistencia']): ?><span class="celda-secundaria"><?= $s['asistencia'] === 'asistio' ? 'Asististe' : 'No asististe' ?></span><?php endif; ?>
                </td>
                <td><?= e($s['tema'] ?: '—') ?></td>
                <td class="derecha">
                    <?php if ($s['estado'] !== 'realizada'): ?>
                    <span class="texto-suave">—</span>
                    <?php elseif ($s['valoracion']): ?>
                    <?= estrellas((int) $s['valoracion']) ?>
                    <?php else: ?>
                    <button type="button" class="enlace" data-dialogo="dlg-valorar"
                            data-datos='<?= e(json_encode(['id' => $s['id'], 'resumen' => $s['materia'] . ' con ' . nombre_completo($s)])) ?>'>
                        Valorar<span class="visualmente-oculto"> la tutoría de <?= e($s['materia']) ?></span>
                    </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$historial): ?>
            <tr><td colspan="6" class="vacio">Todavía no hay registros en tu historial.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<dialog id="dlg-valorar" aria-labelledby="dlg-valorar-titulo">
    <form method="post" data-validar>
        <div class="dialogo-cabecera">
            <h2 id="dlg-valorar-titulo">Valorar tutoría</h2>
            <button type="button" class="boton-icono" data-cerrar-dialogo><i class="ph ph-x" aria-hidden="true"></i><span class="visualmente-oculto">Cerrar</span></button>
        </div>
        <div class="dialogo-cuerpo formulario">
            <?= campo_csrf() ?>
            <input type="hidden" name="id">
            <p data-llenar="resumen"></p>
            <fieldset class="campo">
                <legend>¿Cómo te fue? (1 a 5 estrellas)</legend>
                <div class="calificacion">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                    <input type="radio" id="estrella-<?= $i ?>" name="valoracion" value="<?= $i ?>" required>
                    <label for="estrella-<?= $i ?>" title="<?= $i ?> de 5">★<span class="visualmente-oculto"><?= $i ?> de 5 estrellas</span></label>
                    <?php endfor; ?>
                </div>
            </fieldset>
            <div class="campo">
                <label for="comentario">Comentario (opcional)</label>
                <textarea id="comentario" name="comentario" maxlength="255" rows="2"></textarea>
            </div>
        </div>
        <div class="dialogo-pie">
            <button type="button" class="boton boton-claro" data-cerrar-dialogo>Cancelar</button>
            <button type="submit" class="boton">Enviar valoración</button>
        </div>
    </form>
</dialog>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
