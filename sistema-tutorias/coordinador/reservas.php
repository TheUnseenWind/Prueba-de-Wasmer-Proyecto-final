<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('coordinador');
$titulo = 'Reservas';
$seccion = 'reservas';

$tutores_activos = consulta(
    "SELECT u.id, CONCAT(u.nombre, ' ', u.apellido) FROM usuario u JOIN tutor t ON t.usuario_id = u.id
      WHERE t.estado = 'aprobado' AND u.activo = 1 ORDER BY u.nombre"
)->fetchAll(PDO::FETCH_KEY_PAIR);

// ---------------------------------------------------------------
// Intervención del coordinador (CU-10, FE 2.2.4): reasignar o cancelar
// ---------------------------------------------------------------
if (es_post()) {
    verificar_csrf();
    $s = fila(
        "SELECT s.*, t.fecha, t.hora_inicio, t.hora_fin, m.nombre AS materia,
                CONCAT(es.nombre, ' ', es.apellido) AS estudiante, CONCAT(tu.nombre, ' ', tu.apellido) AS tutor
           FROM solicitud s JOIN tutoria t ON t.id = s.tutoria_id JOIN materia m ON m.id = t.materia_id
           JOIN usuario es ON es.id = s.estudiante_id JOIN usuario tu ON tu.id = s.tutor_id
          WHERE s.id = ? AND s.estado IN ('pendiente', 'confirmada')",
        [entero(entrada('id'))]
    );
    $motivo = entrada('motivo');

    if (!$s) {
        avisar('error', 'Esa reserva ya no está activa.');
    } elseif ($motivo === '') {
        avisar('error', 'Escribe el motivo de la intervención; se envía a las personas involucradas.');
    } elseif (entrada('accion') === 'cancelar') {
        consulta("UPDATE solicitud SET estado = 'cancelada', motivo = ? WHERE id = ?", [mb_substr('Coordinación: ' . $motivo, 0, 255), $s['id']]);
        notificar($s['estudiante_id'], "La coordinación canceló tu tutoría de {$s['materia']} (" . horario($s) . "). Motivo: {$motivo}");
        notificar($s['tutor_id'], "La coordinación canceló la tutoría de {$s['materia']} con {$s['estudiante']}. Motivo: {$motivo}");
        registrar_bitacora("Forzó la cancelación de la reserva de {$s['estudiante']} ({$s['materia']}): {$motivo}");
        avisar('exito', 'Reserva cancelada. Se avisó al estudiante y al tutor.');
    } else {
        $nuevo = entero(entrada('tutor'));
        $choque = valor(
            "SELECT COUNT(*) FROM solicitud x JOIN tutoria t ON t.id = x.tutoria_id
              WHERE x.tutor_id = ? AND x.estado = 'confirmada' AND t.fecha = ? AND t.hora_inicio < ? AND t.hora_fin > ?",
            [$nuevo, $s['fecha'], $s['hora_fin'], $s['hora_inicio']]
        );
        if (!isset($tutores_activos[$nuevo]) || $nuevo === (int) $s['tutor_id']) {
            avisar('error', 'Elige un tutor activo distinto al actual.');
        } elseif ($choque) {
            avisar('error', e($tutores_activos[$nuevo]) . ' ya tiene una sesión confirmada a esa hora. Elige otro tutor.');
        } else {
            consulta('UPDATE solicitud SET tutor_id = ?, impedimento = NULL WHERE id = ?', [$nuevo, $s['id']]);
            $nombre_nuevo = $tutores_activos[$nuevo];
            notificar($s['estudiante_id'], "Tu tutoría de {$s['materia']} (" . horario($s) . ") ahora la dará {$nombre_nuevo}. Motivo: {$motivo}");
            notificar($nuevo, "Se te asignó la tutoría de {$s['materia']} con {$s['estudiante']} (" . horario($s) . ').');
            notificar($s['tutor_id'], "La tutoría de {$s['materia']} con {$s['estudiante']} fue reasignada a {$nombre_nuevo}.");
            registrar_bitacora("Reasignó la reserva de {$s['estudiante']} ({$s['materia']}) a {$nombre_nuevo}: {$motivo}");
            avisar('exito', 'Reserva reasignada a ' . e($nombre_nuevo) . '. Se notificó a todos.');
        }
    }
    recargar();
}

$estado = array_key_exists(get('estado'), ESTADOS) ? get('estado') : '';
$solo_impedimentos = get('impedimentos') === '1';

$sql = "SELECT s.*, t.fecha, t.hora_inicio, t.hora_fin, m.nombre AS materia,
               CONCAT(es.nombre, ' ', es.apellido) AS estudiante, CONCAT(tu.nombre, ' ', tu.apellido) AS tutor
          FROM solicitud s
          JOIN tutoria t ON t.id = s.tutoria_id
          JOIN materia m ON m.id = t.materia_id
          JOIN usuario es ON es.id = s.estudiante_id
          JOIN usuario tu ON tu.id = s.tutor_id
         WHERE 1 = 1";
