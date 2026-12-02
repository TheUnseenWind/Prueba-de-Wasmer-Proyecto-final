<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('administrador');
$titulo = 'Usuarios';
$seccion = 'usuarios';
$errores = [];
$d = ['nombre' => '', 'apellido' => '', 'cedula' => '', 'correo' => ''];

// Contraseña temporal legible para entregarla al trabajador (sin 0/O ni 1/l)
function clave_temporal(): string
{
    $letras = 'abcdefghjkmnpqrstuvwxyz23456789';
    $clave = '';
    for ($i = 0; $i < 10; $i++) {
        $clave .= $letras[random_int(0, strlen($letras) - 1)];
    }
    return $clave;
}

function otros_admins_activos(int $excepto): int
{
    return (int) valor(
        "SELECT COUNT(*) FROM usuario u JOIN rol r ON r.id = u.rol_id WHERE r.clave = 'administrador' AND u.activo = 1 AND u.id <> ?",
        [$excepto]
    );
}

if (es_post()) {
    verificar_csrf();
    $accion = entrada('accion');

    // CU-2: registrar trabajador (queda sin rol hasta que se le asigne uno)
    if ($accion === 'registrar') {
        foreach ($d as $campo => $_) {
            $d[$campo] = entrada($campo);
        }
        $d['correo'] = mb_strtolower($d['correo']);
        if ($d['nombre'] === '' || $d['apellido'] === '') {
            $errores['nombre'] = 'Escribe el nombre y el apellido.';
        }
        if (!preg_match('/^(\d{1,2}|PE|E|N|\d{1,2}PI|\d{1,2}AV)-\d{1,4}-\d{1,6}$/i', $d['cedula'])) {
            $errores['cedula'] = 'Escribe la cédula con guiones, por ejemplo 8-123-4567.';
        } elseif (valor('SELECT COUNT(*) FROM usuario WHERE cedula = ?', [$d['cedula']])) {
            $errores['cedula'] = 'Ya existe una cuenta con esa cédula.';
        }
        if (!correo_institucional($d['correo'])) {
            $errores['correo'] = 'El correo debe ser institucional (@utp.ac.pa).';
        } elseif (valor('SELECT COUNT(*) FROM usuario WHERE correo = ?', [$d['correo']])) {
            $errores['correo'] = 'Ese trabajador ya está registrado.';
        }

        if (!$errores) {
            $clave = clave_temporal();
            consulta(
                "INSERT INTO usuario (rol_id, nombre, apellido, cedula, correo, contrasena) VALUES ((SELECT id FROM rol WHERE clave = 'pendiente'), ?, ?, ?, ?, ?)",
                [$d['nombre'], $d['apellido'], strtoupper($d['cedula']), $d['correo'], password_hash($clave, PASSWORD_DEFAULT)]
            );
            registrar_bitacora("Registró al trabajador {$d['correo']}");
            avisar('exito', 'Trabajador registrado. Contraseña temporal: <strong>' . $clave . '</strong> (entrégala en persona). Falta <a href="' . url('admin/roles.php') . '">asignarle un rol</a>.');
            redirigir('admin/usuarios.php');
        }
    }

    $u = ($accion === 'editar' || $accion === 'restablecer') ? fila('SELECT u.*, r.clave AS rol FROM usuario u JOIN rol r ON r.id = u.rol_id WHERE u.id = ?', [entero(entrada('id'))]) : null;

    if ($accion === 'editar' && $u) {
        $nombre = entrada('nombre');
        $apellido = entrada('apellido');
        $correo = mb_strtolower(entrada('correo'));
        $activo = entrada('activo') === '1';

        if ($nombre === '' || $apellido === '') {
            $errores['editar'] = 'El nombre y el apellido son obligatorios.';
        } elseif (!correo_institucional($correo)) {
            $errores['editar'] = 'El correo debe ser institucional (@utp.ac.pa).';
        } elseif (valor('SELECT COUNT(*) FROM usuario WHERE correo = ? AND id <> ?', [$correo, $u['id']])) {
            $errores['editar'] = 'Ese correo ya lo usa otra cuenta.';
        } elseif (!$activo && (int) $u['id'] === (int) $yo['id']) {
            $errores['editar'] = 'No puedes desactivar tu propia cuenta.';
        } elseif (!$activo && $u['rol'] === 'administrador' && !otros_admins_activos($u['id'])) {
            $errores['editar'] = 'Debe quedar al menos un administrador activo.';
        }

        if (!$errores) {
            consulta('UPDATE usuario SET nombre = ?, apellido = ?, correo = ?, activo = ? WHERE id = ?', [$nombre, $apellido, $correo, (int) $activo, $u['id']]);
            registrar_bitacora("Editó la cuenta de {$correo}" . ($activo ? '' : ' (desactivada)') . ($activo && !$u['activo'] ? ' (reactivada)' : ''));
            avisar('exito', 'Usuario actualizado.');
            redirigir('admin/usuarios.php');
        }
    }

    if ($accion === 'restablecer' && $u) {
        $clave = clave_temporal();
        consulta('UPDATE usuario SET contrasena = ?, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?', [password_hash($clave, PASSWORD_DEFAULT), $u['id']]);
        registrar_bitacora("Restableció la contraseña de {$u['correo']}");
        notificar($u['id'], 'El administrador restableció tu contraseña. Cámbiala desde «Mi perfil» al entrar.');
        avisar('info', 'Contraseña de ' . e($u['correo']) . ' restablecida. Temporal: <strong>' . $clave . '</strong>');
        redirigir('admin/usuarios.php');
    }
}

