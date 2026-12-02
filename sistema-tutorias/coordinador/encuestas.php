<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('coordinador');
$titulo = 'Encuestas';
$seccion = 'encuestas';
$errores = [];
$d = ['titulo' => '', 'descripcion' => '', 'preguntas' => '', 'comentarios' => '1'];

if (es_post()) {
    verificar_csrf();
    $accion = entrada('accion');

    if ($accion === 'alternar') {
        $en = fila('SELECT * FROM encuesta WHERE id = ?', [entero(entrada('id'))]);
        if ($en) {
            consulta('UPDATE encuesta SET activa = 1 - activa WHERE id = ?', [$en['id']]);
            registrar_bitacora(($en['activa'] ? 'Cerró' : 'Reabrió') . " la encuesta «{$en['titulo']}»");
            avisar('info', 'Encuesta ' . ($en['activa'] ? 'cerrada' : 'reabierta') . '.');
        }
        recargar();
    }

    $d = ['titulo' => entrada('titulo'), 'descripcion' => entrada('descripcion'), 'preguntas' => entrada('preguntas'), 'comentarios' => entrada('comentarios')];
    $lineas = array_values(array_filter(array_map('trim', preg_split('/\R/', $d['preguntas']))));
    if ($d['titulo'] === '') {
        $errores['titulo'] = 'Escribe el título de la encuesta.';
    }
    if (!$lineas) {
        $errores['preguntas'] = 'Escribe al menos una pregunta (una por línea).';
    }

    if (!$errores) {
        $pdo = bd();
        $pdo->beginTransaction();
        consulta('INSERT INTO encuesta (titulo, descripcion, creada_por) VALUES (?, ?, ?)', [mb_substr($d['titulo'], 0, 150), $d['descripcion'] ?: null, $yo['id']]);
        $encuesta_id = (int) $pdo->lastInsertId();
        $orden = 1;
        foreach ($lineas as $texto) {
            consulta("INSERT INTO encuesta_pregunta (encuesta_id, texto, tipo, orden) VALUES (?, ?, 'escala', ?)", [$encuesta_id, mb_substr($texto, 0, 200), $orden++]);
        }
        if ($d['comentarios']) {
            consulta("INSERT INTO encuesta_pregunta (encuesta_id, texto, tipo, orden) VALUES (?, 'Comentarios o sugerencias', 'texto', ?)", [$encuesta_id, $orden]);
        }
        $pdo->commit();
        notificar_rol('estudiante', 'Nueva encuesta disponible: ' . $d['titulo']);
        registrar_bitacora('Creó la encuesta «' . $d['titulo'] . '»');
        avisar('exito', 'Encuesta publicada para los estudiantes.');
        recargar();
    }
}

$ver = entero(get('resultados'));
if ($ver && ($encuesta = fila('SELECT * FROM encuesta WHERE id = ?', [$ver]))) {
    $migas_extra = 'Resultados';
    $resultados = filas(
        "SELECT p.*, COUNT(d.valor) AS respuestas,
                CASE WHEN p.tipo = 'escala' THEN ROUND(AVG(d.valor), 1) END AS promedio,
                CASE WHEN p.tipo = 'texto' THEN GROUP_CONCAT(d.valor SEPARATOR '\n') END AS textos
           FROM encuesta_pregunta p LEFT JOIN respuesta_detalle d ON d.pregunta_id = p.id
          WHERE p.encuesta_id = ? GROUP BY p.id ORDER BY p.orden",
        [$ver]
    );
    $total = (int) valor('SELECT COUNT(*) FROM encuesta_respuesta WHERE encuesta_id = ?', [$ver]);
}

