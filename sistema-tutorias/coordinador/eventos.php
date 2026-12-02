<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('coordinador');
$titulo = 'Eventos';
$seccion = 'eventos';
$errores = [];
$d = ['titulo' => '', 'fecha' => '', 'hora' => '', 'lugar' => '', 'cupo' => '30', 'descripcion' => ''];

if (es_post()) {
    verificar_csrf();

    if (entrada('accion') === 'eliminar') {
        $ev = fila('SELECT * FROM evento WHERE id = ?', [entero(entrada('id'))]);
        if ($ev) {
            $inscritos = consulta('SELECT usuario_id FROM evento_inscripcion WHERE evento_id = ?', [$ev['id']])->fetchAll(PDO::FETCH_COLUMN);
            foreach ($inscritos as $uid) {
                notificar((int) $uid, "El evento «{$ev['titulo']}» fue cancelado.");
            }
            consulta('DELETE FROM evento WHERE id = ?', [$ev['id']]);
            registrar_bitacora("Eliminó el evento «{$ev['titulo']}»");
            avisar('info', 'Evento eliminado. Se avisó a las personas inscritas.');
        }
        recargar();
    }

    foreach ($d as $campo => $_) {
        $d[$campo] = entrada($campo);
    }
    if ($d['titulo'] === '') {
        $errores['titulo'] = 'Escribe el título.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['fecha']) || $d['fecha'] < date('Y-m-d')) {
        $errores['fecha'] = 'Indica una fecha de hoy en adelante.';
    }
    if (!preg_match('/^\d{2}:\d{2}$/', $d['hora'])) {
        $errores['hora'] = 'Indica la hora.';
    }
    if ($d['lugar'] === '') {
        $errores['lugar'] = 'Indica el lugar (o «Virtual»).';
    }
    if (entero($d['cupo']) < 1) {
        $errores['cupo'] = 'El cupo debe ser al menos 1.';
    }

    if (!$errores) {
        consulta(
            'INSERT INTO evento (titulo, descripcion, fecha, hora, lugar, cupo, creado_por) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [mb_substr($d['titulo'], 0, 120), $d['descripcion'] ?: null, $d['fecha'], $d['hora'], mb_substr($d['lugar'], 0, 120), entero($d['cupo']), $yo['id']]
        );
        notificar_rol('estudiante', 'Nuevo evento: ' . $d['titulo'] . ' (' . fecha_corta($d['fecha']) . ')');
        registrar_bitacora('Creó el evento «' . $d['titulo'] . '»');
        avisar('exito', 'Evento publicado.');
        recargar();
    }
}

$eventos = filas('SELECT e.*, (SELECT COUNT(*) FROM evento_inscripcion i WHERE i.evento_id = e.id) AS inscritos FROM evento e ORDER BY e.fecha DESC, e.hora');

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<div class="rejilla disposicion-lateral">
    <div class="tabla-contenedor" role="region" aria-labelledby="cap-eventos" tabindex="0">
        <table>
            <caption id="cap-eventos">Eventos del programa</caption>
            <thead><tr><th scope="col">Fecha</th><th scope="col">Evento</th><th scope="col">Inscritos</th><th scope="col" class="derecha">Acción</th></tr></thead>
            <tbody>
                <?php foreach ($eventos as $ev): ?>
                <tr>
                    <td><?= e(fecha_corta($ev['fecha'])) ?><span class="celda-secundaria"><?= e(hora_12($ev['hora'])) ?></span></td>
                    <th scope="row" class="celda-principal"><?= e($ev['titulo']) ?><span class="celda-secundaria"><?= e($ev['lugar']) ?></span></th>
                    <td><?= (int) $ev['inscritos'] ?>/<?= (int) $ev['cupo'] ?></td>
                    <td class="derecha">
                        <form method="post">
                            <?= campo_csrf() ?>
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id" value="<?= $ev['id'] ?>">
                            <button type="submit" class="enlace enlace-peligro" data-confirmar="¿Eliminar «<?= e($ev['titulo']) ?>»? Se perderán las inscripciones.">Eliminar<span class="visualmente-oculto"> «<?= e($ev['titulo']) ?>»</span></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$eventos): ?>
                <tr><td colspan="4" class="vacio">No hay eventos.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <form class="tarjeta formulario" method="post" data-validar aria-labelledby="titulo-nuevo">
        <h2 id="titulo-nuevo">Nuevo evento</h2>
        <?= campo_csrf() ?>
        <div class="campo">
            <label for="titulo">Título</label>
            <input type="text" id="titulo" name="titulo" required maxlength="120" value="<?= e($d['titulo']) ?>"<?= atributos_error($errores, 'titulo') ?>>
            <?= mensaje_error($errores, 'titulo') ?>
        </div>
        <div class="rejilla rejilla-2">
            <div class="campo">
                <label for="fecha">Fecha</label>
                <input type="date" id="fecha" name="fecha" required min="<?= date('Y-m-d') ?>" value="<?= e($d['fecha']) ?>"<?= atributos_error($errores, 'fecha') ?>>
                <?= mensaje_error($errores, 'fecha') ?>
            </div>
            <div class="campo">
                <label for="hora">Hora</label>
                <input type="time" id="hora" name="hora" required value="<?= e($d['hora']) ?>"<?= atributos_error($errores, 'hora') ?>>
                <?= mensaje_error($errores, 'hora') ?>
            </div>
        </div>
        <div class="rejilla rejilla-2">
            <div class="campo">
                <label for="lugar">Lugar</label>
                <input type="text" id="lugar" name="lugar" required maxlength="120" value="<?= e($d['lugar']) ?>"<?= atributos_error($errores, 'lugar') ?>>
                <?= mensaje_error($errores, 'lugar') ?>
            </div>
            <div class="campo">
                <label for="cupo">Cupo</label>
                <input type="number" id="cupo" name="cupo" required min="1" max="1000" value="<?= e($d['cupo']) ?>"<?= atributos_error($errores, 'cupo') ?>>
                <?= mensaje_error($errores, 'cupo') ?>
            </div>
        </div>
        <div class="campo">
            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" rows="3" maxlength="500"><?= e($d['descripcion']) ?></textarea>
        </div>
        <button type="submit" class="boton"><i class="ph ph-plus" aria-hidden="true"></i>Publicar evento</button>
    </form>
</div>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
