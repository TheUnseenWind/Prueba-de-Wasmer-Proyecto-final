<?php
require __DIR__ . '/includes/app.php';

$yo = usuario_actual();
if ($yo && $yo['rol'] !== 'pendiente') {
    redirigir(inicio_de_rol($yo['rol']));
}

$titulo = 'Iniciar sesión';
$correo = '';
$error = '';
const MAX_INTENTOS = 3;
const MINUTOS_BLOQUEO = 5;

if (es_post()) {
    verificar_csrf();
    $correo = mb_strtolower(entrada('correo'));
    $clave = $_POST['contrasena'] ?? '';

    $u = fila(
        'SELECT u.*, r.clave AS rol, t.estado AS estado_tutor
           FROM usuario u JOIN rol r ON r.id = u.rol_id
           LEFT JOIN tutor t ON t.usuario_id = u.id
          WHERE u.correo = ?',
        [$correo]
    );

    if ($u && $u['bloqueado_hasta'] && strtotime($u['bloqueado_hasta']) > time()) {
        $minutos = (int) ceil((strtotime($u['bloqueado_hasta']) - time()) / 60);
        $error = "Por seguridad la cuenta está bloqueada. Intenta de nuevo en {$minutos} minuto(s).";
    } elseif (!$u || !password_verify($clave, $u['contrasena'])) {
        // CU-4, FE 2.2.1 y 2.2.2: se cuentan los intentos fallidos
        if ($u) {
            $intentos = $u['intentos_fallidos'] + 1;
            if ($intentos >= MAX_INTENTOS) {
                consulta(
                    'UPDATE usuario SET intentos_fallidos = 0, bloqueado_hasta = NOW() + INTERVAL ' . MINUTOS_BLOQUEO . ' MINUTE WHERE id = ?',
                    [$u['id']]
                );
                registrar_bitacora('Cuenta bloqueada por ' . MAX_INTENTOS . ' intentos fallidos', $u);
                notificar($u['id'], 'Tu cuenta se bloqueó ' . MINUTOS_BLOQUEO . ' minutos por varios intentos fallidos de inicio de sesión.');
                $error = 'Demasiados intentos fallidos. La cuenta quedó bloqueada ' . MINUTOS_BLOQUEO . ' minutos.';
            } else {
                consulta('UPDATE usuario SET intentos_fallidos = ? WHERE id = ?', [$intentos, $u['id']]);
            }
        }
        $error = $error ?: 'Correo o contraseña incorrectos.';
    } elseif (!$u['activo']) {
        $error = 'Tu cuenta está desactivada. Contacta al administrador.';
    } elseif ($u['rol'] === 'pendiente') {
        $error = 'Tu cuenta aún no tiene un rol asignado por el administrador.';
    } elseif ($u['rol'] === 'tutor' && $u['estado_tutor'] === 'suspendido') {
        $error = 'Tu cuenta de tutor está suspendida. Contacta a la coordinación.';
    } else {
        if (password_needs_rehash($u['contrasena'], PASSWORD_DEFAULT)) {
            consulta('UPDATE usuario SET contrasena = ? WHERE id = ?', [password_hash($clave, PASSWORD_DEFAULT), $u['id']]);
        }
        consulta('UPDATE usuario SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?', [$u['id']]);
        iniciar_sesion($u);
        registrar_bitacora('Inició sesión', $u);
        redirigir(inicio_de_rol($u['rol']));
    }
}

$cuentas = [
    'estudiante@utp.ac.pa' => 'Estudiante',
    'tutor@utp.ac.pa'      => 'Tutor',
    'coord@utp.ac.pa'      => 'Coordinador',
    'admin@utp.ac.pa'      => 'Administrador',
];

require RAIZ . '/includes/plantillas/acceso_inicio.php';
?>
        <h1>Iniciar sesión</h1>
        <p class="subtitulo texto-suave">Ingresa con tu correo institucional</p>

        <?php if ($error): ?>
        <div class="aviso aviso-error" role="alert">
            <i class="ph ph-warning-circle" aria-hidden="true"></i>
            <p><?= e($error) ?></p>
        </div>
        <?php endif; ?>

        <form class="formulario" method="post" data-validar data-login>
            <?= campo_csrf() ?>
            <div class="campo">
                <label for="correo">Correo UTP</label>
                <input type="email" id="correo" name="correo" required autocomplete="username" placeholder="nombre.apellido@utp.ac.pa" value="<?= e($correo) ?>">
            </div>
            <div class="campo">
                <label for="contrasena">Contraseña</label>
                <input type="password" id="contrasena" name="contrasena" required autocomplete="current-password">
            </div>
            <p class="fila-derecha"><a href="<?= url('recuperar.php') ?>">¿Olvidaste tu contraseña?</a></p>
            <button type="submit" class="boton boton-bloque">Iniciar sesión</button>
        </form>

        <p class="acceso-enlaces">¿Eres estudiante y no tienes cuenta? <a href="<?= url('registro.php') ?>">Regístrate aquí</a></p>

        <div class="cuentas-prueba">
            <p>Cuentas de prueba (contraseña <strong>tutoria123</strong>). Toca una para llenar el formulario:</p>
            <ul>
                <?php foreach ($cuentas as $c => $rol): ?>
                <li><button type="button" data-cuenta="<?= e($c) ?>"><?= e($rol) ?></button></li>
                <?php endforeach; ?>
            </ul>
        </div>
<?php require RAIZ . '/includes/plantillas/acceso_fin.php'; ?>