$encuestas = filas(
    'SELECT e.*, (SELECT COUNT(*) FROM encuesta_pregunta p WHERE p.encuesta_id = e.id) AS preguntas,
            (SELECT COUNT(*) FROM encuesta_respuesta r WHERE r.encuesta_id = e.id) AS respuestas
       FROM encuesta e ORDER BY e.creada_en DESC'
);

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<?php if (!empty($resultados)): ?>
<p><a href="<?= url('coordinador/encuestas.php') ?>"><i class="ph ph-arrow-left" aria-hidden="true"></i> Volver a las encuestas</a></p>
<section class="tarjeta angosto" aria-labelledby="titulo-resultados">
    <h2 id="titulo-resultados">Resultados: <?= e($encuesta['titulo']) ?></h2>
    <p class="texto-suave"><?= $total ?> respuesta(s) recibida(s).</p>
    <ul class="lista-simple">
        <?php foreach ($resultados as $p): ?>
        <li>
            <h3 class="h4"><?= e($p['texto']) ?></h3>
            <?php if ($p['tipo'] === 'escala'): ?>
            <p class="sin-margen">Promedio: <strong><?= $p['promedio'] ?? '—' ?></strong> de 5 (<?= (int) $p['respuestas'] ?> respuestas)</p>
            <?php elseif ($p['textos']): ?>
            <ul><?php foreach (explode("\n", $p['textos']) as $t): ?><li class="texto-suave"><?= e($t) ?></li><?php endforeach; ?></ul>
            <?php else: ?>
            <p class="texto-suave sin-margen">Sin comentarios.</p>
            <?php endif; ?>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php else: ?>
<div class="rejilla disposicion-lateral">
    <section aria-labelledby="titulo-lista">
        <h2 id="titulo-lista" class="visualmente-oculto">Encuestas creadas</h2>
        <?php if ($encuestas): ?>
        <ul class="rejilla lista-sin-estilo">
            <?php foreach ($encuestas as $en): ?>
            <li class="tarjeta">
                <div class="fila-entre">
                    <h3 class="sin-margen"><?= e($en['titulo']) ?></h3>
                    <span class="insignia insignia-<?= $en['activa'] ? 'activa' : 'inactiva' ?>"><?= $en['activa'] ? 'Activa' : 'Cerrada' ?></span>
                </div>
                <p class="texto-suave texto-pequeno"><?= (int) $en['preguntas'] ?> preguntas · <?= (int) $en['respuestas'] ?> respuesta(s)</p>
                <div class="acciones">
                    <a href="<?= url('coordinador/encuestas.php?resultados=' . $en['id']) ?>">Ver resultados<span class="visualmente-oculto"> de «<?= e($en['titulo']) ?>»</span></a>
                    <form method="post">
                        <?= campo_csrf() ?>
                        <input type="hidden" name="accion" value="alternar">
                        <input type="hidden" name="id" value="<?= $en['id'] ?>">
                        <button type="submit" class="enlace"><?= $en['activa'] ? 'Cerrar' : 'Reabrir' ?><span class="visualmente-oculto"> «<?= e($en['titulo']) ?>»</span></button>
                    </form>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <div class="tarjeta vacio">Todavía no hay encuestas.</div>
        <?php endif; ?>
    </section>

    <form class="tarjeta formulario" method="post" data-validar aria-labelledby="titulo-nueva">
        <h2 id="titulo-nueva">Nueva encuesta</h2>
        <?= campo_csrf() ?>
        <div class="campo">
            <label for="titulo">Título</label>
            <input type="text" id="titulo" name="titulo" required maxlength="150" value="<?= e($d['titulo']) ?>"<?= atributos_error($errores, 'titulo') ?>>
            <?= mensaje_error($errores, 'titulo') ?>
        </div>
        <div class="campo">
            <label for="descripcion">Descripción (opcional)</label>
            <input type="text" id="descripcion" name="descripcion" maxlength="255" value="<?= e($d['descripcion']) ?>">
        </div>
        <div class="campo">
            <label for="preguntas">Preguntas de escala del 1 al 5</label>
            <textarea id="preguntas" name="preguntas" rows="4" required aria-describedby="ayuda-preguntas<?= isset($errores['preguntas']) ? ' error-preguntas' : '' ?>" placeholder="¿Qué tan útil fue la tutoría?"><?= e($d['preguntas']) ?></textarea>
            <p class="ayuda" id="ayuda-preguntas">Escribe una pregunta por línea.</p>
            <?= mensaje_error($errores, 'preguntas') ?>
        </div>
        <label class="opcion"><input type="checkbox" name="comentarios" value="1"<?= $d['comentarios'] ? ' checked' : '' ?>> Añadir una pregunta abierta de comentarios</label>
        <button type="submit" class="boton"><i class="ph ph-plus" aria-hidden="true"></i>Publicar encuesta</button>
    </form>
</div>
<?php endif; ?>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
