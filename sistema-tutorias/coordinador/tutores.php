<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('coordinador');
$titulo = 'Gestión de tutores';
$seccion = 'tutores';

if (es_post()) {
    verificar_csrf();
    $t = fila(
        "SELECT u.*, t.estado FROM usuario u JOIN tutor t ON t.usuario_id = u.id JOIN rol r ON r.id = u.rol_id
          WHERE u.id = ? AND r.clave = 'tutor'",
        [entero(entrada('id'))]
    );
    if (!$t) {
        avisar('error', 'No encontramos a ese tutor.');
        recargar();
    }
    $nombre = nombre_completo($t);

    switch (entrada('accion')) {
        case 'suspender':
            // CU-12, FE 2.2.3: no se suspende a alguien con sesiones pendientes sin resolverlas antes
            $activas = (int) valor(
                "SELECT COUNT(*) FROM solicitud s JOIN tutoria x ON x.id = s.tutoria_id
                  WHERE s.tutor_id = ? AND s.estado IN ('pendiente', 'confirmada') AND TIMESTAMP(x.fecha, x.hora_inicio) > NOW()",
                [$t['id']]
            );
            if ($activas) {
                avisar('error', e($nombre) . " tiene {$activas} reserva(s) activa(s). Reasígnalas o cancélalas en <a href=\"" . url('coordinador/reservas.php') . '">Reservas</a> antes de suspenderlo.');
                break;
            }
            consulta("UPDATE tutor SET estado = 'suspendido' WHERE usuario_id = ?", [$t['id']]);
            notificar($t['id'], 'La coordinación suspendió tu cuenta de tutor.');
            registrar_bitacora("Suspendió al tutor {$nombre}");
            avisar('info', 'Tutor suspendido: ' . e($nombre) . '. Sus tutorías dejan de mostrarse en la búsqueda.');
            break;

        case 'aprobar':
            consulta("UPDATE tutor SET estado = 'aprobado' WHERE usuario_id = ?", [$t['id']]);
            notificar($t['id'], 'La coordinación aprobó tu cuenta de tutor. Ya puedes publicar tu disponibilidad.');
            registrar_bitacora("Aprobó al tutor {$nombre}");
            avisar('exito', 'Tutor aprobado: ' . e($nombre) . '.');
            break;

        case 'materias':
            $elegidas = array_map('intval', (array) ($_POST['materias'] ?? []));
            $validas = consulta('SELECT id FROM materia WHERE activa = 1')->fetchAll(PDO::FETCH_COLUMN);
            $elegidas = array_values(array_intersect($elegidas, array_map('intval', $validas)));
            $pdo = bd();
            $pdo->beginTransaction();
            consulta('DELETE FROM tutor_materia WHERE tutor_id = ?', [$t['id']]);
            foreach ($elegidas as $materia_id) {
                consulta('INSERT INTO tutor_materia (tutor_id, materia_id) VALUES (?, ?)', [$t['id'], $materia_id]);
            }
            $pdo->commit();
            notificar($t['id'], 'La coordinación actualizó las materias que puedes tutorar.');
            registrar_bitacora("Asignó " . count($elegidas) . " materia(s) al tutor {$nombre}");
            avisar('exito', 'Materias de ' . e($nombre) . ' actualizadas.');
            redirigir('coordinador/tutores.php');
    }
    recargar();
}

$tutores = filas(
    "SELECT u.id, u.nombre, u.apellido, u.correo, u.activo, t.especialidad, t.estado,
            (SELECT GROUP_CONCAT(m.nombre ORDER BY m.nombre SEPARATOR ', ')
               FROM tutor_materia tm JOIN materia m ON m.id = tm.materia_id WHERE tm.tutor_id = u.id) AS materias,
            (SELECT COUNT(*) FROM solicitud s WHERE s.tutor_id = u.id AND s.estado = 'realizada') AS realizadas,
            (SELECT ROUND(AVG(s.valoracion), 1) FROM solicitud s WHERE s.tutor_id = u.id) AS promedio
       FROM usuario u JOIN tutor t ON t.usuario_id = u.id JOIN rol r ON r.id = u.rol_id
      WHERE r.clave = 'tutor'
      ORDER BY t.estado, u.nombre"
);

