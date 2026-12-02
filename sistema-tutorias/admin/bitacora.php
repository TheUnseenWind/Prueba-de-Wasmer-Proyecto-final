<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('administrador');
$titulo = 'Bitácoras';
$seccion = 'bitacora';

const POR_PAGINA = 25;
$buscar = get('q');
$pagina = max(1, entero(get('pagina')) ?: 1);

$condicion = '';
$parametros = [];
if ($buscar !== '') {
    $condicion = 'WHERE correo LIKE ? OR accion LIKE ?';
    $parametros = ["%$buscar%", "%$buscar%"];
}

$total = (int) valor("SELECT COUNT(*) FROM bitacora $condicion", $parametros);
$paginas = max(1, (int) ceil($total / POR_PAGINA));
$pagina = min($pagina, $paginas);
$desde = ($pagina - 1) * POR_PAGINA;

$registros = filas("SELECT * FROM bitacora $condicion ORDER BY creado_en DESC, id DESC LIMIT " . POR_PAGINA . " OFFSET $desde", $parametros);

$enlace = fn ($p) => url('admin/bitacora.php?' . http_build_query(array_filter(['q' => $buscar, 'pagina' => $p])));

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<form class="tarjeta filtros filtros-4" method="get" role="search" aria-label="Buscar en la bitácora">
    <div class="campo"><label for="q">Buscar usuario o acción</label><input type="search" id="q" name="q" value="<?= e($buscar) ?>" placeholder="Ej.: rol, coord@utp.ac.pa"></div>
    <div><button type="submit" class="boton">Buscar</button></div>
</form>

<div class="tabla-contenedor" role="region" aria-labelledby="cap-bitacora" tabindex="0">
    <table class="tabla-ancha">
        <caption id="cap-bitacora"><?= $total ?> registro(s)<?= $buscar !== '' ? ' para «' . e($buscar) . '»' : '' ?></caption>
        <thead><tr><th scope="col">Fecha y hora</th><th scope="col">Usuario</th><th scope="col">Acción realizada</th><th scope="col">IP</th></tr></thead>
        <tbody>
            <?php foreach ($registros as $r): ?>
            <tr>
                <td><time datetime="<?= e($r['creado_en']) ?>"><?= e(fecha_hora($r['creado_en'])) ?></time></td>
                <th scope="row"><?= e($r['correo']) ?></th>
                <td><?= e($r['accion']) ?></td>
                <td class="texto-suave"><?= e($r['ip'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$registros): ?><tr><td colspan="4" class="vacio">No hay registros.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($paginas > 1): ?>
<nav class="paginacion" aria-label="Páginas de la bitácora">
    <?php if ($pagina > 1): ?><a class="boton boton-claro boton-pequeno" href="<?= e($enlace($pagina - 1)) ?>">← Anterior</a><?php endif; ?>
    <span class="texto-suave texto-pequeno centrado-vertical">Página <?= $pagina ?> de <?= $paginas ?></span>
    <?php if ($pagina < $paginas): ?><a class="boton boton-claro boton-pequeno" href="<?= e($enlace($pagina + 1)) ?>">Siguiente →</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
