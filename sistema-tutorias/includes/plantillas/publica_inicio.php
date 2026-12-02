<?php
$enlaces_publicos = [
    'inicio'    => ['Inicio', 'index.php'],
    'como'      => ['¿Cómo funciona?', 'como-funciona.php'],
    'noticias'  => ['Noticias y eventos', 'noticias.php'],
    'acerca'    => ['Acerca de', 'acerca.php'],
    'preguntas' => ['Preguntas frecuentes', 'preguntas.php'],
    'contacto'  => ['Contacto', 'contacto.php'],
];
$sesion_abierta = usuario_actual();
require RAIZ . '/includes/plantillas/head.php';
?>
<body class="publico">
<a class="saltar" href="#contenido">Saltar al contenido principal</a>

<header class="cabecera-publica">
    <div class="contenedor cabecera-fila">
        <a class="marca" href="<?= url('index.php') ?>">
            <span class="logo" aria-hidden="true">UTP</span>
            <span>UTP Tutorías</span>
        </a>
        <button type="button" class="boton-icono solo-movil" aria-expanded="false" aria-controls="nav-publica" data-alternar-nav>
            <i class="ph ph-list" aria-hidden="true"></i>
            <span class="visualmente-oculto">Abrir menú del sitio</span>
        </button>
        <nav id="nav-publica" class="nav-publica" aria-label="Sitio público">
            <ul>
                <?php foreach ($enlaces_publicos as $clave => [$texto, $ruta]): ?>
                <li><a href="<?= url($ruta) ?>"<?= ($pagina ?? '') === $clave ? ' aria-current="page"' : '' ?>><?= e($texto) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <div class="nav-acciones">
                <?php if ($sesion_abierta && $sesion_abierta['rol'] !== 'pendiente'): ?>
                <a class="boton" href="<?= url(inicio_de_rol($sesion_abierta['rol'])) ?>">Ir a mi panel</a>
                <?php else: ?>
                <a class="boton boton-claro" href="<?= url('login.php') ?>">Iniciar sesión</a>
                <a class="boton" href="<?= url('registro.php') ?>">Crear cuenta</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>

<main id="contenido" tabindex="-1">
<?php if ($avisos_arriba ?? true): ?>
<div class="contenedor"><?php require RAIZ . '/includes/plantillas/avisos.php'; ?></div>
<?php endif; ?>
