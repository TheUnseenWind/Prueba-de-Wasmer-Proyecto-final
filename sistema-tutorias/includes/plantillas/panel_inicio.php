<?php
// Panel de inicio común a los cuatro roles (Fase 2, sección 8):
// saludo, indicadores, accesos rápidos y comunicados recientes.
// La página que lo incluye define $indicadores = [[texto, valor, color], ...]
$audiencias = ['todos'];
if ($yo['rol'] === 'estudiante') {
    $audiencias[] = 'estudiantes';
} elseif ($yo['rol'] === 'tutor') {
    $audiencias[] = 'tutores';
} elseif ($yo['rol'] === 'coordinador' || $yo['rol'] === 'administrador') {
    $audiencias = ['todos', 'estudiantes', 'tutores'];
}
$marcadores = implode(',', array_fill(0, count($audiencias), '?'));
$comunicados = filas(
    "SELECT c.*, u.nombre, u.apellido FROM comunicado c JOIN usuario u ON u.id = c.autor_id
      WHERE c.audiencia IN ($marcadores) ORDER BY c.creado_en DESC LIMIT 3",
    $audiencias
);
$accesos = array_slice(array_filter(MENUS[$yo['rol']], fn ($k) => $k !== 'inicio', ARRAY_FILTER_USE_KEY), 0, 4, true);
?>
<h2 class="saludo">¡Hola, <?= e($yo['nombre']) ?>!</h2>
<p class="texto-suave">Panel de <?= e(mb_strtolower(NOMBRES_ROL[$yo['rol']])) ?> · <?= e(fecha_larga(date('Y-m-d'))) ?></p>

<dl class="indicadores">
    <?php foreach ($indicadores as [$texto, $numero, $color]): ?>
    <div class="indicador <?= e($color) ?>">
        <dt><?= e($texto) ?></dt>
        <dd><?= e($numero) ?></dd>
    </div>
    <?php endforeach; ?>
</dl>

<h2 class="h3">Accesos rápidos</h2>
<nav class="accesos" aria-label="Accesos rápidos">
    <?php foreach ($accesos as [$texto, $icono, $ruta]): ?>
    <a class="acceso-rapido" href="<?= url($ruta) ?>"><i class="ph ph-<?= $icono ?>" aria-hidden="true"></i><?= e($texto) ?></a>
    <?php endforeach; ?>
</nav>

<section class="tarjeta" aria-labelledby="titulo-comunicados">
    <h2 id="titulo-comunicados" class="h3"><i class="ph ph-megaphone" aria-hidden="true"></i> Comunicados</h2>
    <?php if ($comunicados): ?>
    <ul class="lista-simple">
        <?php foreach ($comunicados as $c): ?>
        <li>
            <p class="meta"><?= e(fecha_corta($c['creado_en'])) ?> · <?= e(nombre_completo($c)) ?></p>
            <h3 class="h4"><?= e($c['titulo']) ?></h3>
            <p class="texto-suave texto-pequeno"><?= nl2br(e($c['cuerpo'])) ?></p>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php else: ?>
    <p class="texto-suave">No hay comunicados.</p>
    <?php endif; ?>
</section>
