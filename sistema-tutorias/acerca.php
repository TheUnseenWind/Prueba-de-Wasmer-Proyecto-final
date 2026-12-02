<?php
require __DIR__ . '/includes/app.php';

$titulo = 'Acerca del programa';
$pagina = 'acerca';
require RAIZ . '/includes/plantillas/publica_inicio.php';
?>
<section class="seccion">
    <div class="contenedor seccion-angosta">
        <h1>Acerca del programa</h1>
        <p>El Programa de Tutorías Académicas de la Facultad de Ingeniería de Sistemas Computacionales conecta a estudiantes que necesitan apoyo con tutores: estudiantes de semestres avanzados, egresados y docentes.</p>
        <p>Antes, buena parte de la organización se hacía por chats y listas compartidas. Esta plataforma reúne en un solo lugar la búsqueda y solicitud de sesiones, la disponibilidad de los tutores y la supervisión y los reportes del programa.</p>

        <h2 class="espacio-arriba">Quién participa</h2>
        <div class="rejilla rejilla-2">
            <div class="tarjeta"><h3>Estudiantes</h3><p class="texto-suave">Buscan tutorías, reservan su cupo, cancelan con tiempo y valoran cada sesión.</p></div>
            <div class="tarjeta"><h3>Tutores</h3><p class="texto-suave">Publican su disponibilidad, aceptan o rechazan solicitudes y registran la asistencia.</p></div>
            <div class="tarjeta"><h3>Coordinación</h3><p class="texto-suave">Aprueba tutores, interviene en reservas con problemas y saca los reportes del periodo.</p></div>
            <div class="tarjeta"><h3>Administración</h3><p class="texto-suave">Mantiene las cuentas, los roles, los catálogos y los parámetros del servicio.</p></div>
        </div>
    </div>
</section>
<?php require RAIZ . '/includes/plantillas/publica_fin.php'; ?>
