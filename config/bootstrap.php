<?php
/**
 * config/bootstrap.php
 * ------------------------------------------------------------------
 * Carga la configuración del proyecto de forma compatible con:
 *   1. Entorno serverless en Vercel (variables de entorno).
 *   2. Entorno local en Laragon/Apache (config/config.php y config/google.php).
 *
 * No contiene credenciales ni secretos.
 * ------------------------------------------------------------------
 */

if (defined('EMPRENDELOCAL_BOOTSTRAPPED')) {
    return;
}
define('EMPRENDELOCAL_BOOTSTRAPPED', true);

/**
 * Lee una variable de entorno desde $_ENV, $_SERVER o getenv().
 */
function env_valor(string $nombre, string $defecto = ''): string
{
    if (isset($_ENV[$nombre]) && $_ENV[$nombre] !== '') {
        return (string) $_ENV[$nombre];
    }
    if (isset($_SERVER[$nombre]) && $_SERVER[$nombre] !== '') {
        return (string) $_SERVER[$nombre];
    }
    $val = getenv($nombre);
    if ($val !== false && $val !== '') {
        return (string) $val;
    }
    return $defecto;
}

/**
 * Detecta la URL base actual si no se definió BASE_URL explícitamente.
 */
function detectar_base_url(): string
{
    $envUrl = env_valor('BASE_URL');
    if ($envUrl !== '') {
        return rtrim($envUrl, '/');
    }

    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host !== '') {
        $proto = $_SERVER['HTTP_X_FORWARDED_PROTO']
            ?? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');
        // Si viene una lista separada por comas (proxies), tomar el primero.
        if (str_contains($proto, ',')) {
            $proto = trim(explode(',', $proto)[0]);
        }
        return $proto . '://' . $host;
    }

    return '';
}

// Cargar configuración local si existe (en Vercel no existirá porque está en .gitignore).
$rutaConfigLocal = __DIR__ . '/config.php';
if (is_file($rutaConfigLocal)) {
    require_once $rutaConfigLocal;
}

$rutaGoogleLocal = __DIR__ . '/google.php';
if (is_file($rutaGoogleLocal)) {
    require_once $rutaGoogleLocal;
}

// --- Base de datos PostgreSQL (Supabase) ---
if (!defined('DB_HOST')) {
    define('DB_HOST', env_valor('DB_HOST'));
}
if (!defined('DB_PORT')) {
    define('DB_PORT', env_valor('DB_PORT', '5432'));
}
if (!defined('DB_NAME')) {
    define('DB_NAME', env_valor('DB_NAME', 'postgres'));
}
if (!defined('DB_USER')) {
    define('DB_USER', env_valor('DB_USER'));
}
if (!defined('DB_PASS')) {
    define('DB_PASS', env_valor('DB_PASS'));
}
if (!defined('DB_SSLMODE')) {
    define('DB_SSLMODE', env_valor('DB_SSLMODE', 'require'));
}

// --- URL base ---
if (!defined('BASE_URL')) {
    define('BASE_URL', detectar_base_url());
}

// --- Rutas de imágenes locales ---
if (!defined('RUTA_UPLOADS')) {
    define('RUTA_UPLOADS', __DIR__ . '/../assets/img/uploads');
}
if (!defined('URL_UPLOADS')) {
    define('URL_UPLOADS', BASE_URL . '/assets/img/uploads');
}

// --- Google OAuth 2.0 ---
if (!defined('GOOGLE_CLIENT_ID')) {
    define('GOOGLE_CLIENT_ID', env_valor('GOOGLE_CLIENT_ID'));
}
if (!defined('GOOGLE_CLIENT_SECRET')) {
    define('GOOGLE_CLIENT_SECRET', env_valor('GOOGLE_CLIENT_SECRET'));
}
if (!defined('GOOGLE_REDIRECT_URI')) {
    $redirectEnv = env_valor('GOOGLE_REDIRECT_URI');
    define(
        'GOOGLE_REDIRECT_URI',
        $redirectEnv !== '' ? $redirectEnv : (BASE_URL !== '' ? BASE_URL . '/auth/google_callback.php' : '')
    );
}

// --- Supabase Storage (para subidas persistentes en entorno serverless) ---
if (!defined('SUPABASE_URL')) {
    define('SUPABASE_URL', rtrim(env_valor('SUPABASE_URL'), '/'));
}
if (!defined('SUPABASE_SERVICE_ROLE_KEY')) {
    define('SUPABASE_SERVICE_ROLE_KEY', env_valor('SUPABASE_SERVICE_ROLE_KEY'));
}
if (!defined('SUPABASE_STORAGE_BUCKET')) {
    define('SUPABASE_STORAGE_BUCKET', env_valor('SUPABASE_STORAGE_BUCKET', 'productos'));
}

// --- Sesiones ---
// En Vercel (serverless) usamos 'pgsql' para persistir sesiones en PostgreSQL.
if (!defined('SESSION_DRIVER')) {
    $esVercel = env_valor('VERCEL') !== '' || env_valor('VERCEL_ENV') !== '';
    define('SESSION_DRIVER', env_valor('SESSION_DRIVER', $esVercel ? 'pgsql' : 'files'));
}
