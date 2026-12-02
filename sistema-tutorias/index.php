<?php
require __DIR__ . '/includes/app.php';

$titulo = 'Inicio';
$pagina = 'inicio';

$tutorias_proximas = (int) valor(
    "SELECT COUNT(*) FROM tutoria t JOIN tutor tu ON tu.usuario_id = t.tutor_id
      WHERE t.estado = 'publicada' AND tu.estado = 'aprobado'
        AND t.fecha BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY"
);
$tutores_activos = (int) valor(
    "SELECT COUNT(*) FROM tutor t JOIN usuario u ON u.id = t.usuario_id WHERE t.estado = 'aprobado' AND u.activo = 1"
);
$materias = (int) valor('SELECT COUNT(*) FROM materia WHERE activa = 1');

require RAIZ . '/includes/plantillas/publica_inicio.php';
?>
<section class="portada" aria-labelledby="titulo-portada">
    <div class="contenedor portada-fila">
        <div>
            <span class="etiqueta-portada">Programa de Tutorías Académicas · FISC</span>
            <h1 id="titulo-portada">Encuentra la tutoría que encaja con tu horario</h1>
            <p>Busca por asignatura, modalidad o tutor, solicita tu cupo y recibe la confirmación en la plataforma.</p>
            <div class="acciones">
                <a class="boton boton-claro" href="<?= url('registro.php') ?>">Crear cuenta</a>
                <a class="boton boton-borde-blanco" href="<?= url('login.php') ?>">Iniciar sesión</a>
            </div>
        </div>
        <ul class="pasos-portada">
            <li><i class="ph ph-magnifying-glass" aria-hidden="true"></i><strong>Busca</strong>Filtra por materia, horario y modalidad.</li>
            <li><i class="ph ph-calendar-check" aria-hidden="true"></i><strong>Reserva</strong>Solicita tu cupo sin choques de horario.</li>
            <li><i class="ph ph-bell-ringing" aria-hidden="true"></i><strong>Recibe avisos</strong>Te notificamos cada cambio.</li>
            <li><i class="ph ph-star" aria-hidden="true"></i><strong>Valora</strong>Califica la sesión al terminar.</li>
        </ul>
    </div>
</section>

<section class="seccion" aria-labelledby="titulo-cifras">
    <div class="contenedor">
        <h2 id="titulo-cifras" class="visualmente-oculto">El programa en cifras</h2>
        <div class="rejilla rejilla-3">
            <div class="tarjeta">
                <p class="cifra"><?= $tutorias_proximas ?></p>
                <p class="texto-suave">tutorías programadas en los próximos 7 días</p>
            </div>
            <div class="tarjeta">
                <p class="cifra"><?= $tutores_activos ?></p>
                <p class="texto-suave">tutores activos</p>
            </div>
            <div class="tarjeta">
                <p class="cifra"><?= $materias ?></p>
                <p class="texto-suave">asignaturas con tutoría</p>
            </div>
        </div>
    </div>
</section>
<?php require RAIZ . '/includes/plantillas/publica_fin.php'; ?>
