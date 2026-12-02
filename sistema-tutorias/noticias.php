<?php
require __DIR__ . '/includes/app.php';

$titulo = 'Noticias y eventos';
$pagina = 'noticias';

$comunicados = filas("SELECT * FROM comunicado WHERE audiencia = 'todos' ORDER BY creado_en DESC LIMIT 10");
$eventos = filas('SELECT * FROM evento WHERE fecha >= CURDATE() ORDER BY fecha, hora');

require RAIZ . '/includes/plantillas/publica_inicio.php';
?>
<section class="seccion">
    <div class="contenedor seccion-angosta">
        <h1>Noticias y eventos</h1>
        <p class="subtitulo">Avisos de la coordinación y actividades abiertas a la comunidad.</p>

        <h2>Comunicados</h2>
        <?php if ($comunicados): ?>
        <div class="rejilla espacio-abajo">
            <?php foreach ($comunicados as $c): ?>
            <article class="tarjeta">
                <p class="meta"><time datetime="<?= e($c['creado_en']) ?>"><?= e(fecha_larga($c['creado_en'])) ?></time></p>
                <h3><?= e($c['titulo']) ?></h3>
                <p class="texto-suave"><?= nl2br(e($c['cuerpo'])) ?></p>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="texto-suave">No hay comunicados por ahora.</p>
        <?php endif; ?>

        <h2>Próximos eventos</h2>
        <?php if ($eventos): ?>
        <div class="rejilla rejilla-2">
            <?php foreach ($eventos as $ev): ?>
            <article class="tarjeta">
                <p class="meta"><strong><?= e(fecha_corta($ev['fecha'])) ?> · <?= e(hora_12($ev['hora'])) ?></strong></p>
                <h3><?= e($ev['titulo']) ?></h3>
                <p class="texto-suave texto-pequeno"><?= e($ev['lugar']) ?></p>
                <p><?= e($ev['descripcion']) ?></p>
                <a href="<?= url('login.php') ?>">Inicia sesión para inscribirte<span class="visualmente-oculto"> en <?= e($ev['titulo']) ?></span> →</a>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="texto-suave">No hay eventos programados.</p>
        <?php endif; ?>
    </div>
</section>
<?php require RAIZ . '/includes/plantillas/publica_fin.php'; ?>
