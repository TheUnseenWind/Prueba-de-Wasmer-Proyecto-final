<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('tutor');
$titulo = 'Solicitudes';
$seccion = 'solicitudes';

// ---------------------------------------------------------------
// Flujo 2 (CU-9): aceptar o rechazar una solicitud
// ---------------------------------------------------------------
if (es_post()) {
    verificar_csrf();
    $s = fila(
        "SELECT s.*, t.fecha, t.hora_inicio, t.hora_fin, m.nombre AS materia
           FROM solicitud s JOIN tutoria t ON t.id = s.tutoria_id JOIN materia m ON m.id = t.materia_id
          WHERE s.id = ? AND s.tutor_id = ?",
        [entero(entrada('id')), $yo['id']]
    );

    if (!$s || $s['estado'] !== 'pendiente') {
        // FE 2.2.4: el estudiante la canceló mientras el tutor la tenía abierta
        avisar('error', 'Esa solicitud ya no está vigente; puede que el estudiante la haya cancelado.');
        recargar();
    }

    if (entrada('accion') === 'rechazar') {
        $motivo = entrada('motivo');
        if ($motivo === '') {
            avisar('error', 'Escribe el motivo del rechazo; el estudiante lo va a recibir.');
            recargar();
        }
        consulta("UPDATE solicitud SET estado = 'rechazada', motivo = ? WHERE id = ?", [mb_substr($motivo, 0, 255), $s['id']]);
        notificar($s['estudiante_id'], "Tu solicitud de {$s['materia']} (" . horario($s) . ") fue rechazada. Motivo: {$motivo}");
        registrar_bitacora("Rechazó una solicitud de {$s['materia']} ({$s['fecha']})");
        avisar('info', 'Solicitud rechazada. Se notificó al estudiante.');
        recargar();
    }

    // FE 2.2.3: el tutor no puede tener otra sesión confirmada que se cruce
    $choque = valor(
        "SELECT COUNT(*) FROM solicitud s JOIN tutoria t ON t.id = s.tutoria_id
          WHERE s.tutor_id = ? AND s.estado = 'confirmada' AND s.tutoria_id <> ?
            AND t.fecha = ? AND t.hora_inicio < ? AND t.hora_fin > ?",
        [$yo['id'], $s['tutoria_id'], $s['fecha'], $s['hora_fin'], $s['hora_inicio']]
    );
    if ($choque) {
        avisar('error', 'Ya tienes otra sesión confirmada que se cruza con ese horario. Rechaza la solicitud o pide a la coordinación que la reasigne.');
        recargar();
    }

    consulta("UPDATE solicitud SET estado = 'confirmada' WHERE id = ?", [$s['id']]);
    notificar($s['estudiante_id'], "Tu solicitud de {$s['materia']} (" . horario($s) . ') fue aceptada por ' . nombre_completo($yo) . '.');
    registrar_bitacora("Aceptó una solicitud de {$s['materia']} ({$s['fecha']})");
    avisar('exito', 'Solicitud aceptada y agregada a tu agenda. Se notificó al estudiante.');
    recargar();
}

$pendientes = filas(
    "SELECT s.*, t.fecha, t.hora_inicio, t.hora_fin, t.modalidad, t.cupo, m.nombre AS materia, u.nombre, u.apellido, u.correo,
            (SELECT COUNT(*) FROM solicitud x WHERE x.tutoria_id = t.id AND x.estado IN ('pendiente', 'confirmada')) AS ocupados
       FROM solicitud s
       JOIN tutoria t ON t.id = s.tutoria_id
       JOIN materia m ON m.id = t.materia_id
       JOIN usuario u ON u.id = s.estudiante_id
      WHERE s.tutor_id = ? AND s.estado = 'pendiente'
      ORDER BY t.fecha, t.hora_inicio",
    [$yo['id']]
);

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<div class="cabecera-seccion"><h2>Solicitudes pendientes</h2></div>

<?php if ($pendientes): ?>
<ul class="rejilla lista-sin-estilo">
    <?php foreach ($pendientes as $s): ?>
    <li class="tarjeta fila-tarjeta">
        <div>
            <h3><?= e($s['materia']) ?></h3>
            <p class="texto-pequeno sin-margen">Solicitante: <strong><?= e(nombre_completo($s)) ?></strong> · <a href="mailto:<?= e($s['correo']) ?>"><?= e($s['correo']) ?></a></p>
            <p class="texto-suave texto-pequeno sin-margen"><?= e(horario($s)) ?> · <?= e($s['modalidad']) ?> · cupos ocupados <?= (int) $s['ocupados'] ?>/<?= (int) $s['cupo'] ?></p>
            <?php if ($s['mensaje']): ?><p class="texto-pequeno espacio-arriba-chico sin-margen-abajo"><i class="ph ph-chat-text" aria-hidden="true"></i> «<?= e($s['mensaje']) ?>»</p><?php endif; ?>
        </div>
        <div class="acciones">
            <button type="button" class="boton boton-peligro" data-dialogo="dlg-rechazar"
                    data-datos='<?= e(json_encode(['id' => $s['id'], 'resumen' => $s['materia'] . ' · ' . nombre_completo($s)])) ?>'>
                Rechazar<span class="visualmente-oculto"> la solicitud de <?= e(nombre_completo($s)) ?></span>
            </button>
            <form method="post">
                <?= campo_csrf() ?>
                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                <input type="hidden" name="accion" value="aceptar">
                <button type="submit" class="boton boton-exito"><i class="ph ph-check" aria-hidden="true"></i>Aceptar<span class="visualmente-oculto"> la solicitud de <?= e(nombre_completo($s)) ?></span></button>
            </form>
        </div>
    </li>
    <?php endforeach; ?>
</ul>
<?php else: ?>
<div class="tarjeta vacio">No hay solicitudes pendientes. Cuando un estudiante pida una de tus tutorías aparecerá aquí.</div>
<?php endif; ?>

<dialog id="dlg-rechazar" aria-labelledby="dlg-rechazar-titulo">
    <form method="post" data-validar>
        <div class="dialogo-cabecera">
            <h2 id="dlg-rechazar-titulo">Rechazar solicitud</h2>
            <button type="button" class="boton-icono" data-cerrar-dialogo><i class="ph ph-x" aria-hidden="true"></i><span class="visualmente-oculto">Cerrar</span></button>
        </div>
        <div class="dialogo-cuerpo formulario">
            <?= campo_csrf() ?>
            <input type="hidden" name="id">
            <input type="hidden" name="accion" value="rechazar">
            <p data-llenar="resumen"></p>
            <div class="campo">
                <label for="motivo">Motivo del rechazo <span class="obligatorio" aria-hidden="true">*</span></label>
                <textarea id="motivo" name="motivo" rows="3" maxlength="255" required aria-describedby="ayuda-motivo" placeholder="Ej.: Ese día tengo examen; prueba con el bloque del jueves."></textarea>
                <p class="ayuda" id="ayuda-motivo">El estudiante recibe este texto en su notificación.</p>
            </div>
        </div>
        <div class="dialogo-pie">
            <button type="button" class="boton boton-claro" data-cerrar-dialogo>Cancelar</button>
            <button type="submit" class="boton boton-peligro">Rechazar</button>
        </div>
    </form>
</dialog>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
