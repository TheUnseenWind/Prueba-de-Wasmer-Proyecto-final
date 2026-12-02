<?php
function bd(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PUERTO . ';dbname=' . DB_NOMBRE . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USUARIO, DB_CLAVE, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Misma zona horaria que PHP, para que NOW() y date() coincidan
            $pdo->exec("SET time_zone = '-05:00'");
        } catch (PDOException $e) {
            error_log('Conexión fallida: ' . $e->getMessage());
            http_response_code(500);
            exit('No se pudo conectar con la base de datos. Revise los datos de includes/config.php y que MySQL esté encendido.');
        }
    }

    return $pdo;
}

// Atajo para consultas preparadas: consulta('SELECT ... WHERE id = ?', [$id])
function consulta(string $sql, array $parametros = []): PDOStatement
{
    $sentencia = bd()->prepare($sql);
    $sentencia->execute($parametros);
    return $sentencia;
}

function fila(string $sql, array $parametros = []): ?array
{
    $resultado = consulta($sql, $parametros)->fetch();
    return $resultado === false ? null : $resultado;
}

function filas(string $sql, array $parametros = []): array
{
    return consulta($sql, $parametros)->fetchAll();
}

function valor(string $sql, array $parametros = [])
{
    return consulta($sql, $parametros)->fetchColumn();
}
