<?php
// Datos de conexión. Con XAMPP por defecto el usuario es root y sin contraseña.
define('DB_HOST', '127.0.0.1');
define('DB_PUERTO', 3306);
define('DB_NOMBRE', 'tutorias_utp');
define('DB_USUARIO', 'root');
define('DB_CLAVE', '');

// Ruta en la que queda el sistema dentro del servidor.
// Si la carpeta se copia a C:\xampp\htdocs\sistema-tutorias, la URL es /sistema-tutorias
define('URL_BASE', '/sistema-tutorias');

// En modo local no hay servidor de correo: el enlace de recuperación se muestra en pantalla.
define('MODO_LOCAL', true);

define('NOMBRE_SISTEMA', 'UTP Tutorías');

date_default_timezone_set('America/Panama');
