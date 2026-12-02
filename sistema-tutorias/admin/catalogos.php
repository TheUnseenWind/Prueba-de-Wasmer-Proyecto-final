<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('administrador');
$titulo = 'Catálogos';
$seccion = 'catalogos';

// Cada catálogo: tabla, columna de "activo", texto para mensajes
const CATALOGOS = [
    'materia' => ['tabla' => 'materia', 'activo' => 'activa', 'nombre' => 'asignaturas', 'columna_uso' => 'materia_id'],
    'recinto' => ['tabla' => 'recinto', 'activo' => 'activo', 'nombre' => 'recintos', 'columna_uso' => 'recinto_id'],
];

if (es_post()) {
    verificar_csrf();
    $tipo = entrada('catalogo');
    $cat = CATALOGOS[$tipo] ?? null;
    if (!$cat) {
        recargar();
    }

    if (entrada('accion') === 'agregar') {
        $nombre = mb_substr(entrada('nombre'), 0, 100);
        if ($nombre === '') {
            avisar('error', 'Escribe el nombre del registro.');
            recargar();
        }
        if (valor("SELECT COUNT(*) FROM {$cat['tabla']} WHERE nombre = ?", [$nombre])) {
            avisar('error', 'Ese registro ya existe en el catálogo.');
            recargar();
        }
        if ($tipo === 'materia') {
            consulta('INSERT INTO materia (nombre, descripcion) VALUES (?, ?)', [$nombre, entrada('descripcion') ?: null]);
        } else {
            consulta('INSERT INTO recinto (nombre, tipo) VALUES (?, ?)', [$nombre, entrada('tipo') === 'Virtual' ? 'Virtual' : 'Presencial']);
        }
        registrar_bitacora("Agregó «{$nombre}» al catálogo de {$cat['nombre']}");
        avisar('exito', 'Registro agregado.');
        recargar();
    }

    $registro = fila("SELECT * FROM {$cat['tabla']} WHERE id = ?", [entero(entrada('id'))]);
    if ($registro && entrada('accion') === 'alternar') {
        // Si el registro ya se usó en alguna tutoría no se borra: se desactiva para no romper el historial
        $usado = valor("SELECT COUNT(*) FROM tutoria WHERE {$cat['columna_uso']} = ?", [$registro['id']]);
        $futuras = valor("SELECT COUNT(*) FROM tutoria WHERE {$cat['columna_uso']} = ? AND estado = 'publicada' AND fecha >= CURDATE()", [$registro['id']]);

        if ($registro[$cat['activo']] && $futuras) {
            avisar('error', '«' . e($registro['nombre']) . "» tiene {$futuras} tutoría(s) programada(s); no se puede desactivar todavía.");
        } elseif (!$registro[$cat['activo']]) {
            consulta("UPDATE {$cat['tabla']} SET {$cat['activo']} = 1 WHERE id = ?", [$registro['id']]);
            registrar_bitacora("Reactivó «{$registro['nombre']}» en {$cat['nombre']}");
            avisar('exito', 'Registro reactivado.');
        } elseif ($usado) {
            consulta("UPDATE {$cat['tabla']} SET {$cat['activo']} = 0 WHERE id = ?", [$registro['id']]);
            registrar_bitacora("Desactivó «{$registro['nombre']}» en {$cat['nombre']}");
            avisar('info', 'Registro desactivado. Se conserva porque aparece en tutorías anteriores.');
        } else {
            consulta("DELETE FROM {$cat['tabla']} WHERE id = ?", [$registro['id']]);
            registrar_bitacora("Eliminó «{$registro['nombre']}» del catálogo de {$cat['nombre']}");
            avisar('info', 'Registro eliminado.');
        }
    }
    recargar();
}

$materias = filas('SELECT * FROM materia ORDER BY activa DESC, nombre');
$recintos = filas('SELECT * FROM recinto ORDER BY activo DESC, tipo, nombre');

require RAIZ . '/includes/plantillas/app_inicio.php';

function lista_catalogo(array $filas, string $tipo, string $columna_activo): void
{
    foreach ($filas as $f): ?>
    <li class="catalogo">
        <span>
            <?= e($f['nombre']) ?>
            <?php if (isset($f['tipo'])): ?><span class="texto-suave texto-pequeno">· <?= e($f['tipo']) ?></span><?php endif; ?>
            <?php if (!$f[$columna_activo]): ?><span class="insignia insignia-inactiva">Inactivo</span><?php endif; ?>
        </span>
        <form method="post">
            <?= campo_csrf() ?>
            <input type="hidden" name="catalogo" value="<?= $tipo ?>">
            <input type="hidden" name="accion" value="alternar">
            <input type="hidden" name="id" value="<?= $f['id'] ?>">
            <?php if ($f[$columna_activo]): ?>
            <button type="submit" class="enlace enlace-peligro" data-confirmar="¿Quitar «<?= e($f['nombre']) ?>» del catálogo?">Quitar<span class="visualmente-oculto"> <?= e($f['nombre']) ?></span></button>
            <?php else: ?>
            <button type="submit" class="enlace">Reactivar<span class="visualmente-oculto"> <?= e($f['nombre']) ?></span></button>
            <?php endif; ?>
        </form>
    </li>
    <?php endforeach;
}
?>
<div class="rejilla rejilla-2">
    <section class="tarjeta" aria-labelledby="titulo-materias">
        <h2 id="titulo-materias">Asignaturas</h2>
        <p class="texto-suave texto-pequeno">Materias que pueden recibir tutorías.</p>
        <ul class="lista-simple"><?php lista_catalogo($materias, 'materia', 'activa'); ?></ul>
        <form class="formulario espacio-arriba-chico" method="post" data-validar>
            <?= campo_csrf() ?>
            <input type="hidden" name="catalogo" value="materia">
            <input type="hidden" name="accion" value="agregar">
            <div class="campo"><label for="nueva-materia">Nueva asignatura</label><input type="text" id="nueva-materia" name="nombre" required maxlength="100"></div>
            <div class="campo"><label for="desc-materia">Descripción (opcional)</label><input type="text" id="desc-materia" name="descripcion" maxlength="255"></div>
            <div><button type="submit" class="boton"><i class="ph ph-plus" aria-hidden="true"></i>Agregar asignatura</button></div>
        </form>
    </section>

    <section class="tarjeta" aria-labelledby="titulo-recintos">
        <h2 id="titulo-recintos">Recintos y aulas</h2>
        <p class="texto-suave texto-pequeno">Espacios para las sesiones presenciales y salas virtuales.</p>
        <ul class="lista-simple"><?php lista_catalogo($recintos, 'recinto', 'activo'); ?></ul>
        <form class="formulario espacio-arriba-chico" method="post" data-validar>
            <?= campo_csrf() ?>
            <input type="hidden" name="catalogo" value="recinto">
            <input type="hidden" name="accion" value="agregar">
            <div class="campo"><label for="nuevo-recinto">Nuevo recinto</label><input type="text" id="nuevo-recinto" name="nombre" required maxlength="100" placeholder="Edificio 3 · Aula 3-105"></div>
            <div class="campo"><label for="tipo-recinto">Tipo</label><select id="tipo-recinto" name="tipo"><?= opciones(['Presencial' => 'Presencial', 'Virtual' => 'Virtual']) ?></select></div>
            <div><button type="submit" class="boton"><i class="ph ph-plus" aria-hidden="true"></i>Agregar recinto</button></div>
        </form>
    </section>
</div>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