$editar = entero(get('materias'));
$tutor_editado = null;
if ($editar) {
    foreach ($tutores as $t) {
        if ((int) $t['id'] === $editar) $tutor_editado = $t;
    }
    if ($tutor_editado) {
        $migas_extra = 'Materias de ' . nombre_completo($tutor_editado);
        $todas = consulta('SELECT id, nombre FROM materia WHERE activa = 1 ORDER BY nombre')->fetchAll(PDO::FETCH_KEY_PAIR);
        $asignadas = consulta('SELECT materia_id FROM tutor_materia WHERE tutor_id = ?', [$editar])->fetchAll(PDO::FETCH_COLUMN);
    }
}

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<?php if ($tutor_editado): ?>
<form class="tarjeta formulario angosto" method="post">
    <h2>Materias de <?= e(nombre_completo($tutor_editado)) ?></h2>
    <p class="texto-suave texto-pequeno">El tutor solo puede publicar disponibilidad de las materias marcadas.</p>
    <?= campo_csrf() ?>
    <input type="hidden" name="id" value="<?= $tutor_editado['id'] ?>">
    <input type="hidden" name="accion" value="materias">
    <fieldset class="campo">
        <legend>Materias autorizadas</legend>
        <?php foreach ($todas as $id => $nombre): ?>
        <label class="opcion"><input type="checkbox" name="materias[]" value="<?= $id ?>"<?= in_array($id, $asignadas) ? ' checked' : '' ?>> <?= e($nombre) ?></label>
        <?php endforeach; ?>
    </fieldset>
    <div class="acciones">
        <button type="submit" class="boton">Guardar materias</button>
        <a class="boton boton-claro" href="<?= url('coordinador/tutores.php') ?>">Cancelar</a>
    </div>
</form>
<?php else: ?>
<div class="tabla-contenedor" role="region" aria-labelledby="cap-tutores" tabindex="0">
    <table class="tabla-ancha">
        <caption id="cap-tutores" class="visualmente-oculto">Tutores del programa</caption>
        <thead>
            <tr>
                <th scope="col">Tutor</th>
                <th scope="col">Materias autorizadas</th>
                <th scope="col">Sesiones</th>
                <th scope="col">Estado</th>
                <th scope="col" class="derecha">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tutores as $t): ?>
            <tr>
                <th scope="row" class="celda-principal"><?= e(nombre_completo($t)) ?><span class="celda-secundaria"><?= e($t['correo']) ?><?= $t['especialidad'] ? ' · ' . e($t['especialidad']) : '' ?></span></th>
                <td><?= e($t['materias'] ?: 'Ninguna todavía') ?></td>
                <td><?= (int) $t['realizadas'] ?> realizadas<span class="celda-secundaria">Promedio: <?= $t['promedio'] ? e($t['promedio']) . ' / 5' : '—' ?></span></td>
                <td><span class="insignia insignia-<?= e($t['estado']) ?>"><?= $t['estado'] === 'aprobado' ? 'Aprobado' : 'Suspendido' ?></span></td>
                <td class="derecha">
                    <div class="acciones acciones-fin">
                        <a href="<?= url('coordinador/tutores.php?materias=' . $t['id']) ?>">Materias<span class="visualmente-oculto"> de <?= e(nombre_completo($t)) ?></span></a>
                        <form method="post">
                            <?= campo_csrf() ?>
                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                            <?php if ($t['estado'] === 'aprobado'): ?>
                            <input type="hidden" name="accion" value="suspender">
                            <button type="submit" class="enlace enlace-peligro" data-confirmar="¿Suspender a <?= e(nombre_completo($t)) ?>? Sus tutorías dejarán de verse y no podrá iniciar sesión.">Suspender<span class="visualmente-oculto"> a <?= e(nombre_completo($t)) ?></span></button>
                            <?php else: ?>
                            <input type="hidden" name="accion" value="aprobar">
                            <button type="submit" class="enlace">Aprobar<span class="visualmente-oculto"> a <?= e(nombre_completo($t)) ?></span></button>
                            <?php endif; ?>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$tutores): ?>
            <tr><td colspan="5" class="vacio">No hay tutores registrados.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<p class="nota">Un tutor suspendido no puede iniciar sesión y sus tutorías dejan de mostrarse a los estudiantes. Para crear cuentas de tutor, el administrador registra al trabajador y le asigna el rol.</p>
<?php endif; ?>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
