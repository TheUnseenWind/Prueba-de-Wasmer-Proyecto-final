<?php
require __DIR__ . '/includes/app.php';

// Se cierra con POST (desde el botón del menú) para que un enlace externo no pueda cerrar la sesión.
if (es_post()) {
    verificar_csrf();
    if ($yo = usuario_actual()) {
        registrar_bitacora('Cerró sesión', $yo);
    }
    $_SESSION = [];
    session_destroy();
    session_start();
    avisar('info', 'Sesión cerrada correctamente.');
}

redirigir('login.php');
