<?php
/**
 * includes/session_pg.php
 * ------------------------------------------------------------------
 * Manejador de sesiones en PostgreSQL (Supabase) para entornos
 * serverless como Vercel, donde el sistema de archivos local es
 * efímero entre invocaciones.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../config/conexion.php';

class PostgresSessionHandler implements SessionHandlerInterface
{
    private int $ttl;
    private static bool $tablaVerificada = false;

    public function __construct(int $ttl = 86400)
    {
        $this->ttl = $ttl;
    }

    public function open(string $path, string $name): bool
    {
        if (!self::$tablaVerificada) {
            try {
                $pdo = getConexion();
                $pdo->exec(
                    'CREATE TABLE IF NOT EXISTS php_sessions (
                        id VARCHAR(128) PRIMARY KEY,
                        data TEXT NOT NULL,
                        updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
                    )'
                );
                self::$tablaVerificada = true;
            } catch (Throwable $e) {
                return false;
            }
        }
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        try {
            $pdo = getConexion();
            $stmt = $pdo->prepare(
                "SELECT data FROM php_sessions
                 WHERE id = ?
                   AND updated_at >= NOW() - (? * INTERVAL '1 second')
                 LIMIT 1"
            );
            $stmt->execute([$id, $this->ttl]);
            $fila = $stmt->fetch();
            return $fila ? (string) $fila['data'] : '';
        } catch (Throwable $e) {
            return '';
        }
    }

    public function write(string $id, string $data): bool
    {
        try {
            $pdo = getConexion();
            $stmt = $pdo->prepare(
                'INSERT INTO php_sessions (id, data, updated_at)
                 VALUES (?, ?, NOW())
                 ON CONFLICT (id) DO UPDATE
                 SET data = EXCLUDED.data, updated_at = NOW()'
            );
            return $stmt->execute([$id, $data]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function destroy(string $id): bool
    {
        try {
            $pdo = getConexion();
            $stmt = $pdo->prepare('DELETE FROM php_sessions WHERE id = ?');
            return $stmt->execute([$id]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            $pdo = getConexion();
            $stmt = $pdo->prepare(
                "DELETE FROM php_sessions
                 WHERE updated_at < NOW() - (? * INTERVAL '1 second')"
            );
            $stmt->execute([$max_lifetime]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            return false;
        }
    }
}

/**
 * Inicializa la sesión PHP de forma segura y compatible con serverless.
 * En Vercel (SESSION_DRIVER === 'pgsql') persiste la sesión en Supabase.
 */
function iniciar_sesion_segura(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $esHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (defined('SESSION_DRIVER') && SESSION_DRIVER === 'pgsql' && DB_HOST !== '') {
        $ttl = (int) (ini_get('session.gc_maxlifetime') ?: 86400);
        $handler = new PostgresSessionHandler($ttl);
        session_set_save_handler($handler, true);
    }

    session_start();
}
