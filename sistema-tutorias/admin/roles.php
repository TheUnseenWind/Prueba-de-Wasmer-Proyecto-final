<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('administrador');
$titulo = 'Roles';
$seccion = 'roles';

const PERMISOS = [
    'estudiante'    => ['Buscar y solicitar tutorías', 'Cancelar solicitudes dentro del plazo', 'Ver su historial y valorar sesiones', 'Responder encuestas e inscribirse en eventos'],
    'tutor'         => ['Publicar y eliminar disponibilidad', 'Aceptar o rechazar solicitudes', 'Registrar el resultado de las sesiones', 'Reportar impedimentos y ver sus valoraciones'],
    'coordinador'   => ['Aprobar, suspender y asignar materias a tutores', 'Supervisar e intervenir reservas', 'Generar y exportar reportes', 'Publicar comunicados, encuestas y eventos'],
    'administrador' => ['Registrar trabajadores y asignar roles', 'Activar o desactivar cuentas', 'Gestionar catálogos y parámetros', 'Consultar las bitácoras de auditoría'],
    'pendiente'     => ['Sin acceso hasta que el administrador le asigne un rol'],
];
$roles_trabajador = ['pendiente', 'tutor', 'coordinador', 'administrador'];

// ---------------------------------------------------------------
// Flujo 4 (CU-3): cambiar el rol de un trabajador
// ---------------------------------------------------------------
if (es_post()) {
    verificar_csrf();
    $u = fila('SELECT u.*, r.clave AS rol FROM usuario u JOIN rol r ON r.id = u.rol_id WHERE u.id = ?', [entero(entrada('id'))]);
    $nuevo = entrada('rol');

    if (!$u || $u['rol'] === 'estudiante') {
        avisar('error', 'Los roles se asignan solo a trabajadores registrados.');
    } elseif (!in_array($nuevo, $roles_trabajador, true)) {
        avisar('error', 'Elige un rol válido.');
    } elseif ($nuevo === $u['rol']) {
        avisar('info', 'El trabajador ya tenía ese rol; no se cambió nada.');
    } elseif ($u['rol'] === 'administrador' && !valor(
        "SELECT COUNT(*) FROM usuario x JOIN rol r ON r.id = x.rol_id WHERE r.clave = 'administrador' AND x.activo = 1 AND x.id <> ?",
        [$u['id']]
    )) {
        // FE 2.2.1: la plataforma no puede quedarse sin administrador activo
        avisar('error', 'Debe existir al menos un administrador activo. Asigna primero el rol de administrador a otra persona.');
    } else {
        $pdo = bd();
        $pdo->beginTransaction();
        consulta('UPDATE usuario SET rol_id = (SELECT id FROM rol WHERE clave = ?) WHERE id = ?', [$nuevo, $u['id']]);
        if ($nuevo === 'tutor') {
            consulta('INSERT IGNORE INTO tutor (usuario_id) VALUES (?)', [$u['id']]);
        } elseif ($nuevo === 'coordinador') {
            consulta('INSERT IGNORE INTO coordinador (usuario_id) VALUES (?)', [$u['id']]);
        }
        $pdo->commit();

        notificar($u['id'], 'Tu rol en la plataforma ahora es: ' . NOMBRES_ROL[$nuevo] . '.');
        registrar_bitacora("Cambió el rol de {$u['correo']} de " . NOMBRES_ROL[$u['rol']] . ' a ' . NOMBRES_ROL[$nuevo]);
        avisar('exito', 'Rol de ' . e(nombre_completo($u)) . ' actualizado a <strong>' . NOMBRES_ROL[$nuevo] . '</strong>.');

        if ((int) $u['id'] === (int) $yo['id']) {
            avisar('info', 'Cambiaste tu propio rol; tu menú cambió.');
            redirigir(inicio_de_rol($nuevo));
        }
    }
    recargar();
}

$trabajadores = filas(
    "SELECT u.*, r.clave AS rol FROM usuario u JOIN rol r ON r.id = u.rol_id
      WHERE r.clave <> 'estudiante' ORDER BY FIELD(r.clave, 'pendiente', 'tutor', 'coordinador', 'administrador'), u.nombre"
);
$conteo = consulta('SELECT r.clave, COUNT(u.id) FROM rol r LEFT JOIN usuario u ON u.rol_id = r.id GROUP BY r.clave')->fetchAll(PDO::FETCH_KEY_PAIR);
$opciones_rol = array_intersect_key(NOMBRES_ROL, array_flip($roles_trabajador));

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<section aria-labelledby="titulo-asignar">
    <div class="cabecera-seccion"><h2 id="titulo-asignar">Asignar rol a trabajadores</h2></div>
    <div class="tabla-contenedor" role="region" aria-labelledby="cap-trabajadores" tabindex="0">
        <table class="tabla-ancha">
            <caption id="cap-trabajadores" class="visualmente-oculto">Trabajadores y su rol</caption>
            <thead><tr><th scope="col">Trabajador</th><th scope="col">Rol actual</th><th scope="col">Nuevo rol</th></tr></thead>
            <tbody>
                <?php foreach ($trabajadores as $t): ?>
                <tr>
                    <th scope="row" class="celda-principal"><?= e(nombre_completo($t)) ?><span class="celda-secundaria"><?= e($t['correo']) ?></span></th>
                    <td><?= $t['rol'] === 'pendiente' ? '<span class="insignia insignia-pendiente">Sin rol</span>' : e(NOMBRES_ROL[$t['rol']]) ?></td>
                    <td>
                        <form class="acciones" method="post">
                            <?= campo_csrf() ?>
                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                            <label class="visualmente-oculto" for="rol-<?= $t['id'] ?>">Nuevo rol para <?= e(nombre_completo($t)) ?></label>
                            <select id="rol-<?= $t['id'] ?>" name="rol" class="ancho-auto"><?= opciones($opciones_rol, $t['rol']) ?></select>
                            <button type="submit" class="boton boton-claro boton-pequeno" data-confirmar="¿Cambiar el rol de <?= e(nombre_completo($t)) ?>?">Cambiar<span class="visualmente-oculto"> el rol de <?= e(nombre_completo($t)) ?></span></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="nota">Los estudiantes se registran solos y no aparecen aquí. Cada cambio queda en la bitácora y se notifica a la persona.</p>
</section>

<section class="espacio-arriba" aria-labelledby="titulo-permisos">
    <h2 id="titulo-permisos">Permisos de cada rol</h2>
    <div class="rejilla rejilla-3">
        <?php foreach (PERMISOS as $clave => $lista): ?>
        <article class="tarjeta">
            <div class="fila-entre"><h3 class="sin-margen"><?= e(NOMBRES_ROL[$clave]) ?></h3><span class="texto-suave texto-pequeno"><?= (int) ($conteo[$clave] ?? 0) ?> usuario(s)</span></div>
            <ul class="permisos espacio-arriba-chico">
                <?php foreach ($lista as $permiso): ?><li><i class="ph ph-check" aria-hidden="true"></i><?= e($permiso) ?></li><?php endforeach; ?>
            </ul>
        </article>
        <?php endforeach; ?>
    </div>
</section>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
