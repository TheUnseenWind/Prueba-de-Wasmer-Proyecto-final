<?php
require __DIR__ . '/includes/app.php';

$yo = requiere_rol();
$titulo = 'Mi perfil';
$seccion = 'perfil';
$errores = [];

$extra = match ($yo['rol']) {
    'estudiante'  => fila('SELECT carrera, semestre FROM estudiante WHERE usuario_id = ?', [$yo['id']]) ?? [],
    'tutor'       => fila('SELECT especialidad, descripcion FROM tutor WHERE usuario_id = ?', [$yo['id']]) ?? [],
    'coordinador' => fila('SELECT departamento FROM coordinador WHERE usuario_id = ?', [$yo['id']]) ?? [],
    default       => [],
};

if (es_post()) {
    verificar_csrf();
    $accion = entrada('accion');

    if ($accion === 'datos') {
        $nombre = entrada('nombre');
        $apellido = entrada('apellido');
        $telefono = entrada('telefono');

        if ($nombre === '' || $apellido === '') {
            $errores['nombre'] = 'El nombre y el apellido no pueden quedar vacíos.';
        }
        if ($telefono !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $telefono)) {
            $errores['telefono'] = 'Escribe el teléfono solo con números, por ejemplo 6123-4567.';
        }
        $semestre = entrada('semestre') === '' ? null : entero(entrada('semestre'));
        if ($yo['rol'] === 'estudiante' && $semestre !== null && ($semestre < 1 || $semestre > 12)) {
            $errores['semestre'] = 'El semestre debe estar entre 1 y 12.';
        }

        if (!$errores) {
            consulta('UPDATE usuario SET nombre = ?, apellido = ?, telefono = ? WHERE id = ?', [$nombre, $apellido, $telefono ?: null, $yo['id']]);
            if ($yo['rol'] === 'estudiante') {
                consulta('UPDATE estudiante SET carrera = ?, semestre = ? WHERE usuario_id = ?', [entrada('carrera') ?: null, $semestre, $yo['id']]);
            } elseif ($yo['rol'] === 'tutor') {
                consulta('UPDATE tutor SET especialidad = ?, descripcion = ? WHERE usuario_id = ?', [entrada('especialidad') ?: null, entrada('descripcion') ?: null, $yo['id']]);
            } elseif ($yo['rol'] === 'coordinador') {
                consulta('UPDATE coordinador SET departamento = ? WHERE usuario_id = ?', [entrada('departamento') ?: null, $yo['id']]);
            }
            registrar_bitacora('Actualizó su perfil');
            avisar('exito', 'Perfil actualizado.');
            recargar();
        }
    }

    if ($accion === 'clave') {
        $actual = $_POST['actual'] ?? '';
        $nueva = $_POST['nueva'] ?? '';
        if (!password_verify($actual, $yo['contrasena'])) {
            $errores['actual'] = 'La contraseña actual no es correcta.';
        } elseif (mb_strlen($nueva) < 8) {
            $errores['nueva'] = 'La nueva contraseña debe tener al menos 8 caracteres.';
        } elseif ($nueva !== ($_POST['repetir'] ?? '')) {
            $errores['repetir'] = 'Las contraseñas nuevas no coinciden.';
        }

        if (!$errores) {
            consulta('UPDATE usuario SET contrasena = ? WHERE id = ?', [password_hash($nueva, PASSWORD_DEFAULT), $yo['id']]);
            registrar_bitacora('Cambió su contraseña');
            avisar('exito', 'Contraseña actualizada.');
            recargar();
        }
    }
}

