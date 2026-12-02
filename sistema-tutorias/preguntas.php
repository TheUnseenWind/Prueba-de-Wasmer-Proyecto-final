<?php
require __DIR__ . '/includes/app.php';

$titulo = 'Preguntas frecuentes';
$pagina = 'preguntas';

$plazo = parametro('plazo_cancelacion');
$maximo = parametro('max_solicitudes');

$preguntas = [
    '¿Quién puede usar la plataforma?' => 'Toda la comunidad universitaria con correo @utp.ac.pa. Los estudiantes se registran solos; a los tutores, coordinadores y administradores los registra el administrador.',
    '¿Puedo cancelar una tutoría?' => "Sí, desde «Mis solicitudes», hasta {$plazo} horas antes de la sesión. El cupo se libera y se avisa al tutor.",
    '¿Cuántas solicitudes activas puedo tener?' => "Hasta {$maximo} a la vez, entre pendientes y confirmadas.",
    '¿Qué pasa si el tutor rechaza mi solicitud?' => 'Recibes una notificación con el motivo y puedes elegir otra sesión.',
    'Olvidé mi contraseña' => 'En la pantalla de inicio de sesión usa «¿Olvidaste tu contraseña?» y te llegará un enlace a tu correo institucional.',
    '¿Por qué no puedo entrar después de varios intentos?' => 'Por seguridad, después de tres contraseñas incorrectas seguidas la cuenta queda bloqueada durante cinco minutos.',
];

require RAIZ . '/includes/plantillas/publica_inicio.php';
?>
<section class="seccion">
    <div class="contenedor seccion-angosta">
        <h1>Preguntas frecuentes</h1>
        <p class="subtitulo">Si tu duda no aparece aquí, escríbenos desde <a href="<?= url('contacto.php') ?>">Contacto</a>.</p>
        <?php foreach ($preguntas as $pregunta => $respuesta): ?>
        <details class="pregunta">
            <summary><?= e($pregunta) ?></summary>
            <p><?= e($respuesta) ?></p>
        </details>
        <?php endforeach; ?>
    </div>
</section>
<?php require RAIZ . '/includes/plantillas/publica_fin.php'; ?>
