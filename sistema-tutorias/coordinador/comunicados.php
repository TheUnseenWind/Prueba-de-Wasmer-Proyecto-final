<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('coordinador');
$titulo = 'Comunicados';
$seccion = 'comunicados';
$errores = [];
const AUDIENCIAS = ['todos' => 'Todos', 'estudiantes' => 'Estudiantes', 'tutores' => 'Tutores'];
$d = ['titulo' => '', 'cuerpo' => '', 'audiencia' => 'todos'];

if (es_post()) {
    verificar_csrf();

    if (entrada('accion') === 'eliminar') {
        consulta('DELETE FROM comunicado WHERE id = ?', [entero(entrada('id'))]);
        registrar_bitacora('Eliminó un comunicado');
        avisar('info', 'Comunicado eliminado.');
        recargar();
    }

    $d = ['titulo' => entrada('titulo'), 'cuerpo' => entrada('cuerpo'), 'audiencia' => entrada('audiencia')];
    if ($d['titulo'] === '') {
        $errores['titulo'] = 'Escribe un título.';
    }
    if (mb_strlen($d['cuerpo']) < 10) {
        $errores['cuerpo'] = 'El mensaje es muy corto.';
    }
    if (!isset(AUDIENCIAS[$d['audiencia']])) {
        $errores['audiencia'] = 'Elige a quién va dirigido.';
    }

    if (!$errores) {
        consulta(
            'INSERT INTO comunicado (autor_id, titulo, cuerpo, audiencia) VALUES (?, ?, ?, ?)',
            [$yo['id'], mb_substr($d['titulo'], 0, 120), $d['cuerpo'], $d['audiencia']]
        );
        $aviso = 'Nuevo comunicado: ' . $d['titulo'];
        if ($d['audiencia'] !== 'tutores') notificar_rol('estudiante', $aviso);
        if ($d['audiencia'] !== 'estudiantes') notificar_rol('tutor', $aviso);
        registrar_bitacora('Publicó el comunicado «' . $d['titulo'] . '»');
        avisar('exito', 'Comunicado publicado y notificado.');
        recargar();
    }
}

$comunicados = filas('SELECT c.*, u.nombre, u.apellido FROM comunicado c JOIN usuario u ON u.id = c.autor_id ORDER BY c.creado_en DESC');

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<div class="rejilla disposicion-lateral">
    <div class="tabla-contenedor" role="region" aria-labelledby="cap-comunicados" tabindex="0">
        <table>
            <caption id="cap-comunicados">Comunicados publicados</caption>
            <thead><tr><th scope="col">Fecha</th><th scope="col">Comunicado</th><th scope="col">Para</th><th scope="col" class="derecha">Acción</th></tr></thead>
            <tbody>
                <?php foreach ($comunicados as $c): ?>
                <tr>
                    <td><?= e(fecha_corta($c['creado_en'])) ?></td>
                    <th scope="row" class="celda-principal"><?= e($c['titulo']) ?><span class="celda-secundaria"><?= e($c['cuerpo']) ?></span><span class="celda-secundaria">Por <?= e(nombre_completo($c)) ?></span></th>
                    <td><?= e(AUDIENCIAS[$c['audiencia']]) ?></td>
                    <td class="derecha">
                        <form method="post">
                            <?= campo_csrf() ?>
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <button type="submit" class="enlace enlace-peligro" data-confirmar="¿Eliminar el comunicado «<?= e($c['titulo']) ?>»?">Eliminar<span class="visualmente-oculto"> «<?= e($c['titulo']) ?>»</span></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$comunicados): ?>
                <tr><td colspan="4" class="vacio">No hay comunicados.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <form class="tarjeta formulario" method="post" data-validar aria-labelledby="titulo-nuevo">
        <h2 id="titulo-nuevo">Nuevo comunicado</h2>
        <?= campo_csrf() ?>
        <div class="campo">
            <label for="titulo">Título</label>
            <input type="text" id="titulo" name="titulo" required maxlength="120" value="<?= e($d['titulo']) ?>"<?= atributos_error($errores, 'titulo') ?>>
            <?= mensaje_error($errores, 'titulo') ?>
        </div>
        <div class="campo">
            <label for="cuerpo">Mensaje</label>
            <textarea id="cuerpo" name="cuerpo" rows="4" required minlength="10"<?= atributos_error($errores, 'cuerpo') ?>><?= e($d['cuerpo']) ?></textarea>
            <?= mensaje_error($errores, 'cuerpo') ?>
        </div>
        <div class="campo">
            <label for="audiencia">Destinatarios</label>
            <select id="audiencia" name="audiencia"><?= opciones(AUDIENCIAS, $d['audiencia']) ?></select>
        </div>
        <p class="nota">Las personas destinatarias reciben una notificación y el comunicado aparece en su panel de inicio. Si es para «Todos», también se publica en el sitio público.</p>
        <button type="submit" class="boton"><i class="ph ph-megaphone" aria-hidden="true"></i>Publicar</button>
    </form>
</div>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
