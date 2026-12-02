<?php
// Archivo que cargan todas las páginas: configuración, conexión, sesión y funciones comunes.
define('RAIZ', dirname(__DIR__));

require RAIZ . '/includes/config.php';
require RAIZ . '/includes/conexion.php';
require RAIZ . '/includes/menu.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'path'     => URL_BASE . '/',
]);
session_name('tutorias_utp');
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

const ESTADOS = [
    'pendiente'  => ['Pendiente',  'pendiente'],
    'confirmada' => ['Confirmada', 'confirmada'],
    'realizada'  => ['Realizada',  'realizada'],
    'cancelada'  => ['Cancelada',  'cancelada'],
    'rechazada'  => ['Rechazada',  'rechazada'],
];

const NOMBRES_ROL = [
    'estudiante'    => 'Estudiante',
    'tutor'         => 'Tutor',
    'coordinador'   => 'Coordinador',
    'administrador' => 'Administrador',
    'pendiente'     => 'Sin rol (pendiente)',
];

// ---------------------------------------------------------------
// Utilidades generales
// ---------------------------------------------------------------
function e($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function url(string $ruta = ''): string
{
    return URL_BASE . '/' . ltrim($ruta, '/');
}

function redirigir(string $ruta): void
{
    header('Location: ' . url($ruta));
    exit;
}

// Después de un POST se vuelve a la misma página con GET (patrón PRG),
// así recargar el navegador no repite la acción.
function recargar(): void
{
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

function es_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function entrada(string $clave, string $defecto = ''): string
{
    return isset($_POST[$clave]) && is_string($_POST[$clave]) ? trim($_POST[$clave]) : $defecto;
}

function get(string $clave, string $defecto = ''): string
{
    return isset($_GET[$clave]) && is_string($_GET[$clave]) ? trim($_GET[$clave]) : $defecto;
}

function entero($valor): int
{
    return filter_var($valor, FILTER_VALIDATE_INT) !== false ? (int) $valor : 0;
}

function correo_institucional(string $correo): bool
{
    return filter_var($correo, FILTER_VALIDATE_EMAIL) !== false
        && str_ends_with(mb_strtolower($correo), '@utp.ac.pa');
}

// ---------------------------------------------------------------
// Mensajes de una sola vez (se muestran al cargar la siguiente página)
// ---------------------------------------------------------------
function avisar(string $tipo, string $mensaje): void
{
    $_SESSION['avisos'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function tomar_avisos(): array
{
    $avisos = $_SESSION['avisos'] ?? [];
    unset($_SESSION['avisos']);
    return $avisos;
}

// ---------------------------------------------------------------
// Protección CSRF: cada formulario POST lleva un token de la sesión
// ---------------------------------------------------------------
function token_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . token_csrf() . '">';
}

function verificar_csrf(): void
{
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || !hash_equals(token_csrf(), $enviado)) {
        avisar('error', 'La sesión del formulario expiró. Vuelve a intentarlo.');
        recargar();
    }
}

// ---------------------------------------------------------------
// Errores de validación junto a cada campo
// ---------------------------------------------------------------
function atributos_error(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? ' aria-invalid="true" aria-describedby="error-' . $campo . '"' : '';
}

function mensaje_error(array $errores, string $campo): string
{
    return isset($errores[$campo])
        ? '<p class="campo-error" id="error-' . $campo . '">' . e($errores[$campo]) . '</p>'
        : '';
}

// ---------------------------------------------------------------
// Sesión del usuario y control de acceso por rol
// ---------------------------------------------------------------
function buscar_usuario(int $id): ?array
{
    return fila(
        'SELECT u.*, r.clave AS rol, t.estado AS estado_tutor
           FROM usuario u
           JOIN rol r ON r.id = u.rol_id
           LEFT JOIN tutor t ON t.usuario_id = u.id
          WHERE u.id = ?',
        [$id]
    );
}

function usuario_actual(): ?array
{
    static $usuario = false;
    if ($usuario === false) {
        $usuario = isset($_SESSION['usuario_id']) ? buscar_usuario((int) $_SESSION['usuario_id']) : null;
    }
    return $usuario;
}

function inicio_de_rol(string $rol): string
{
    return [
        'estudiante'    => 'estudiante/inicio.php',
        'tutor'         => 'tutor/inicio.php',
        'coordinador'   => 'coordinador/inicio.php',
        'administrador' => 'admin/inicio.php',
    ][$rol] ?? 'login.php';
}

function iniciar_sesion(array $usuario): void
{
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = (int) $usuario['id'];
    unset($_SESSION['csrf']);
}

// Se llama al inicio de cada página privada. Revisa en la base de datos
// que la cuenta siga activa y con el mismo rol (por si el administrador
// la cambió mientras la persona tenía la sesión abierta).
function requiere_rol(string ...$roles): array
{
    $yo = usuario_actual();

    if (!$yo) {
        avisar('info', 'Inicia sesión para continuar.');
        redirigir('login.php');
    }

    $sin_acceso = !$yo['activo'] || $yo['rol'] === 'pendiente'
        || ($yo['rol'] === 'tutor' && $yo['estado_tutor'] === 'suspendido');
    if ($sin_acceso) {
        session_destroy();
        session_start();
        avisar('error', 'Tu cuenta ya no tiene acceso al sistema. Contacta a la coordinación.');
        redirigir('login.php');
    }

    if ($roles && !in_array($yo['rol'], $roles, true)) {
        http_response_code(403);
        $titulo = 'Sin acceso';
        $seccion = '';
        require RAIZ . '/includes/plantillas/app_inicio.php';
        echo '<div class="tarjeta vacio"><p><strong>No tienes permiso para abrir esta sección.</strong></p>'
           . '<p>Cada rol solo puede entrar a sus propias secciones.</p>'
           . '<p><a class="boton" href="' . e(url(inicio_de_rol($yo['rol']))) . '">Ir a mi inicio</a></p></div>';
        require RAIZ . '/includes/plantillas/app_fin.php';
        exit;
    }

    return $yo;
}

function nombre_completo(array $fila, string $prefijo = ''): string
{
    return trim(($fila[$prefijo . 'nombre'] ?? '') . ' ' . ($fila[$prefijo . 'apellido'] ?? ''));
}

// ---------------------------------------------------------------
// Parámetros, notificaciones y bitácora
// ---------------------------------------------------------------
function parametro(string $clave): int
{
    static $cache = null;
    if ($cache === null) {
        $cache = consulta('SELECT clave, valor FROM parametro')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return (int) ($cache[$clave] ?? 0);
}

function notificar(int $usuario_id, string $mensaje): void
{
    consulta('INSERT INTO notificacion (usuario_id, mensaje) VALUES (?, ?)', [$usuario_id, mb_substr($mensaje, 0, 255)]);
}

function notificar_rol(string $rol, string $mensaje): void
{
    consulta(
        'INSERT INTO notificacion (usuario_id, mensaje)
         SELECT u.id, ? FROM usuario u JOIN rol r ON r.id = u.rol_id WHERE r.clave = ? AND u.activo = 1',
        [mb_substr($mensaje, 0, 255), $rol]
    );
}

function registrar_bitacora(string $accion, ?array $quien = null): void
{
    $quien = $quien ?? usuario_actual();
    consulta(
        'INSERT INTO bitacora (usuario_id, correo, accion, ip) VALUES (?, ?, ?, ?)',
        [$quien['id'] ?? null, $quien['correo'] ?? 'sistema', mb_substr($accion, 0, 255), $_SERVER['REMOTE_ADDR'] ?? null]
    );
}

// ---------------------------------------------------------------
// Fechas en español (sin depender de la extensión intl)
// ---------------------------------------------------------------
function fecha_corta(string $fecha): string
{
    $dias = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $t = strtotime($fecha);
    return $dias[(int) date('w', $t)] . ' ' . date('j', $t) . ' ' . $meses[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

function fecha_larga(string $fecha): string
{
    $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = strtotime($fecha);
    return $dias[(int) date('w', $t)] . ' ' . date('j', $t) . ' de ' . $meses[(int) date('n', $t) - 1] . ' de ' . date('Y', $t);
}

function hora_12(string $hora): string
{
    [$h, $m] = array_map('intval', explode(':', $hora));
    return (($h % 12) ?: 12) . ':' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . ($h < 12 ? ' a. m.' : ' p. m.');
}

function fecha_hora(string $momento): string
{
    return fecha_corta($momento) . ', ' . hora_12(date('H:i', strtotime($momento)));
}

function horario(array $t): string
{
    return fecha_corta($t['fecha']) . ' · ' . hora_12($t['hora_inicio']) . ' – ' . hora_12($t['hora_fin']);
}

function horas_hasta(string $fecha, string $hora): float
{
    return (strtotime($fecha . ' ' . $hora) - time()) / 3600;
}

// ---------------------------------------------------------------
// Piezas pequeñas de interfaz
// ---------------------------------------------------------------
function insignia(string $estado): string
{
    [$texto, $clase] = ESTADOS[$estado] ?? [ucfirst($estado), 'neutra'];
    return '<span class="insignia insignia-' . $clase . '">' . e($texto) . '</span>';
}

function estrellas(?int $n): string
{
    if (!$n) {
        return '<span class="texto-suave">—</span>';
    }
    return '<span class="estrellas" aria-label="' . $n . ' de 5 estrellas">'
        . str_repeat('★', $n) . str_repeat('☆', 5 - $n) . '</span>';
}

function opciones(array $lista, $seleccionado = '', string $vacia = ''): string
{
    $html = $vacia !== '' ? '<option value="">' . e($vacia) . '</option>' : '';
    foreach ($lista as $valor => $texto) {
        $marcado = (string) $valor === (string) $seleccionado ? ' selected' : '';
        $html .= '<option value="' . e($valor) . '"' . $marcado . '>' . e($texto) . '</option>';
    }
    return $html;
}
