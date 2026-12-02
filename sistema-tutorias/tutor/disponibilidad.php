<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('tutor');
$titulo = 'Disponibilidad';
$seccion = 'disponibilidad';
$errores = [];
$duracion = parametro('duracion_sesion') ?: 60;

// Solo las materias que la coordinación le asignó (CU-12)
$materias = consulta(
    'SELECT m.id, m.nombre FROM tutor_materia tm JOIN materia m ON m.id = tm.materia_id
      WHERE tm.tutor_id = ? AND m.activa = 1 ORDER BY m.nombre',
    [$yo['id']]
)->fetchAll(PDO::FETCH_KEY_PAIR);
$recintos = filas('SELECT id, nombre, tipo FROM recinto WHERE activo = 1 ORDER BY tipo, nombre');

$d = ['materia' => '', 'fecha' => '', 'hora' => '', 'modalidad' => 'Presencial', 'recinto' => '', 'cupo' => '3'];

if (es_post()) {
    verificar_csrf();

    if (entrada('accion') === 'eliminar') {
        $t = fila(
            "SELECT t.*, m.nombre AS materia,
                    (SELECT COUNT(*) FROM solicitud s WHERE s.tutoria_id = t.id AND s.estado IN ('pendiente', 'confirmada')) AS activas
               FROM tutoria t JOIN materia m ON m.id = t.materia_id WHERE t.id = ? AND t.tutor_id = ?",
            [entero(entrada('id')), $yo['id']]
        );
        if (!$t) {
            avisar('error', 'No encontramos ese bloque.');
        } elseif ($t['activas']) {
            avisar('error', 'Este bloque tiene solicitudes activas; no se puede eliminar. Si no puedes asistir, reporta un impedimento desde tu agenda.');
        } else {
            // Si ya tuvo solicitudes (rechazadas o canceladas) se marca como cancelado para no perder el historial
            if (valor('SELECT COUNT(*) FROM solicitud WHERE tutoria_id = ?', [$t['id']])) {
                consulta("UPDATE tutoria SET estado = 'cancelada' WHERE id = ?", [$t['id']]);
            } else {
                consulta('DELETE FROM tutoria WHERE id = ?', [$t['id']]);
            }
            registrar_bitacora("Eliminó disponibilidad de {$t['materia']} ({$t['fecha']} " . substr($t['hora_inicio'], 0, 5) . ')');
            avisar('info', 'Bloque eliminado.');
        }
        recargar();
    }

    foreach ($d as $campo => $_) {
        $d[$campo] = entrada($campo);
    }
    $recinto = null;
    foreach ($recintos as $r) {
        if ((int) $r['id'] === entero($d['recinto'])) {
            $recinto = $r;
        }
    }

    if (!isset($materias[entero($d['materia'])])) {
        $errores['materia'] = 'Elige una de tus materias asignadas.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['fecha'])) {
        $errores['fecha'] = 'Indica la fecha.';
    }
    if (!preg_match('/^\d{2}:\d{2}$/', $d['hora'])) {
        $errores['hora'] = 'Indica la hora de inicio.';
    } elseif (!isset($errores['fecha']) && horas_hasta($d['fecha'], $d['hora']) <= 0) {
        $errores['hora'] = 'La fecha y la hora deben ser futuras.';
    }
    if (!in_array($d['modalidad'], ['Presencial', 'Virtual'], true)) {
        $errores['modalidad'] = 'Elige la modalidad.';
    }
    if (!$recinto) {
        $errores['recinto'] = 'Elige el lugar.';
    } elseif ($recinto['tipo'] !== $d['modalidad']) {
        $errores['recinto'] = $d['modalidad'] === 'Virtual' ? 'Para una sesión virtual elige una sala virtual.' : 'Para una sesión presencial elige un aula o espacio físico.';
    }
    $cupo = entero($d['cupo']);
    if ($cupo < 1 || $cupo > 20) {
        $errores['cupo'] = 'El cupo debe estar entre 1 y 20 estudiantes.';
    }

    if (!$errores) {
        $fin = date('H:i', strtotime($d['hora']) + $duracion * 60);
        $cruce = valor(
            "SELECT COUNT(*) FROM tutoria WHERE tutor_id = ? AND estado = 'publicada' AND fecha = ? AND hora_inicio < ? AND hora_fin > ?",
            [$yo['id'], $d['fecha'], $fin, $d['hora']]
        );
        if ($fin <= $d['hora']) {
            $errores['hora'] = 'La sesión tiene que terminar el mismo día.';
        } elseif ($cruce) {
            $errores['hora'] = 'Ya tienes un bloque que se cruza con ese horario.';
        } else {
            consulta(
                'INSERT INTO tutoria (tutor_id, materia_id, recinto_id, modalidad, fecha, hora_inicio, hora_fin, cupo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$yo['id'], entero($d['materia']), $recinto['id'], $d['modalidad'], $d['fecha'], $d['hora'], $fin, $cupo]
            );
            registrar_bitacora('Publicó disponibilidad de ' . $materias[entero($d['materia'])] . " ({$d['fecha']} {$d['hora']})");
            avisar('exito', 'Bloque de disponibilidad publicado. Los estudiantes ya lo pueden ver en la búsqueda.');
            recargar();
        }
    }
}

