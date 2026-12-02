<?php
require __DIR__ . '/includes/app.php';

$titulo = 'Contacto';
$pagina = 'contacto';
$errores = [];
$datos = ['nombre' => '', 'correo' => '', 'mensaje' => ''];

if (es_post()) {
    verificar_csrf();
    $datos = ['nombre' => entrada('nombre'), 'correo' => entrada('correo'), 'mensaje' => entrada('mensaje')];

    if ($datos['nombre'] === '') {
        $errores['nombre'] = 'Escribe tu nombre.';
    }
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores['correo'] = 'Escribe un correo válido para poder responderte.';
    }
    if (mb_strlen($datos['mensaje']) < 10) {
        $errores['mensaje'] = 'Cuéntanos un poco más (mínimo 10 caracteres).';
    }

    if (!$errores) {
        consulta(
            'INSERT INTO mensaje_contacto (nombre, correo, mensaje) VALUES (?, ?, ?)',
            [mb_substr($datos['nombre'], 0, 120), mb_substr($datos['correo'], 0, 120), $datos['mensaje']]
        );
        avisar('exito', 'Mensaje enviado. Te responderemos por correo en horario de oficina.');
        recargar();
    }
}

require RAIZ . '/includes/plantillas/publica_inicio.php';
?>
<section class="seccion">
    <div class="contenedor rejilla rejilla-2">
        <div>
            <h1>Contacto</h1>
            <p class="subtitulo">Coordinación del Programa de Tutorías · FISC</p>
            <ul class="datos-contacto">
                <li><i class="ph ph-envelope" aria-hidden="true"></i><a href="mailto:tutorias.fisc@utp.ac.pa">tutorias.fisc@utp.ac.pa</a></li>
                <li><i class="ph ph-map-pin" aria-hidden="true"></i>Campus Víctor Levi Sasso, Edificio 3</li>
                <li><i class="ph ph-clock" aria-hidden="true"></i>Lunes a viernes, 8:00 a. m. – 4:00 p. m.</li>
            </ul>
        </div>

        <form class="tarjeta formulario" method="post" data-validar aria-labelledby="titulo-contacto">
            <h2 id="titulo-contacto">Escríbenos</h2>
            <?= campo_csrf() ?>
            <div class="campo">
                <label for="nombre">Nombre <span class="obligatorio" aria-hidden="true">*</span></label>
                <input type="text" id="nombre" name="nombre" required maxlength="120" autocomplete="name" value="<?= e($datos['nombre']) ?>"<?= atributos_error($errores, 'nombre') ?>>
                <?= mensaje_error($errores, 'nombre') ?>
            </div>
            <div class="campo">
                <label for="correo">Correo <span class="obligatorio" aria-hidden="true">*</span></label>
                <input type="email" id="correo" name="correo" required maxlength="120" autocomplete="email" value="<?= e($datos['correo']) ?>"<?= atributos_error($errores, 'correo') ?>>
                <?= mensaje_error($errores, 'correo') ?>
            </div>
            <div class="campo">
                <label for="mensaje">Mensaje <span class="obligatorio" aria-hidden="true">*</span></label>
                <textarea id="mensaje" name="mensaje" rows="5" required minlength="10"<?= atributos_error($errores, 'mensaje') ?>><?= e($datos['mensaje']) ?></textarea>
                <?= mensaje_error($errores, 'mensaje') ?>
            </div>
            <p class="ayuda texto-suave texto-pequeno">Los campos con <span class="obligatorio">*</span> son obligatorios.</p>
            <button type="submit" class="boton">Enviar mensaje</button>
        </form>
    </div>
</section>
<?php require RAIZ . '/includes/plantillas/publica_fin.php'; ?>
