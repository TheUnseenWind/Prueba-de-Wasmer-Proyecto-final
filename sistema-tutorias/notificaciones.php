<?php
require __DIR__ . '/includes/app.php';

$yo = requiere_rol();

if (es_post()) {
    verificar_csrf();
    if (entrada('accion') === 'todas') {
        consulta('UPDATE notificacion SET leida = 1 WHERE usuario_id = ?', [$yo['id']]);
    } else {
        consulta('UPDATE notificacion SET leida = 1 WHERE id = ? AND usuario_id = ?', [entero(entrada('id')), $yo['id']]);
    }
    // Solo se vuelve a rutas del propio sistema
    $volver = entrada('volver');
    if ($volver !== '' && str_starts_with($volver, URL_BASE . '/')) {
        header('Location: ' . $volver);
        exit;
    }
    recargar();
}

$titulo = 'Notificaciones';
$seccion = '';
$notificaciones = filas('SELECT * FROM notificacion WHERE usuario_id = ? ORDER BY creada_en DESC, id DESC LIMIT 100', [$yo['id']]);

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<div class="cabecera-seccion">
    <h2>Todas tus notificaciones</h2>
    <form method="post">
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="todas">
        <button type="submit" class="boton boton-claro boton-pequeno">Marcar todas como leídas</button>
    </form>
</div>

<?php if ($notificaciones): ?>
<div class="tarjeta">
    <ul class="lista-simple">
        <?php foreach ($notificaciones as $n): ?>
        <li class="fila-entre">
            <div>
                <?php if (!$n['leida']): ?><span class="insignia insignia-pendiente">Nueva</span> <?php endif; ?>
                <?= e($n['mensaje']) ?>
                <p class="meta"><time datetime="<?= e($n['creada_en']) ?>"><?= e(fecha_hora($n['creada_en'])) ?></time></p>
            </div>
            <?php if (!$n['leida']): ?>
            <form method="post">
                <?= campo_csrf() ?>
                <input type="hidden" name="id" value="<?= $n['id'] ?>">
                <button type="submit" class="enlace">Marcar como leída</button>
            </form>
            <?php endif; ?>
        </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php else: ?>
<div class="tarjeta vacio">No tienes notificaciones.</div>
<?php endif; ?>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
