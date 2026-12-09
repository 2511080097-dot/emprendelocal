<?php
/**
 * conexion.php
 * ------------------------------------------------------------------
 * Crea y devuelve UNA sola conexión PDO a PostgreSQL (Supabase) (patrón singleton
 * sencillo). PDO permite usar consultas preparadas, que evitan
 * inyección SQL.
 *
 * Uso en cualquier página:
 *   require_once __DIR__ . '/../config/conexion.php';
 *   $pdo = getConexion();
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/bootstrap.php';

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
        $dsn = 'pgsql:host=' . DB_HOST
             . ';port=' . DB_PORT
             . ';dbname=' . DB_NAME
             . ';sslmode=' . DB_SSLMODE;

        // Opciones recomendadas de PDO:
        // - ERRMODE_EXCEPTION: los errores se lanzan como excepciones.
        // - FETCH_ASSOC: los resultados llegan como arreglos asociativos.
        // - EMULATE_PREPARES=false: consultas preparadas reales (el pooler en modo
        //   transacción, puerto 6543, no las soporta; por eso se emulan ahí).
        $opciones = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => (DB_PORT === '6543'),
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
        try {
            $pdo->exec('ALTER TABLE productos ADD COLUMN IF NOT EXISTS descuento NUMERIC(5,2) NOT NULL DEFAULT 0');
        } catch (PDOException $e) {
            // El formulario volverá a comprobar el dato y mostrará el error correspondiente.
        }
    }

    return $pdo;
}
