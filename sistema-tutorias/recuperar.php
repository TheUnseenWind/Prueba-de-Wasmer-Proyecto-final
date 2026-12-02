<?php
require __DIR__ . '/includes/app.php';

$titulo = 'Recuperar contraseña';
$correo = '';
$error = '';

if (es_post()) {
    verificar_csrf();
    $correo = mb_strtolower(entrada('correo'));

    if (!correo_institucional($correo)) {
        $error = 'Escribe tu correo institucional (@utp.ac.pa).';
    } else {
        $u = fila('SELECT id, correo, activo FROM usuario WHERE correo = ?', [$correo]);
        $mensaje = 'Si el correo está registrado, te enviamos un enlace para restablecer la contraseña. El enlace vence en 30 minutos.';

        if ($u && $u['activo']) {
            $token = bin2hex(random_bytes(32));
            consulta('UPDATE recuperacion SET usado = 1 WHERE usuario_id = ?', [$u['id']]);
            consulta(
                'INSERT INTO recuperacion (usuario_id, token_hash, expira_en) VALUES (?, ?, NOW() + INTERVAL 30 MINUTE)',
                [$u['id'], hash('sha256', $token)]
            );
            registrar_bitacora('Solicitó recuperar la contraseña', $u);

            // Sin servidor de correo en el entorno local, el enlace se muestra aquí mismo.
            if (MODO_LOCAL) {
                $enlace = url('restablecer.php?token=' . $token);
                $mensaje .= ' <strong>Modo local:</strong> <a href="' . e($enlace) . '">abrir el enlace de recuperación</a>.';
            }
        }

        // El mensaje es el mismo exista o no la cuenta, para no revelar qué correos están registrados.
        avisar('info', $mensaje);
        redirigir('login.php');
    }
}

require RAIZ . '/includes/plantillas/acceso_inicio.php';
?>
        <h1>Recuperar contraseña</h1>
        <p class="subtitulo texto-suave">Te enviaremos un enlace a tu correo institucional</p>

        <?php if ($error): ?>
        <div class="aviso aviso-error" role="alert"><i class="ph ph-warning-circle" aria-hidden="true"></i><p><?= e($error) ?></p></div>
        <?php endif; ?>

        <form class="formulario" method="post" data-validar>
            <?= campo_csrf() ?>
            <div class="campo">
                <label for="correo">Correo UTP</label>
                <input type="email" id="correo" name="correo" required autocomplete="email" placeholder="nombre.apellido@utp.ac.pa" value="<?= e($correo) ?>">
            </div>
            <button type="submit" class="boton boton-bloque">Enviar enlace</button>
        </form>
        <p class="acceso-enlaces"><a href="<?= url('login.php') ?>">Volver al inicio de sesión</a></p>
<?php require RAIZ . '/includes/plantillas/acceso_fin.php'; ?>
