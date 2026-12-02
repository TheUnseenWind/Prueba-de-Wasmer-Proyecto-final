<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('tutor');
$titulo = 'Mi agenda';
$seccion = 'agenda';

if (es_post()) {
    verificar_csrf();
    $s = fila(
        "SELECT s.*, t.fecha, t.hora_inicio, t.hora_fin, m.nombre AS materia, u.nombre, u.apellido
           FROM solicitud s JOIN tutoria t ON t.id = s.tutoria_id JOIN materia m ON m.id = t.materia_id
           JOIN usuario u ON u.id = s.estudiante_id
          WHERE s.id = ? AND s.tutor_id = ? AND s.estado = 'confirmada'",
        [entero(entrada('id')), $yo['id']]
    );

    if (!$s) {
        avisar('error', 'Esa tutoría ya no está en tu agenda.');
        recargar();
    }

    // CU-10: registrar el resultado de una sesión que ya empezó
    if (entrada('accion') === 'resultado') {
        $asistencia = entrada('asistencia');
        $tema = entrada('tema');
        if (horas_hasta($s['fecha'], $s['hora_inicio']) > 0) {
            avisar('error', 'El resultado se registra cuando la sesión ya empezó.');
        } elseif (!in_array($asistencia, ['asistio', 'no_asistio'], true)) {
            avisar('error', 'Indica si el estudiante asistió.');
        } elseif ($asistencia === 'asistio' && $tema === '') {
            avisar('error', 'Escribe el tema que trabajaron en la sesión.');
        } else {
            consulta(
                "UPDATE solicitud SET estado = 'realizada', asistencia = ?, tema = ?, observaciones = ?, impedimento = NULL WHERE id = ?",
                [$asistencia, $tema ?: null, entrada('observaciones') ?: null, $s['id']]
            );
            notificar($s['estudiante_id'], "Tu tutoría de {$s['materia']} quedó registrada. Ya puedes valorarla en tu historial.");
            registrar_bitacora("Registró el resultado de la tutoría de {$s['materia']} ({$s['fecha']})");
            avisar('exito', 'Resultado guardado en el historial.');
        }
        recargar();
    }

    // CU-10, FE 2.2.3: reportar un impedimento para que la coordinación reagende
    if (entrada('accion') === 'impedimento') {
        $motivo = entrada('motivo');
        if ($motivo === '') {
            avisar('error', 'Explica brevemente el impedimento.');
            recargar();
        }
        consulta('UPDATE solicitud SET impedimento = ? WHERE id = ?', [mb_substr($motivo, 0, 255), $s['id']]);
        notificar_rol('coordinador', nombre_completo($yo) . " reportó un impedimento para la tutoría de {$s['materia']} (" . horario($s) . "): {$motivo}");
        notificar($s['estudiante_id'], "Tu tutor reportó un impedimento para la sesión de {$s['materia']} (" . horario($s) . '). La coordinación te avisará del cambio.');
        registrar_bitacora("Reportó un impedimento en la tutoría de {$s['materia']} ({$s['fecha']})");
        avisar('info', 'Impedimento reportado. La coordinación y el estudiante ya fueron notificados.');
        recargar();
    }
}

$agenda = filas(
    "SELECT s.*, t.fecha, t.hora_inicio, t.hora_fin, t.modalidad, m.nombre AS materia, r.nombre AS recinto, u.nombre, u.apellido
       FROM solicitud s
       JOIN tutoria t ON t.id = s.tutoria_id
       JOIN materia m ON m.id = t.materia_id
       JOIN recinto r ON r.id = t.recinto_id
       JOIN usuario u ON u.id = s.estudiante_id
      WHERE s.tutor_id = ? AND s.estado = 'confirmada'
      ORDER BY t.fecha, t.hora_inicio",
    [$yo['id']]
);

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<div class="cabecera-seccion"><h2>Tutorías confirmadas</h2></div>

