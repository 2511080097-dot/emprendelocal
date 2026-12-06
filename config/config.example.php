<?php
/**
 * config.example.php
 * ------------------------------------------------------------------
 * Plantilla de configuración. Cópiala a config.php y ajusta los
 * valores según tu entorno:
 *
 *   copy config\config.example.php config\config.php
 *
 * config.php está en .gitignore, por eso no se sube al repositorio.
 * ------------------------------------------------------------------
 */

// --- Datos de conexión a MySQL ---
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'emprendelocal');
define('DB_USER', 'root');
define('DB_PASS', 'TU_CLAVE_NUEVA');
define('DB_CHARSET', 'utf8mb4');

// --- URL base del proyecto ---
define('BASE_URL', 'http://localhost/emprendelocal');

// --- Rutas para subir imágenes ---
define('RUTA_UPLOADS', __DIR__ . '/../assets/img/uploads');
define('URL_UPLOADS', BASE_URL . '/assets/img/uploads');