$rol = array_key_exists(get('rol'), NOMBRES_ROL) ? get('rol') : '';
$buscar = get('q');
$sql = 'SELECT u.*, r.clave AS rol FROM usuario u JOIN rol r ON r.id = u.rol_id WHERE 1 = 1';
$parametros = [];
if ($rol) {
    $sql .= ' AND r.clave = ?';
    $parametros[] = $rol;
}
if ($buscar !== '') {
    $sql .= " AND (CONCAT(u.nombre, ' ', u.apellido) LIKE ? OR u.correo LIKE ? OR u.cedula LIKE ?)";
    array_push($parametros, "%$buscar%", "%$buscar%", "%$buscar%");
}
$usuarios = filas($sql . ' ORDER BY u.nombre, u.apellido', $parametros);

$editar = fila('SELECT u.*, r.clave AS rol FROM usuario u JOIN rol r ON r.id = u.rol_id WHERE u.id = ?', [entero(get('editar', entrada('id')))]);
if ($editar && (get('editar') || isset($errores['editar']))) {
    $migas_extra = 'Editar usuario';
} else {
    $editar = null;
}

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<?php if ($editar): ?>
<p><a href="<?= url('admin/usuarios.php') ?>"><i class="ph ph-arrow-left" aria-hidden="true"></i> Volver a usuarios</a></p>
<div class="rejilla rejilla-2">
    <form class="tarjeta formulario" method="post" data-validar aria-labelledby="titulo-editar">
        <h2 id="titulo-editar">Editar a <?= e(nombre_completo($editar)) ?></h2>
        <?php if (isset($errores['editar'])): ?><div class="aviso aviso-error" role="alert"><i class="ph ph-warning-circle" aria-hidden="true"></i><p><?= e($errores['editar']) ?></p></div><?php endif; ?>
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="editar">
        <input type="hidden" name="id" value="<?= $editar['id'] ?>">
        <div class="rejilla rejilla-2">
            <div class="campo"><label for="e-nombre">Nombre</label><input type="text" id="e-nombre" name="nombre" required maxlength="60" value="<?= e(entrada('nombre', $editar['nombre'])) ?>"></div>
            <div class="campo"><label for="e-apellido">Apellido</label><input type="text" id="e-apellido" name="apellido" required maxlength="60" value="<?= e(entrada('apellido', $editar['apellido'])) ?>"></div>
        </div>
        <div class="campo"><label for="e-correo">Correo institucional</label><input type="email" id="e-correo" name="correo" required maxlength="120" value="<?= e(entrada('correo', $editar['correo'])) ?>"></div>
        <p class="texto-pequeno sin-margen">Rol actual: <strong><?= e(NOMBRES_ROL[$editar['rol']]) ?></strong> · se cambia en <a href="<?= url('admin/roles.php') ?>">Roles</a>.</p>
        <label class="opcion"><input type="checkbox" name="activo" value="1"<?= $editar['activo'] ? ' checked' : '' ?>> Cuenta activa</label>
        <div><button type="submit" class="boton">Guardar cambios</button></div>
    </form>
    <form class="tarjeta formulario" method="post" aria-labelledby="titulo-clave">
        <h2 id="titulo-clave">Contraseña</h2>
        <p class="texto-suave">Genera una contraseña temporal nueva y desbloquea la cuenta si estaba bloqueada por intentos fallidos.</p>
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="restablecer">
        <input type="hidden" name="id" value="<?= $editar['id'] ?>">
        <div><button type="submit" class="boton boton-claro" data-confirmar="¿Restablecer la contraseña de <?= e($editar['correo']) ?>?"><i class="ph ph-key" aria-hidden="true"></i>Restablecer contraseña</button></div>
    </form>
