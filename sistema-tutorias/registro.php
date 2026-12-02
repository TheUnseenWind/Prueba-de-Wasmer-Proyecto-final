<?php
require __DIR__ . '/includes/app.php';

$titulo = 'Crear cuenta de estudiante';
$errores = [];
$d = ['nombre' => '', 'apellido' => '', 'correo' => '', 'carrera' => '', 'semestre' => ''];

if (es_post()) {
    verificar_csrf();
    foreach ($d as $campo => $_) {
        $d[$campo] = entrada($campo);
    }
    $d['correo'] = mb_strtolower($d['correo']);
    $clave = $_POST['contrasena'] ?? '';
    $repetir = $_POST['repetir'] ?? '';

    // CU-1: validaciones del registro
    if ($d['nombre'] === '') {
        $errores['nombre'] = 'Escribe tu nombre.';
    }
    if ($d['apellido'] === '') {
        $errores['apellido'] = 'Escribe tu apellido.';
    }
    if (!correo_institucional($d['correo'])) {
        $errores['correo'] = 'Debes usar tu correo institucional (@utp.ac.pa).';
    } elseif (valor('SELECT COUNT(*) FROM usuario WHERE correo = ?', [$d['correo']])) {
        $errores['correo'] = 'Ya existe una cuenta con este correo. Puedes iniciar sesión.';
    }
    $semestre = entero($d['semestre']);
    if ($d['semestre'] !== '' && ($semestre < 1 || $semestre > 12)) {
        $errores['semestre'] = 'El semestre debe estar entre 1 y 12.';
    }
    if (mb_strlen($clave) < 8) {
        $errores['contrasena'] = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($clave !== $repetir) {
        $errores['repetir'] = 'Las contraseñas no coinciden.';
    }

    if (!$errores) {
        $pdo = bd();
        $pdo->beginTransaction();
        consulta(
            'INSERT INTO usuario (rol_id, nombre, apellido, correo, contrasena) VALUES (1, ?, ?, ?, ?)',
            [$d['nombre'], $d['apellido'], $d['correo'], password_hash($clave, PASSWORD_DEFAULT)]
        );
        $id = (int) $pdo->lastInsertId();
        consulta(
            'INSERT INTO estudiante (usuario_id, carrera, semestre) VALUES (?, ?, ?)',
            [$id, $d['carrera'] ?: null, $semestre ?: null]
        );
        $pdo->commit();

        $nuevo = buscar_usuario($id);
        registrar_bitacora('Registro de nuevo estudiante ' . $d['correo'], $nuevo);
        iniciar_sesion($nuevo);
        avisar('exito', 'Tu cuenta quedó creada. ¡Bienvenido(a) al programa de tutorías!');
        redirigir('estudiante/inicio.php');
    }
}

require RAIZ . '/includes/plantillas/acceso_inicio.php';
?>
        <h1>Registro de estudiante</h1>
        <p class="subtitulo texto-suave">Crea tu cuenta para solicitar tutorías</p>

        <?php if ($errores): ?>
        <div class="aviso aviso-error" role="alert">
            <i class="ph ph-warning-circle" aria-hidden="true"></i>
            <p>Revisa los campos marcados para completar el registro.</p>
        </div>
        <?php endif; ?>

        <form class="formulario" method="post" data-validar>
            <?= campo_csrf() ?>
            <div class="rejilla rejilla-2">
                <div class="campo">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" required maxlength="60" autocomplete="given-name" value="<?= e($d['nombre']) ?>"<?= atributos_error($errores, 'nombre') ?>>
                    <?= mensaje_error($errores, 'nombre') ?>
                </div>
                <div class="campo">
                    <label for="apellido">Apellido</label>
                    <input type="text" id="apellido" name="apellido" required maxlength="60" autocomplete="family-name" value="<?= e($d['apellido']) ?>"<?= atributos_error($errores, 'apellido') ?>>
                    <?= mensaje_error($errores, 'apellido') ?>
                </div>
            </div>
            <div class="campo">
                <label for="correo">Correo institucional</label>
                <input type="email" id="correo" name="correo" required maxlength="120" autocomplete="email" placeholder="nombre.apellido@utp.ac.pa"
                       pattern=".+@utp\.ac\.pa$" data-mensaje-patron="Usa tu correo que termina en @utp.ac.pa." aria-describedby="ayuda-correo<?= isset($errores['correo']) ? ' error-correo' : '' ?>"
                       value="<?= e($d['correo']) ?>"<?= isset($errores['correo']) ? ' aria-invalid="true"' : '' ?>>
                <p class="ayuda" id="ayuda-correo">Solo se aceptan cuentas @utp.ac.pa.</p>
                <?= mensaje_error($errores, 'correo') ?>
            </div>
            <div class="rejilla rejilla-2">
                <div class="campo">
                    <label for="carrera">Carrera</label>
                    <input type="text" id="carrera" name="carrera" maxlength="120" placeholder="Lic. en Ingeniería de Software" value="<?= e($d['carrera']) ?>">
                </div>
                <div class="campo">
                    <label for="semestre">Semestre</label>
                    <input type="number" id="semestre" name="semestre" min="1" max="12" value="<?= e($d['semestre']) ?>"<?= atributos_error($errores, 'semestre') ?>>
                    <?= mensaje_error($errores, 'semestre') ?>
                </div>
            </div>
            <div class="campo">
                <label for="contrasena">Contraseña</label>
                <input type="password" id="contrasena" name="contrasena" required minlength="8" autocomplete="new-password" aria-describedby="ayuda-clave<?= isset($errores['contrasena']) ? ' error-contrasena' : '' ?>"<?= isset($errores['contrasena']) ? ' aria-invalid="true"' : '' ?>>
                <p class="ayuda" id="ayuda-clave">Mínimo 8 caracteres.</p>
                <?= mensaje_error($errores, 'contrasena') ?>
            </div>
            <div class="campo">
                <label for="repetir">Repite la contraseña</label>
                <input type="password" id="repetir" name="repetir" required minlength="8" autocomplete="new-password"<?= atributos_error($errores, 'repetir') ?>>
                <?= mensaje_error($errores, 'repetir') ?>
            </div>
            <button type="submit" class="boton boton-exito boton-bloque">Crear mi cuenta</button>
        </form>
        <p class="acceso-enlaces">¿Ya tienes cuenta? <a href="<?= url('login.php') ?>">Inicia sesión</a></p>
<?php require RAIZ . '/includes/plantillas/acceso_fin.php'; ?>
