<?php
// Secciones del menú lateral de cada rol (Fase 2, tabla 3.4).
// clave => [texto, ícono de Phosphor, ruta]
const MENUS = [
    'estudiante' => [
        'inicio'      => ['Inicio', 'house', 'estudiante/inicio.php'],
        'buscar'      => ['Buscar tutorías', 'magnifying-glass', 'estudiante/buscar.php'],
        'solicitudes' => ['Mis solicitudes', 'list-dashes', 'estudiante/solicitudes.php'],
        'historial'   => ['Historial', 'clock-counter-clockwise', 'estudiante/historial.php'],
        'encuestas'   => ['Encuestas', 'clipboard-text', 'estudiante/encuestas.php'],
        'eventos'     => ['Eventos', 'confetti', 'estudiante/eventos.php'],
        'perfil'      => ['Mi perfil', 'user-circle', 'perfil.php'],
    ],
    'tutor' => [
        'inicio'         => ['Inicio', 'house', 'tutor/inicio.php'],
        'solicitudes'    => ['Solicitudes', 'bell-ringing', 'tutor/solicitudes.php'],
        'agenda'         => ['Mi agenda', 'calendar-check', 'tutor/agenda.php'],
        'disponibilidad' => ['Disponibilidad', 'clock', 'tutor/disponibilidad.php'],
        'historial'      => ['Historial', 'clock-counter-clockwise', 'tutor/historial.php'],
        'perfil'         => ['Mi perfil', 'user-circle', 'perfil.php'],
    ],
    'coordinador' => [
        'inicio'      => ['Inicio', 'house', 'coordinador/inicio.php'],
        'reportes'    => ['Reportes', 'chart-bar', 'coordinador/reportes.php'],
        'tutores'     => ['Gestión de tutores', 'users-three', 'coordinador/tutores.php'],
        'reservas'    => ['Reservas', 'calendar', 'coordinador/reservas.php'],
        'comunicados' => ['Comunicados', 'megaphone', 'coordinador/comunicados.php'],
        'encuestas'   => ['Encuestas', 'clipboard-text', 'coordinador/encuestas.php'],
        'eventos'     => ['Eventos', 'confetti', 'coordinador/eventos.php'],
        'perfil'      => ['Mi perfil', 'user-circle', 'perfil.php'],
    ],
    'administrador' => [
        'inicio'     => ['Inicio', 'house', 'admin/inicio.php'],
        'usuarios'   => ['Usuarios', 'user-gear', 'admin/usuarios.php'],
        'roles'      => ['Roles', 'shield-check', 'admin/roles.php'],
        'catalogos'  => ['Catálogos', 'folder', 'admin/catalogos.php'],
        'parametros' => ['Parámetros', 'sliders-horizontal', 'admin/parametros.php'],
        'bitacora'   => ['Bitácoras', 'scroll', 'admin/bitacora.php'],
        'perfil'     => ['Mi perfil', 'user-circle', 'perfil.php'],
    ],
];
