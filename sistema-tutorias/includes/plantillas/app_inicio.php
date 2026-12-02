<?php
$menu = MENUS[$yo['rol']] ?? [];
$nombre_rol = NOMBRES_ROL[$yo['rol']] ?? '';
$no_leidas = (int) valor('SELECT COUNT(*) FROM notificacion WHERE usuario_id = ? AND leida = 0', [$yo['id']]);
$ultimas = filas('SELECT * FROM notificacion WHERE usuario_id = ? ORDER BY creada_en DESC, id DESC LIMIT 6', [$yo['id']]);

$migas = [$nombre_rol];
if ($seccion !== 'inicio') {
    $migas[] = ['Inicio', $menu['inicio'][2] ?? ''];
}
$migas[] = $titulo;
if (!empty($migas_extra)) {
    array_splice($migas, -1, 1, [[$titulo, $menu[$seccion][2] ?? ''], $migas_extra]);
}

require RAIZ . '/includes/plantillas/head.php';
?>
<body class="app">
<a class="saltar" href="#contenido">Saltar al contenido principal</a>

<div class="app-marco">
    <aside id="menu-lateral" class="menu-lateral" aria-label="Menú principal">
        <div class="menu-marca">
            <span class="logo" aria-hidden="true">UTP</span>
            <span>UTP Tutorías</span>
            <button type="button" class="boton-icono solo-movil menu-cerrar" data-cerrar-menu>
                <i class="ph ph-x" aria-hidden="true"></i>
                <span class="visualmente-oculto">Cerrar menú</span>
            </button>
        </div>
        <p class="menu-rol"><?= e($nombre_rol) ?></p>
        <nav aria-label="Secciones de <?= e(mb_strtolower($nombre_rol)) ?>">
            <ul>
                <?php foreach ($menu as $clave => [$texto, $icono, $ruta]): ?>
                <li>
                    <a href="<?= url($ruta) ?>"<?= $clave === $seccion ? ' aria-current="page"' : '' ?>>
                        <i class="ph ph-<?= $icono ?>" aria-hidden="true"></i><?= e($texto) ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <form class="menu-salir" method="post" action="<?= url('salir.php') ?>" data-salir>
            <?= campo_csrf() ?>
            <button type="submit"><i class="ph ph-sign-out" aria-hidden="true"></i>Cerrar sesión</button>
        </form>
    </aside>
    <div class="menu-fondo" data-cerrar-menu hidden></div>

    <div class="app-principal">
        <header class="barra-superior">
            <button type="button" class="boton-icono solo-movil" aria-expanded="false" aria-controls="menu-lateral" data-abrir-menu>
                <i class="ph ph-list" aria-hidden="true"></i>
                <span class="visualmente-oculto">Abrir menú</span>
            </button>
            <div class="barra-titulo">
                <nav class="migas" aria-label="Ruta de navegación">
                    <ol>
                        <?php foreach ($migas as $i => $miga): ?>
                        <li><?php if (is_array($miga) && $miga[1]): ?><a href="<?= url($miga[1]) ?>"><?= e($miga[0]) ?></a><?php elseif ($i === count($migas) - 1): ?><span aria-current="page"><?= e(is_array($miga) ? $miga[0] : $miga) ?></span><?php else: ?><?= e(is_array($miga) ? $miga[0] : $miga) ?><?php endif; ?></li>
                        <?php endforeach; ?>
                    </ol>
                </nav>
                <h1><?= e($titulo) ?></h1>
            </div>

            <div class="barra-usuario">
                <div class="notificaciones">
                    <button type="button" class="boton-icono campana" aria-expanded="false" aria-controls="panel-notificaciones" data-alternar-notificaciones>
                        <i class="ph ph-bell" aria-hidden="true"></i>
                        <span class="visualmente-oculto">Notificaciones<?= $no_leidas ? ', ' . $no_leidas . ' sin leer' : '' ?></span>
                        <?php if ($no_leidas): ?><span class="contador" aria-hidden="true"><?= $no_leidas ?></span><?php endif; ?>
                    </button>
                    <div id="panel-notificaciones" class="panel-notificaciones" hidden>
                        <div class="panel-cabecera">
                            <h2>Notificaciones</h2>
                            <?php if ($no_leidas): ?>
                            <form method="post" action="<?= url('notificaciones.php') ?>">
                                <?= campo_csrf() ?>
                                <input type="hidden" name="accion" value="todas">
                                <input type="hidden" name="volver" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                                <button type="submit" class="enlace">Marcar todas como leídas</button>
                            </form>
                            <?php endif; ?>
                        </div>
                        <?php if ($ultimas): ?>
                        <ul class="lista-notificaciones">
                            <?php foreach ($ultimas as $n): ?>
                            <li class="<?= $n['leida'] ? '' : 'no-leida' ?>">
                                <?php if (!$n['leida']): ?><span class="visualmente-oculto">Sin leer: </span><?php endif; ?>
                                <?= e($n['mensaje']) ?>
                                <time datetime="<?= e($n['creada_en']) ?>"><?= e(fecha_hora($n['creada_en'])) ?></time>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php else: ?>
                        <p class="panel-vacio">No tienes notificaciones.</p>
                        <?php endif; ?>
                        <a class="panel-pie" href="<?= url('notificaciones.php') ?>">Ver todas</a>
                    </div>
                </div>

                <div class="usuario">
                    <span class="avatar" aria-hidden="true"><?= e(mb_substr($yo['nombre'], 0, 1)) ?></span>
                    <div class="usuario-datos">
                        <span class="usuario-nombre"><?= e(nombre_completo($yo)) ?></span>
                        <a href="<?= url('perfil.php') ?>">Mi perfil</a>
                    </div>
                </div>
            </div>
        </header>

        <main id="contenido" class="contenido" tabindex="-1">
            <?php require RAIZ . '/includes/plantillas/avisos.php'; ?>
