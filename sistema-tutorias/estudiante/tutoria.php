<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('estudiante');
$titulo = 'Buscar tutorías';
$seccion = 'buscar';
$migas_extra = 'Detalle de tutoría';

$id = entero(get('id'));

$sql_tutoria = "SELECT t.*, m.nombre AS materia, m.descripcion AS materia_descripcion, r.nombre AS recinto,
                       u.nombre, u.apellido, u.activo AS tutor_activo, tu.estado AS estado_tutor, tu.especialidad
                  FROM tutoria t
                  JOIN materia m ON m.id = t.materia_id
                  JOIN recinto r ON r.id = t.recinto_id
                  JOIN usuario u ON u.id = t.tutor_id
                  JOIN tutor tu ON tu.usuario_id = u.id
                 WHERE t.id = ?";

// ---------------------------------------------------------------
// Flujo 1 (CU-7): solicitar la tutoría
// ---------------------------------------------------------------
if (es_post()) {
    verificar_csrf();
    $mensaje = mb_substr(entrada('mensaje'), 0, 255);
    $pdo = bd();
    $pdo->beginTransaction();

    // FOR UPDATE bloquea la fila de la tutoría mientras se cuentan los cupos,
    // así dos estudiantes no pueden tomar el último cupo al mismo tiempo.
    $t = fila($sql_tutoria . ' FOR UPDATE', [$id]);
    $problema = null;

    if (!$t || $t['estado'] !== 'publicada' || $t['estado_tutor'] !== 'aprobado' || !$t['tutor_activo']
        || horas_hasta($t['fecha'], $t['hora_inicio']) <= 0) {
        $problema = 'Esta tutoría ya no está disponible.';
    } else {
        $ocupados = (int) valor("SELECT COUNT(*) FROM solicitud WHERE tutoria_id = ? AND estado IN ('pendiente', 'confirmada')", [$id]);
        $mias = filas(
            "SELECT s.tutoria_id, t.fecha, t.hora_inicio, t.hora_fin FROM solicitud s JOIN tutoria t ON t.id = s.tutoria_id
              WHERE s.estudiante_id = ? AND s.estado IN ('pendiente', 'confirmada')",
            [$yo['id']]
        );
        $choque = array_filter($mias, fn ($m) => $m['fecha'] === $t['fecha']
            && $m['hora_inicio'] < $t['hora_fin'] && $m['hora_fin'] > $t['hora_inicio']);
        $maximo = parametro('max_solicitudes');

        if ($ocupados >= $t['cupo']) {
            $problema = 'Ya no quedan cupos en esta tutoría. Alguien tomó el último lugar.';
        } elseif (in_array($id, array_column($mias, 'tutoria_id'))) {
            $problema = 'Ya tienes una solicitud activa para esta tutoría.';
        } elseif ($choque) {
            $problema = 'Conflicto de horario: ya tienes otra tutoría que se cruza con esta el mismo día.';
        } elseif (count($mias) >= $maximo) {
            $problema = "Alcanzaste el máximo de {$maximo} solicitudes activas. Cancela una o espera a que se realicen.";
        }
    }

    if ($problema) {
        $pdo->rollBack();
        avisar('error', e($problema) . ' Elige otra sesión de la lista.');
        redirigir('estudiante/buscar.php');
    }

    consulta(
        'INSERT INTO solicitud (tutoria_id, estudiante_id, tutor_id, mensaje) VALUES (?, ?, ?, ?)',
        [$id, $yo['id'], $t['tutor_id'], $mensaje ?: null]
    );
    notificar($t['tutor_id'], 'Nueva solicitud de ' . nombre_completo($yo) . ' para ' . $t['materia'] . ' (' . horario($t) . ').');
    registrar_bitacora('Solicitó la tutoría de ' . $t['materia'] . ' (' . $t['fecha'] . ' ' . substr($t['hora_inicio'], 0, 5) . ')');
    $pdo->commit();

    avisar('exito', 'Solicitud enviada al tutor. Te avisaremos cuando la revise.');
    redirigir('estudiante/solicitudes.php');
}