$parametros = [];
if ($estado) {
    $sql .= ' AND s.estado = ?';
    $parametros[] = $estado;
}
if ($solo_impedimentos) {
    $sql .= " AND s.impedimento IS NOT NULL AND s.estado = 'confirmada'";
}
$sql .= ' ORDER BY (s.impedimento IS NOT NULL AND s.estado = \'confirmada\') DESC, t.fecha DESC, t.hora_inicio DESC LIMIT 200';
$reservas = filas($sql, $parametros);

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<form class="tarjeta filtros filtros-4" method="get" data-autoenviar aria-label="Filtrar reservas">
    <div class="campo">
        <label for="estado">Estado</label>
        <select id="estado" name="estado"><?= opciones(array_map(fn ($x) => $x[0], ESTADOS), $estado, 'Todos los estados') ?></select>
    </div>
    <label class="opcion centrado-vertical"><input type="checkbox" name="impedimentos" value="1"<?= $solo_impedimentos ? ' checked' : '' ?>> Solo con impedimento reportado</label>
    <noscript><button type="submit" class="boton">Filtrar</button></noscript>
</form>

<div class="tabla-contenedor" role="region" aria-labelledby="cap-reservas" tabindex="0">
    <table class="tabla-ancha">
        <caption id="cap-reservas" class="visualmente-oculto">Reservas del programa</caption>
        <thead>
            <tr>
                <th scope="col">Fecha y hora</th>
                <th scope="col">Estudiante</th>
                <th scope="col">Materia</th>
                <th scope="col">Tutor</th>
                <th scope="col">Estado</th>
                <th scope="col" class="derecha">Intervención</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reservas as $r): ?>
            <tr>
                <td><?= e(fecha_corta($r['fecha'])) ?><span class="celda-secundaria"><?= e(hora_12($r['hora_inicio'])) ?></span></td>
                <th scope="row"><?= e($r['estudiante']) ?></th>
                <td><?= e($r['materia']) ?></td>
                <td><?= e($r['tutor']) ?></td>
                <td>
                    <?= insignia($r['estado']) ?>
                    <?php if ($r['impedimento'] && $r['estado'] === 'confirmada'): ?>
                    <span class="celda-secundaria"><span class="insignia insignia-pendiente">Impedimento</span> <?= e($r['impedimento']) ?></span>
                    <?php endif; ?>
                </td>
                <td class="derecha">
                    <?php if (in_array($r['estado'], ['pendiente', 'confirmada'], true)): ?>
                    <button type="button" class="enlace" data-dialogo="dlg-intervenir"
                            data-datos='<?= e(json_encode(['id' => $r['id'], 'resumen' => "{$r['materia']} · " . horario($r) . " · {$r['estudiante']} (tutor actual: {$r['tutor']})"])) ?>'>
                        Intervenir<span class="visualmente-oculto"> en la reserva de <?= e($r['estudiante']) ?></span>
                    </button>
                    <?php else: ?>
                    <span class="texto-suave">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$reservas): ?>
            <tr><td colspan="6" class="vacio">No hay reservas con ese filtro.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<dialog id="dlg-intervenir" aria-labelledby="dlg-intervenir-titulo">
    <form method="post" data-validar>
        <div class="dialogo-cabecera">
            <h2 id="dlg-intervenir-titulo">Intervenir reserva</h2>
            <button type="button" class="boton-icono" data-cerrar-dialogo><i class="ph ph-x" aria-hidden="true"></i><span class="visualmente-oculto">Cerrar</span></button>
        </div>
        <div class="dialogo-cuerpo formulario">
            <?= campo_csrf() ?>
            <input type="hidden" name="id">
            <p class="texto-suave" data-llenar="resumen"></p>
            <fieldset class="campo">
                <legend>Acción</legend>
                <div class="opciones-linea">
                    <label class="opcion"><input type="radio" name="accion" value="reasignar" checked> Reasignar a otro tutor</label>
                    <label class="opcion"><input type="radio" name="accion" value="cancelar"> Forzar cancelación</label>
                </div>
            </fieldset>
            <div class="campo" data-muestra-si="accion=reasignar">
                <label for="nuevo-tutor">Nuevo tutor</label>
                <select id="nuevo-tutor" name="tutor" required><?= opciones($tutores_activos, '', 'Elige…') ?></select>
            </div>
            <div class="campo">
                <label for="motivo">Motivo de la intervención <span class="obligatorio" aria-hidden="true">*</span></label>
                <input type="text" id="motivo" name="motivo" maxlength="200" required placeholder="Ej.: Ausencia del tutor original">
            </div>
        </div>
        <div class="dialogo-pie">
            <button type="button" class="boton boton-claro" data-cerrar-dialogo>Cancelar</button>
            <button type="submit" class="boton">Aplicar cambios</button>
        </div>
    </form>
</dialog>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
