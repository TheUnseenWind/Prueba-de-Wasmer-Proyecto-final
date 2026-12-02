<?php
require __DIR__ . '/includes/app.php';

$titulo = '¿Cómo funciona?';
$pagina = 'como';
require RAIZ . '/includes/plantillas/publica_inicio.php';
?>
<section class="seccion">
    <div class="contenedor seccion-angosta">
        <h1>¿Cómo funciona?</h1>
        <p class="subtitulo">Cuatro pasos para conseguir tu tutoría.</p>
        <ol class="pasos">
            <li class="tarjeta">
                <h2 class="h3">Inicia sesión</h2>
                <p class="texto-suave">Entra con tu cuenta institucional @utp.ac.pa o crea una si eres estudiante.</p>
            </li>
            <li class="tarjeta">
                <h2 class="h3">Busca tutorías</h2>
                <p class="texto-suave">Filtra por asignatura, modalidad, tutor y fecha.</p>
            </li>
            <li class="tarjeta">
                <h2 class="h3">Solicita el cupo</h2>
                <p class="texto-suave">El sistema comprueba que el horario siga disponible y que no choque con otra solicitud tuya.</p>
            </li>
            <li class="tarjeta">
                <h2 class="h3">Recibe la confirmación</h2>
                <p class="texto-suave">El tutor acepta o rechaza y te llega una notificación. Después puedes valorar la sesión.</p>
            </li>
        </ol>
    </div>
</section>
<?php require RAIZ . '/includes/plantillas/publica_fin.php'; ?>