<div class="tabla-contenedor" role="region" aria-labelledby="cap-agenda" tabindex="0">
    <table class="tabla-ancha">
        <caption id="cap-agenda" class="visualmente-oculto">Agenda de tutorías confirmadas</caption>
        <thead>
            <tr>
                <th scope="col">Fecha y hora</th>
                <th scope="col">Estudiante</th>
                <th scope="col">Materia</th>
                <th scope="col">Lugar</th>
                <th scope="col" class="derecha">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($agenda as $s):
                $ya_empezo = horas_hasta($s['fecha'], $s['hora_inicio']) <= 0;
                $datos = e(json_encode(['id' => $s['id'], 'resumen' => $s['materia'] . ' con ' . nombre_completo($s) . ' · ' . horario($s)])); ?>
            <tr>
                <th scope="row" class="celda-principal"><?= e(fecha_corta($s['fecha'])) ?><span class="celda-secundaria"><?= e(hora_12($s['hora_inicio'])) ?> – <?= e(hora_12($s['hora_fin'])) ?></span></th>
                <td><?= e(nombre_completo($s)) ?></td>
                <td><?= e($s['materia']) ?><?php if ($s['impedimento']): ?><span class="celda-secundaria"><span class="insignia insignia-pendiente">Impedimento reportado</span></span><?php endif; ?></td>
                <td><?= e($s['recinto']) ?></td>
                <td class="derecha">
                    <div class="acciones acciones-fin">
                        <?php if ($ya_empezo): ?>
                        <button type="button" class="enlace" data-dialogo="dlg-resultado" data-datos='<?= $datos ?>'>Registrar resultado<span class="visualmente-oculto"> de <?= e($s['materia']) ?> con <?= e(nombre_completo($s)) ?></span></button>
                        <?php else: ?>
                        <span class="texto-suave texto-pequeno">Resultado después de la sesión</span>
                        <?php if (!$s['impedimento']): ?>
                        <button type="button" class="enlace enlace-peligro" data-dialogo="dlg-impedimento" data-datos='<?= $datos ?>'>Reportar impedimento<span class="visualmente-oculto"> para <?= e($s['materia']) ?></span></button>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$agenda): ?>
            <tr><td colspan="5" class="vacio">No tienes tutorías programadas.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<dialog id="dlg-resultado" aria-labelledby="dlg-resultado-titulo">
    <form method="post" data-validar>
        <div class="dialogo-cabecera">
            <h2 id="dlg-resultado-titulo">Registrar resultado de la sesión</h2>
            <button type="button" class="boton-icono" data-cerrar-dialogo><i class="ph ph-x" aria-hidden="true"></i><span class="visualmente-oculto">Cerrar</span></button>
        </div>
        <div class="dialogo-cuerpo formulario">
            <?= campo_csrf() ?>
            <input type="hidden" name="id">
            <input type="hidden" name="accion" value="resultado">
            <p data-llenar="resumen"></p>
            <fieldset class="campo">
                <legend>Asistencia</legend>
                <div class="opciones-linea">
                    <label class="opcion"><input type="radio" name="asistencia" value="asistio" required checked> Asistió</label>
                    <label class="opcion"><input type="radio" name="asistencia" value="no_asistio" required> No asistió</label>
                </div>
            </fieldset>
            <div class="campo" data-muestra-si="asistencia=asistio">
                <label for="tema">Tema trabajado <span class="obligatorio" aria-hidden="true">*</span></label>
                <input type="text" id="tema" name="tema" maxlength="150" required placeholder="Ej.: Derivadas parciales">
            </div>
            <div class="campo">
                <label for="observaciones">Observaciones (opcional)</label>
                <textarea id="observaciones" name="observaciones" rows="2" maxlength="255"></textarea>
            </div>
        </div>
        <div class="dialogo-pie">
            <button type="button" class="boton boton-claro" data-cerrar-dialogo>Cancelar</button>
            <button type="submit" class="boton">Guardar resultado</button>
        </div>
    </form>
</dialog>

<dialog id="dlg-impedimento" aria-labelledby="dlg-impedimento-titulo">
    <form method="post" data-validar>
        <div class="dialogo-cabecera">
            <h2 id="dlg-impedimento-titulo">Reportar impedimento</h2>
            <button type="button" class="boton-icono" data-cerrar-dialogo><i class="ph ph-x" aria-hidden="true"></i><span class="visualmente-oculto">Cerrar</span></button>
        </div>
        <div class="dialogo-cuerpo formulario">
            <?= campo_csrf() ?>
            <input type="hidden" name="id">
            <input type="hidden" name="accion" value="impedimento">
            <p data-llenar="resumen"></p>
            <div class="campo">
                <label for="motivo-impedimento">¿Qué pasó? <span class="obligatorio" aria-hidden="true">*</span></label>
                <textarea id="motivo-impedimento" name="motivo" rows="3" maxlength="255" required placeholder="Ej.: Me cambiaron la fecha del parcial de Redes."></textarea>
            </div>
            <p class="nota">La coordinación decidirá si reasigna la sesión a otro tutor o la cancela.</p>
        </div>
        <div class="dialogo-pie">
            <button type="button" class="boton boton-claro" data-cerrar-dialogo>Cancelar</button>
            <button type="submit" class="boton boton-peligro">Reportar</button>
        </div>
    </form>
</dialog>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