$v = fn (string $campo, $defecto = '') => es_post() && entrada('accion') === 'datos' ? entrada($campo) : ($defecto ?? '');

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<div class="rejilla rejilla-2">
    <form class="tarjeta formulario" method="post" data-validar aria-labelledby="titulo-datos">
        <h2 id="titulo-datos">Datos personales</h2>
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="datos">
        <div class="rejilla rejilla-2">
            <div class="campo">
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" required maxlength="60" autocomplete="given-name" value="<?= e($v('nombre', $yo['nombre'])) ?>"<?= atributos_error($errores, 'nombre') ?>>
            </div>
            <div class="campo">
                <label for="apellido">Apellido</label>
                <input type="text" id="apellido" name="apellido" required maxlength="60" autocomplete="family-name" value="<?= e($v('apellido', $yo['apellido'])) ?>">
            </div>
        </div>
        <?= mensaje_error($errores, 'nombre') ?>
        <div class="campo">
            <label for="correo">Correo institucional</label>
            <input type="email" id="correo" value="<?= e($yo['correo']) ?>" disabled aria-describedby="ayuda-correo">
            <p class="ayuda" id="ayuda-correo">Solo el administrador puede cambiar el correo.</p>
        </div>
        <div class="campo">
            <label for="telefono">Teléfono</label>
            <input type="tel" id="telefono" name="telefono" maxlength="20" autocomplete="tel" placeholder="6000-0000" value="<?= e($v('telefono', $yo['telefono'])) ?>"<?= atributos_error($errores, 'telefono') ?>>
            <?= mensaje_error($errores, 'telefono') ?>
        </div>

        <?php if ($yo['rol'] === 'estudiante'): ?>
        <div class="rejilla rejilla-2">
            <div class="campo">
                <label for="carrera">Carrera</label>
                <input type="text" id="carrera" name="carrera" maxlength="120" value="<?= e($v('carrera', $extra['carrera'] ?? '')) ?>">
            </div>
            <div class="campo">
                <label for="semestre">Semestre</label>
                <input type="number" id="semestre" name="semestre" min="1" max="12" value="<?= e($v('semestre', $extra['semestre'] ?? '')) ?>"<?= atributos_error($errores, 'semestre') ?>>
                <?= mensaje_error($errores, 'semestre') ?>
            </div>
        </div>
        <?php elseif ($yo['rol'] === 'tutor'): ?>
        <div class="campo">
            <label for="especialidad">Especialidad</label>
            <input type="text" id="especialidad" name="especialidad" maxlength="120" value="<?= e($v('especialidad', $extra['especialidad'] ?? '')) ?>">
        </div>
        <div class="campo">
            <label for="descripcion">Descripción breve</label>
            <textarea id="descripcion" name="descripcion" maxlength="255" rows="3"><?= e($v('descripcion', $extra['descripcion'] ?? '')) ?></textarea>
        </div>
        <?php elseif ($yo['rol'] === 'coordinador'): ?>
        <div class="campo">
            <label for="departamento">Departamento</label>
            <input type="text" id="departamento" name="departamento" maxlength="120" value="<?= e($v('departamento', $extra['departamento'] ?? '')) ?>">
        </div>
        <?php endif; ?>

        <p class="texto-suave texto-pequeno">Rol: <strong><?= e(NOMBRES_ROL[$yo['rol']]) ?></strong></p>
        <div><button type="submit" class="boton"><i class="ph ph-floppy-disk" aria-hidden="true"></i>Guardar cambios</button></div>
    </form>

    <form class="tarjeta formulario" method="post" data-validar aria-labelledby="titulo-clave">
        <h2 id="titulo-clave">Cambiar contraseña</h2>
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="clave">
        <div class="campo">
            <label for="actual">Contraseña actual</label>
            <input type="password" id="actual" name="actual" required autocomplete="current-password"<?= atributos_error($errores, 'actual') ?>>
            <?= mensaje_error($errores, 'actual') ?>
        </div>
        <div class="campo">
            <label for="nueva">Nueva contraseña</label>
            <input type="password" id="nueva" name="nueva" required minlength="8" autocomplete="new-password"<?= atributos_error($errores, 'nueva') ?>>
            <?= mensaje_error($errores, 'nueva') ?>
        </div>
        <div class="campo">
            <label for="repetir">Confirmar nueva contraseña</label>
            <input type="password" id="repetir" name="repetir" required minlength="8" autocomplete="new-password"<?= atributos_error($errores, 'repetir') ?>>
            <?= mensaje_error($errores, 'repetir') ?>
        </div>
        <div><button type="submit" class="boton boton-claro"><i class="ph ph-key" aria-hidden="true"></i>Cambiar contraseña</button></div>
    </form>
</div>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
