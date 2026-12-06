<?php
/**
 * conexion.php
 * ------------------------------------------------------------------
 * Crea y devuelve UNA sola conexión PDO a MySQL (patrón singleton
 * sencillo). PDO permite usar consultas preparadas, que evitan
 * inyección SQL.
 *
 * Uso en cualquier página:
 *   require_once __DIR__ . '/../config/conexion.php';
 *   $pdo = getConexion();
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/config.php';

/**
 * Devuelve la conexión PDO. La primera vez la crea; después reutiliza
 * la misma (la guarda en una variable static).
 *
 * Si falla, lanza una PDOException para que cada página decida cómo
 * mostrar el error de forma amigable.
 */
function getConexion(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        // DSN: cadena con el motor, servidor, puerto, base y codificación.
        $dsn = 'mysql:host=' . DB_HOST
             . ';port=' . DB_PORT
             . ';dbname=' . DB_NAME
             . ';charset=' . DB_CHARSET;

        // Opciones recomendadas de PDO:
        // - ERRMODE_EXCEPTION: los errores se lanzan como excepciones.
        // - FETCH_ASSOC: los resultados llegan como arreglos asociativos.
        // - EMULATE_PREPARES=false: consultas preparadas reales en MySQL.
        $opciones = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
    }

    return $pdo;
}