$bloques = filas(
    "SELECT t.*, m.nombre AS materia, r.nombre AS recinto,
            (SELECT COUNT(*) FROM solicitud s WHERE s.tutoria_id = t.id AND s.estado IN ('pendiente', 'confirmada')) AS ocupados
       FROM tutoria t JOIN materia m ON m.id = t.materia_id JOIN recinto r ON r.id = t.recinto_id
      WHERE t.tutor_id = ? AND t.estado = 'publicada' AND TIMESTAMP(t.fecha, t.hora_inicio) > NOW()
      ORDER BY t.fecha, t.hora_inicio",
    [$yo['id']]
);

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<div class="rejilla disposicion-lateral">
    <section aria-labelledby="titulo-bloques">
        <div class="cabecera-seccion"><h2 id="titulo-bloques">Mis bloques publicados</h2></div>
        <?php if ($bloques): ?>
        <ul class="rejilla rejilla-2 lista-sin-estilo">
            <?php foreach ($bloques as $b): ?>
            <li class="tarjeta">
                <div class="fila-entre">
                    <h3 class="sin-margen"><?= e($b['materia']) ?></h3>
                    <form method="post">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="eliminar">
                        <input type="hidden" name="id" value="<?= $b['id'] ?>">
                        <button type="submit" class="boton-icono" data-confirmar="¿Eliminar el bloque de <?= e($b['materia']) ?> del <?= e(fecha_corta($b['fecha'])) ?>?">
                            <i class="ph ph-trash" aria-hidden="true"></i><span class="visualmente-oculto">Eliminar bloque de <?= e($b['materia']) ?>, <?= e(horario($b)) ?></span>
                        </button>
                    </form>
                </div>
                <p class="texto-suave texto-pequeno sin-margen"><?= e(horario($b)) ?></p>
                <p class="texto-suave texto-pequeno sin-margen"><?= $b['modalidad'] === 'Presencial' ? 'Presencial · ' : '' ?><?= e($b['recinto']) ?></p>
                <p class="texto-pequeno sin-margen"><?= (int) $b['ocupados'] ?> de <?= (int) $b['cupo'] ?> cupos ocupados</p>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <div class="tarjeta vacio">Todavía no has publicado horarios disponibles.</div>
        <?php endif; ?>
    </section>

    <section class="tarjeta" aria-labelledby="titulo-nuevo">
        <h2 id="titulo-nuevo">Añadir bloque</h2>
        <?php if (!$materias): ?>
        <p>La coordinación todavía no te asignó materias. Cuando lo haga podrás publicar tu disponibilidad.</p>
        <?php else: ?>
        <form class="formulario" method="post" data-validar>
            <?= campo_csrf() ?>
            <div class="campo">
                <label for="materia">Asignatura</label>
                <select id="materia" name="materia" required<?= atributos_error($errores, 'materia') ?>><?= opciones($materias, $d['materia'], 'Elige…') ?></select>
                <?= mensaje_error($errores, 'materia') ?>
            </div>
            <div class="rejilla rejilla-2">
                <div class="campo">
                    <label for="fecha">Fecha</label>
                    <input type="date" id="fecha" name="fecha" required min="<?= date('Y-m-d') ?>" value="<?= e($d['fecha']) ?>"<?= atributos_error($errores, 'fecha') ?>>
                    <?= mensaje_error($errores, 'fecha') ?>
                </div>
                <div class="campo">
                    <label for="hora">Hora de inicio</label>
                    <input type="time" id="hora" name="hora" required step="900" value="<?= e($d['hora']) ?>" aria-describedby="ayuda-hora<?= isset($errores['hora']) ? ' error-hora' : '' ?>"<?= isset($errores['hora']) ? ' aria-invalid="true"' : '' ?>>
                    <p class="ayuda" id="ayuda-hora">Cada sesión dura <?= $duracion ?> minutos.</p>
                    <?= mensaje_error($errores, 'hora') ?>
                </div>
            </div>
            <div class="rejilla rejilla-2">
                <div class="campo">
                    <label for="modalidad">Modalidad</label>
                    <select id="modalidad" name="modalidad" required><?= opciones(['Presencial' => 'Presencial', 'Virtual' => 'Virtual'], $d['modalidad']) ?></select>
                </div>
                <div class="campo">
                    <label for="cupo">Cupos</label>
                    <input type="number" id="cupo" name="cupo" required min="1" max="20" value="<?= e($d['cupo']) ?>"<?= atributos_error($errores, 'cupo') ?>>
                    <?= mensaje_error($errores, 'cupo') ?>
                </div>
            </div>
            <div class="campo">
                <label for="recinto">Lugar</label>
                <select id="recinto" name="recinto" required<?= atributos_error($errores, 'recinto') ?>>
                    <option value="">Elige…</option>
                    <?php foreach (['Presencial', 'Virtual'] as $tipo): ?>
                    <optgroup label="<?= $tipo ?>">
                        <?php foreach ($recintos as $r): if ($r['tipo'] !== $tipo) continue; ?>
                        <option value="<?= $r['id'] ?>"<?= (string) $r['id'] === $d['recinto'] ? ' selected' : '' ?>><?= e($r['nombre']) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endforeach; ?>
                </select>
                <?= mensaje_error($errores, 'recinto') ?>
            </div>
            <button type="submit" class="boton"><i class="ph ph-plus" aria-hidden="true"></i>Publicar bloque</button>
        </form>
        <?php endif; ?>
    </section>
</div>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
