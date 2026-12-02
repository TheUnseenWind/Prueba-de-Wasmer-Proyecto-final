<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('estudiante');
$titulo = 'Encuestas';
$seccion = 'encuestas';
$id = entero(get('id'));
$errores = [];

$encuesta = $id ? fila('SELECT * FROM encuesta WHERE id = ? AND activa = 1', [$id]) : null;
$ya_respondio = $encuesta && valor('SELECT COUNT(*) FROM encuesta_respuesta WHERE encuesta_id = ? AND usuario_id = ?', [$id, $yo['id']]);

if ($id && (!$encuesta || $ya_respondio)) {
    avisar('info', $ya_respondio ? 'Ya respondiste esa encuesta. ¡Gracias!' : 'Esa encuesta ya no está disponible.');
    redirigir('estudiante/encuestas.php');
}

$preguntas = $encuesta ? filas('SELECT * FROM encuesta_pregunta WHERE encuesta_id = ? ORDER BY orden', [$id]) : [];

if (es_post() && $encuesta) {
    verificar_csrf();
    $respuestas = [];
    foreach ($preguntas as $p) {
        $valor = entrada('p' . $p['id']);
        if ($p['tipo'] === 'escala') {
            if (entero($valor) < 1 || entero($valor) > 5) {
                $errores['p' . $p['id']] = 'Elige un valor del 1 al 5.';
            }
        }
        $respuestas[$p['id']] = mb_substr($valor, 0, 500);
    }

    if (!$errores) {
        $pdo = bd();
        $pdo->beginTransaction();
        consulta('INSERT INTO encuesta_respuesta (encuesta_id, usuario_id) VALUES (?, ?)', [$id, $yo['id']]);
        $respuesta_id = (int) $pdo->lastInsertId();
        foreach ($respuestas as $pregunta_id => $valor) {
            if ($valor !== '') {
                consulta('INSERT INTO respuesta_detalle (respuesta_id, pregunta_id, valor) VALUES (?, ?, ?)', [$respuesta_id, $pregunta_id, $valor]);
            }
        }
        $pdo->commit();
        avisar('exito', 'Encuesta enviada. ¡Gracias por tu tiempo!');
        redirigir('estudiante/encuestas.php');
    }
}

$encuestas = filas(
    'SELECT e.*, (SELECT COUNT(*) FROM encuesta_pregunta p WHERE p.encuesta_id = e.id) AS preguntas,
            (SELECT COUNT(*) FROM encuesta_respuesta r WHERE r.encuesta_id = e.id AND r.usuario_id = ?) AS respondida
       FROM encuesta e WHERE e.activa = 1 ORDER BY e.creada_en DESC',
    [$yo['id']]
);

if ($encuesta) {
    $migas_extra = $encuesta['titulo'];
}
require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<?php if ($encuesta): ?>
<p><a href="<?= url('estudiante/encuestas.php') ?>"><i class="ph ph-arrow-left" aria-hidden="true"></i> Volver a las encuestas</a></p>
<form class="tarjeta formulario angosto" method="post" data-validar aria-labelledby="titulo-encuesta">
    <h2 id="titulo-encuesta"><?= e($encuesta['titulo']) ?></h2>
    <?php if ($encuesta['descripcion']): ?><p class="texto-suave"><?= e($encuesta['descripcion']) ?></p><?php endif; ?>
    <?= campo_csrf() ?>
    <?php foreach ($preguntas as $p): $campo = 'p' . $p['id']; ?>
    <?php if ($p['tipo'] === 'escala'): ?>
    <fieldset class="campo"<?= isset($errores[$campo]) ? ' aria-describedby="error-' . $campo . '"' : '' ?>>
        <legend><?= e($p['texto']) ?> <span class="texto-suave">(1 = nada, 5 = mucho)</span></legend>
        <div class="opciones-linea">
            <?php for ($i = 1; $i <= 5; $i++): ?>
            <label class="opcion"><input type="radio" name="<?= $campo ?>" value="<?= $i ?>" required<?= entrada($campo) === (string) $i ? ' checked' : '' ?>> <?= $i ?></label>
            <?php endfor; ?>
        </div>
        <?= mensaje_error($errores, $campo) ?>
    </fieldset>
    <?php else: ?>
    <div class="campo">
        <label for="<?= $campo ?>"><?= e($p['texto']) ?> (opcional)</label>
        <textarea id="<?= $campo ?>" name="<?= $campo ?>" rows="3" maxlength="500"><?= e(entrada($campo)) ?></textarea>
    </div>
    <?php endif; ?>
    <?php endforeach; ?>
    <div class="acciones">
        <button type="submit" class="boton">Enviar respuestas</button>
        <a class="boton boton-claro" href="<?= url('estudiante/encuestas.php') ?>">Cancelar</a>
    </div>
</form>
<?php else: ?>
<div class="cabecera-seccion"><h2>Encuestas disponibles</h2></div>
<?php if ($encuestas): ?>
<div class="rejilla rejilla-2">
    <?php foreach ($encuestas as $en): ?>
    <article class="tarjeta">
        <h3><?= e($en['titulo']) ?></h3>
        <p class="texto-suave texto-pequeno"><?= (int) $en['preguntas'] ?> preguntas<?= $en['descripcion'] ? ' · ' . e($en['descripcion']) : '' ?></p>
        <?php if ($en['respondida']): ?>
        <span class="insignia insignia-confirmada">Respondida</span>
        <?php else: ?>
        <a class="boton" href="<?= url('estudiante/encuestas.php?id=' . $en['id']) ?>">Responder<span class="visualmente-oculto"> «<?= e($en['titulo']) ?>»</span></a>
        <?php endif; ?>
    </article>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="tarjeta vacio">No hay encuestas activas.</div>
<?php endif; ?>
<?php endif; ?>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