$t = fila($sql_tutoria, [$id]);
if (!$t || $t['estado'] !== 'publicada' || $t['estado_tutor'] !== 'aprobado' || horas_hasta($t['fecha'], $t['hora_inicio']) <= 0) {
    avisar('error', 'Esa tutoría ya no está disponible.');
    redirigir('estudiante/buscar.php');
}
$ocupados = (int) valor("SELECT COUNT(*) FROM solicitud WHERE tutoria_id = ? AND estado IN ('pendiente', 'confirmada')", [$id]);
$libres = max(0, $t['cupo'] - $ocupados);

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<p><a href="<?= url('estudiante/buscar.php') ?>"><i class="ph ph-arrow-left" aria-hidden="true"></i> Volver a los resultados</a></p>

<div class="rejilla rejilla-2">
    <section class="tarjeta" aria-labelledby="titulo-detalle">
        <span class="insignia insignia-modalidad"><?= e($t['modalidad']) ?></span>
        <h2 id="titulo-detalle" class="espacio-arriba-chico"><?= e($t['materia']) ?></h2>
        <?php if ($t['materia_descripcion']): ?><p class="texto-suave"><?= e($t['materia_descripcion']) ?></p><?php endif; ?>
        <dl class="detalle-lista">
            <div><dt><i class="ph ph-user" aria-hidden="true"></i>Tutor</dt><dd><?= e(nombre_completo($t)) ?><?= $t['especialidad'] ? ' · ' . e($t['especialidad']) : '' ?></dd></div>
            <div><dt><i class="ph ph-calendar" aria-hidden="true"></i>Fecha</dt><dd><?= e(fecha_larga($t['fecha'])) ?></dd></div>
            <div><dt><i class="ph ph-clock" aria-hidden="true"></i>Hora</dt><dd><?= e(hora_12($t['hora_inicio'])) ?> – <?= e(hora_12($t['hora_fin'])) ?></dd></div>
            <div><dt><i class="ph ph-map-pin" aria-hidden="true"></i>Lugar</dt><dd><?= e($t['recinto']) ?></dd></div>
            <div><dt><i class="ph ph-users" aria-hidden="true"></i>Cupos libres</dt><dd><?= $libres ?> de <?= $t['cupo'] ?></dd></div>
        </dl>
    </section>

    <section class="tarjeta" aria-labelledby="titulo-solicitar">
        <h2 id="titulo-solicitar">Solicitar esta tutoría</h2>
        <?php if ($libres): ?>
        <form class="formulario" method="post">
            <?= campo_csrf() ?>
            <div class="campo">
                <label for="mensaje">Mensaje para el tutor (opcional)</label>
                <textarea id="mensaje" name="mensaje" maxlength="255" rows="3" aria-describedby="ayuda-mensaje" placeholder="Ej.: Me cuesta el tema de derivadas implícitas."></textarea>
                <p class="ayuda" id="ayuda-mensaje">Contarle qué tema necesitas le ayuda a preparar la sesión.</p>
            </div>
            <p class="nota">Al confirmar, el sistema revisa que todavía haya cupo, que el horario no choque con otra solicitud tuya y que no pases del máximo de <?= parametro('max_solicitudes') ?> solicitudes activas.</p>
            <div class="acciones">
                <button type="submit" class="boton"><i class="ph ph-paper-plane-tilt" aria-hidden="true"></i>Solicitar tutoría</button>
                <a class="boton boton-claro" href="<?= url('estudiante/buscar.php') ?>">Cancelar</a>
            </div>
        </form>
        <?php else: ?>
        <p>Esta tutoría ya no tiene cupos libres.</p>
        <?php endif; ?>
    </section>
</div>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
