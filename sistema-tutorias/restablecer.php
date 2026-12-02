<?php
require __DIR__ . '/includes/app.php';

$titulo = 'Nueva contraseña';
$token = get('token', entrada('token'));
$errores = [];

$solicitud = $token === '' ? null : fila(
    'SELECT r.*, u.correo FROM recuperacion r JOIN usuario u ON u.id = r.usuario_id
      WHERE r.token_hash = ? AND r.usado = 0 AND r.expira_en > NOW()',
    [hash('sha256', $token)]
);

if (!$solicitud) {
    avisar('error', 'El enlace de recuperación no es válido o ya venció. Pide uno nuevo.');
    redirigir('recuperar.php');
}

if (es_post()) {
    verificar_csrf();
    $clave = $_POST['contrasena'] ?? '';
    if (mb_strlen($clave) < 8) {
        $errores['contrasena'] = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($clave !== ($_POST['repetir'] ?? '')) {
        $errores['repetir'] = 'Las contraseñas no coinciden.';
    }

    if (!$errores) {
        consulta(
            'UPDATE usuario SET contrasena = ?, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?',
            [password_hash($clave, PASSWORD_DEFAULT), $solicitud['usuario_id']]
        );
        consulta('UPDATE recuperacion SET usado = 1 WHERE id = ?', [$solicitud['id']]);
        registrar_bitacora('Restableció su contraseña con un enlace de recuperación', ['id' => $solicitud['usuario_id'], 'correo' => $solicitud['correo']]);
        avisar('exito', 'Contraseña actualizada. Ya puedes iniciar sesión.');
        redirigir('login.php');
    }
}

require RAIZ . '/includes/plantillas/acceso_inicio.php';
?>
        <h1>Nueva contraseña</h1>
        <p class="subtitulo texto-suave">Para la cuenta <?= e($solicitud['correo']) ?></p>
        <form class="formulario" method="post" data-validar>
            <?= campo_csrf() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <div class="campo">
                <label for="contrasena">Nueva contraseña</label>
                <input type="password" id="contrasena" name="contrasena" required minlength="8" autocomplete="new-password"<?= atributos_error($errores, 'contrasena') ?>>
                <?= mensaje_error($errores, 'contrasena') ?>
            </div>
            <div class="campo">
                <label for="repetir">Repite la contraseña</label>
                <input type="password" id="repetir" name="repetir" required minlength="8" autocomplete="new-password"<?= atributos_error($errores, 'repetir') ?>>
                <?= mensaje_error($errores, 'repetir') ?>
            </div>
            <button type="submit" class="boton boton-bloque">Guardar contraseña</button>
        </form>
<?php require RAIZ . '/includes/plantillas/acceso_fin.php'; ?>
