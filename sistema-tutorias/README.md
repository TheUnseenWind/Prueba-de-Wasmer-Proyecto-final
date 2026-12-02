# Sistema de Gestión de Tutorías Académicas · Fase 4

Aplicación web en PHP y MySQL del Tema 3 (Ingeniería Web · Grupo 1SF133 · UTP).
Es la versión conectada a base de datos de la interfaz que se entregó en la Fase 3.

## Requisitos

- PHP 8.1 o superior con la extensión `pdo_mysql` (viene activada en XAMPP).
- MySQL 8 o MariaDB 10.4 o superior.
- Apache (XAMPP, WAMP o Laragon). También funciona con el servidor integrado de PHP.

## Instalación con XAMPP

1. Copiar la carpeta `sistema-tutorias` dentro de `C:\xampp\htdocs\`.
2. Encender **Apache** y **MySQL** desde el panel de XAMPP.
3. Abrir <http://localhost/phpmyadmin>, ir a **Importar** y subir `database/tutorias_utp.sql`.
   El script crea la base `tutorias_utp` con todas las tablas y los datos de prueba.
4. Abrir <http://localhost/sistema-tutorias/>.

Si MySQL tiene contraseña o la carpeta tiene otro nombre, cambiar los datos en `includes/config.php`
(`DB_USUARIO`, `DB_CLAVE` y `URL_BASE`).

Sin XAMPP, desde la carpeta que contiene a `sistema-tutorias`:

```bash
mysql -u root < sistema-tutorias/database/tutorias_utp.sql
php -S localhost:8080
# abrir http://localhost:8080/sistema-tutorias/
```

## Cuentas de prueba

Contraseña de todas: `tutoria123`

| Cuenta | Rol |
|---|---|
| estudiante@utp.ac.pa | Estudiante (Ana Morales) |
| estudiante2@utp.ac.pa | Estudiante (Luis González) |
| tutor@utp.ac.pa | Tutor (Juan Castillo) |
| tutor3@utp.ac.pa | Tutora (Laura Méndez) |
| coord@utp.ac.pa | Coordinadora (Martha Quintero) |
| admin@utp.ac.pa | Administradora (Rosa Herrera) |
| tutor2@utp.ac.pa | Tutor suspendido: no puede entrar |
| nuevo@utp.ac.pa | Trabajador sin rol: no puede entrar |

Las fechas de las tutorías de prueba se calculan el día en que se importa el script.
Para volver al estado inicial basta con importar `tutorias_utp.sql` otra vez.

## Estructura

```
sistema-tutorias/
├── index.php, como-funciona.php, noticias.php ...   sitio público
├── login.php, registro.php, recuperar.php ...       acceso
├── perfil.php, notificaciones.php                   comunes a todos los roles
├── estudiante/   tutor/   coordinador/   admin/     una carpeta por rol
├── includes/
│   ├── config.php        datos de conexión
│   ├── conexion.php      PDO y funciones de consulta
│   ├── app.php           sesión, CSRF, control de acceso, utilidades
│   ├── menu.php          secciones del menú de cada rol
│   └── plantillas/       cabeceras, menú lateral, pie y panel de inicio
├── assets/css/estilos.css
├── assets/js/app.js
└── database/tutorias_utp.sql
```

## Seguridad aplicada

- Contraseñas guardadas con `password_hash` (bcrypt); nunca en texto plano.
- Todas las consultas usan sentencias preparadas de PDO.
- Todo lo que se imprime pasa por `htmlspecialchars` (función `e()`).
- Token CSRF en cada formulario que cambia datos.
- Cada página privada revisa en la base de datos el rol y el estado de la cuenta (`requiere_rol`).
- Bloqueo de 5 minutos después de 3 contraseñas incorrectas seguidas.
- Las carpetas `includes/` y `database/` no se pueden abrir desde el navegador (`.htaccess`).
- La sesión se regenera al iniciar sesión y la cookie es `HttpOnly` y `SameSite=Lax`.