</div>
<?php else: ?>
<div class="rejilla disposicion-lateral">
    <section aria-labelledby="titulo-usuarios">
        <h2 id="titulo-usuarios" class="visualmente-oculto">Lista de usuarios</h2>
        <form class="tarjeta filtros filtros-4" method="get" role="search" aria-label="Buscar usuarios">
            <div class="campo"><label for="q">Buscar</label><input type="search" id="q" name="q" placeholder="Nombre, correo o cédula" value="<?= e($buscar) ?>"></div>
            <div class="campo"><label for="rol">Rol</label><select id="rol" name="rol"><?= opciones(NOMBRES_ROL, $rol, 'Todos los roles') ?></select></div>
            <div><button type="submit" class="boton">Filtrar</button></div>
        </form>
        <div class="tabla-contenedor" role="region" aria-labelledby="cap-usuarios" tabindex="0">
            <table class="tabla-ancha">
                <caption id="cap-usuarios"><?= count($usuarios) ?> usuario(s)</caption>
                <thead><tr><th scope="col">Nombre</th><th scope="col">Correo institucional</th><th scope="col">Rol</th><th scope="col">Cuenta</th><th scope="col" class="derecha">Acción</th></tr></thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <th scope="row" class="celda-principal"><?= e(nombre_completo($u)) ?><?php if ($u['cedula']): ?><span class="celda-secundaria"><?= e($u['cedula']) ?></span><?php endif; ?></th>
                        <td><?= e($u['correo']) ?></td>
                        <td><?= e(NOMBRES_ROL[$u['rol']]) ?></td>
                        <td>
                            <span class="insignia insignia-<?= $u['activo'] ? 'activa' : 'inactiva' ?>"><?= $u['activo'] ? 'Activa' : 'Inactiva' ?></span>
                            <?php if ($u['bloqueado_hasta'] && strtotime($u['bloqueado_hasta']) > time()): ?><span class="celda-secundaria">Bloqueada temporalmente</span><?php endif; ?>
                        </td>
                        <td class="derecha"><a href="<?= url('admin/usuarios.php?editar=' . $u['id']) ?>">Editar<span class="visualmente-oculto"> a <?= e(nombre_completo($u)) ?></span></a></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$usuarios): ?><tr><td colspan="5" class="vacio">No hay usuarios con ese filtro.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <form class="tarjeta formulario" method="post" data-validar aria-labelledby="titulo-registrar">
        <h2 id="titulo-registrar">Registrar trabajador</h2>
        <p class="texto-suave texto-pequeno">Para tutores, coordinadores y administradores. La cuenta queda «Sin rol» hasta que le asignes uno.</p>
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="registrar">
        <div class="rejilla rejilla-2">
            <div class="campo"><label for="nombre">Nombre</label><input type="text" id="nombre" name="nombre" required maxlength="60" value="<?= e($d['nombre']) ?>"<?= atributos_error($errores, 'nombre') ?>></div>
            <div class="campo"><label for="apellido">Apellido</label><input type="text" id="apellido" name="apellido" required maxlength="60" value="<?= e($d['apellido']) ?>"></div>
        </div>
        <?= mensaje_error($errores, 'nombre') ?>
        <div class="campo">
            <label for="cedula">Cédula</label>
            <input type="text" id="cedula" name="cedula" required maxlength="20" placeholder="8-123-4567" value="<?= e($d['cedula']) ?>"<?= atributos_error($errores, 'cedula') ?>>
            <?= mensaje_error($errores, 'cedula') ?>
        </div>
        <div class="campo">
            <label for="correo">Correo institucional</label>
            <input type="email" id="correo" name="correo" required maxlength="120" placeholder="nombre.apellido@utp.ac.pa" value="<?= e($d['correo']) ?>"<?= atributos_error($errores, 'correo') ?>>
            <?= mensaje_error($errores, 'correo') ?>
        </div>
        <button type="submit" class="boton"><i class="ph ph-user-plus" aria-hidden="true"></i>Registrar</button>
    </form>
</div>
<?php endif; ?>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
