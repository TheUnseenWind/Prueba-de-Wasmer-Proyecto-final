<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('estudiante');
$titulo = 'Eventos';
$seccion = 'eventos';

if (es_post()) {
    verificar_csrf();
    $evento = fila('SELECT * FROM evento WHERE id = ? AND fecha >= CURDATE()', [entero(entrada('id'))]);

    if (!$evento) {
        avisar('error', 'Ese evento ya no está disponible.');
    } elseif (entrada('accion') === 'salir') {
        consulta('DELETE FROM evento_inscripcion WHERE evento_id = ? AND usuario_id = ?', [$evento['id'], $yo['id']]);
        avisar('info', 'Cancelaste tu inscripción en «' . e($evento['titulo']) . '».');
    } else {
        $inscritos = (int) valor('SELECT COUNT(*) FROM evento_inscripcion WHERE evento_id = ?', [$evento['id']]);
        if ($inscritos >= $evento['cupo']) {
            avisar('error', 'El evento ya tiene el cupo completo.');
        } else {
            consulta('INSERT IGNORE INTO evento_inscripcion (evento_id, usuario_id) VALUES (?, ?)', [$evento['id'], $yo['id']]);
            avisar('exito', 'Te inscribiste en «' . e($evento['titulo']) . '».');
        }
    }
    recargar();
}

$eventos = filas(
    'SELECT e.*, (SELECT COUNT(*) FROM evento_inscripcion i WHERE i.evento_id = e.id) AS inscritos,
            (SELECT COUNT(*) FROM evento_inscripcion i WHERE i.evento_id = e.id AND i.usuario_id = ?) AS inscrito
       FROM evento e WHERE e.fecha >= CURDATE() ORDER BY e.fecha, e.hora',
    [$yo['id']]
);

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<div class="cabecera-seccion"><h2>Próximos eventos</h2></div>
<?php if ($eventos): ?>
<div class="rejilla rejilla-2">
    <?php foreach ($eventos as $ev): ?>
    <article class="tarjeta">
        <p class="meta"><strong><?= e(fecha_corta($ev['fecha'])) ?> · <?= e(hora_12($ev['hora'])) ?></strong></p>
        <h3><?= e($ev['titulo']) ?></h3>
        <p class="texto-suave texto-pequeno"><?= e($ev['lugar']) ?> · <?= (int) $ev['inscritos'] ?>/<?= (int) $ev['cupo'] ?> inscritos</p>
        <p><?= e($ev['descripcion']) ?></p>
        <form method="post">
            <?= campo_csrf() ?>
            <input type="hidden" name="id" value="<?= $ev['id'] ?>">
            <?php if ($ev['inscrito']): ?>
            <input type="hidden" name="accion" value="salir">
            <span class="insignia insignia-confirmada">Inscrito</span>
            <button type="submit" class="boton boton-peligro boton-pequeno">Cancelar inscripción<span class="visualmente-oculto"> en <?= e($ev['titulo']) ?></span></button>
            <?php elseif ($ev['inscritos'] >= $ev['cupo']): ?>
            <span class="texto-suave">Cupo completo</span>
            <?php else: ?>
            <input type="hidden" name="accion" value="entrar">
            <button type="submit" class="boton boton-pequeno"><i class="ph ph-check" aria-hidden="true"></i>Inscribirme<span class="visualmente-oculto"> en <?= e($ev['titulo']) ?></span></button>
            <?php endif; ?>
        </form>
    </article>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="tarjeta vacio">No hay eventos programados.</div>
<?php endif; ?>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
