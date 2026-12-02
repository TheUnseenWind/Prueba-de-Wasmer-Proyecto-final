<?php
require dirname(__DIR__) . '/includes/app.php';

$yo = requiere_rol('administrador');
$titulo = 'Parámetros';
$seccion = 'parametros';
$errores = [];

// clave => [etiqueta, mínimo, máximo, ayuda]
$campos = [
    'plazo_cancelacion' => ['Plazo mínimo para cancelar (horas antes de la sesión)', 0, 168, 'Con 24, un estudiante no puede cancelar una sesión que empieza en menos de un día.'],
    'max_solicitudes'   => ['Máximo de solicitudes activas por estudiante', 1, 20, 'Cuenta las solicitudes pendientes y confirmadas.'],
    'duracion_sesion'   => ['Duración de cada sesión (minutos)', 15, 240, 'Se usa para calcular la hora de fin cuando un tutor publica un bloque.'],
];

if (es_post()) {
    verificar_csrf();
    $nuevos = [];
    foreach ($campos as $clave => [$etiqueta, $min, $max]) {
        $valor = filter_var(entrada($clave), FILTER_VALIDATE_INT);
        if ($valor === false || $valor < $min || $valor > $max) {
            $errores[$clave] = "Debe ser un número entero entre {$min} y {$max}.";
        }
        $nuevos[$clave] = $valor;
    }
    $nuevos['avisos_correo'] = entrada('avisos_correo') === '1' ? 1 : 0;

    if (!$errores) {
        foreach ($nuevos as $clave => $valor) {
            consulta('UPDATE parametro SET valor = ? WHERE clave = ?', [(string) $valor, $clave]);
        }
        registrar_bitacora("Actualizó parámetros (plazo {$nuevos['plazo_cancelacion']} h, máximo {$nuevos['max_solicitudes']}, duración {$nuevos['duracion_sesion']} min)");
        avisar('exito', 'Parámetros guardados. Se aplican desde ahora.');
        recargar();
    }
}

$actuales = consulta('SELECT clave, valor FROM parametro')->fetchAll(PDO::FETCH_KEY_PAIR);

require RAIZ . '/includes/plantillas/app_inicio.php';
?>
<form class="tarjeta formulario angosto" method="post" data-validar aria-labelledby="titulo-parametros">
    <h2 id="titulo-parametros">Reglas del servicio</h2>
    <?= campo_csrf() ?>
    <?php foreach ($campos as $clave => [$etiqueta, $min, $max, $ayuda]): ?>
    <div class="campo">
        <label for="<?= $clave ?>"><?= e($etiqueta) ?></label>
        <input type="number" id="<?= $clave ?>" name="<?= $clave ?>" required min="<?= $min ?>" max="<?= $max ?>"
               value="<?= e(es_post() ? entrada($clave) : $actuales[$clave]) ?>"
               aria-describedby="ayuda-<?= $clave ?><?= isset($errores[$clave]) ? ' error-' . $clave : '' ?>"<?= isset($errores[$clave]) ? ' aria-invalid="true"' : '' ?>>
        <p class="ayuda" id="ayuda-<?= $clave ?>"><?= e($ayuda) ?></p>
        <?= mensaje_error($errores, $clave) ?>
    </div>
    <?php endforeach; ?>
    <label class="opcion"><input type="checkbox" name="avisos_correo" value="1"<?= $actuales['avisos_correo'] ? ' checked' : '' ?>> Enviar también las notificaciones por correo (cuando el servidor tenga correo configurado)</label>
    <div><button type="submit" class="boton"><i class="ph ph-floppy-disk" aria-hidden="true"></i>Guardar parámetros</button></div>
</form>
<?php require RAIZ . '/includes/plantillas/app_fin.php'; ?>
