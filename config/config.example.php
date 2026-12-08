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

// --- Datos de conexión a Supabase (PostgreSQL) ---
// En Supabase: botón "Connect" -> "Session pooler" (funciona con IPv4).
// Host:    aws-0-XXXX.pooler.supabase.com
// Usuario: postgres.TU_REF_DE_PROYECTO   (OJO: lleva el punto y la referencia)
define('DB_HOST', 'aws-1-us-west-2.pooler.supabase.com');
define('DB_PORT', '5432');
define('DB_NAME', 'postgres');
define('DB_USER', 'postgres.abcuwnwxqoxspuencphd');
define('DB_PASS', 'bjpWTZrd!wV*9Y5');
define('DB_SSLMODE', 'require');

// --- URL base del proyecto ---
define('BASE_URL', 'http://localhost/emprendelocal');

// --- Rutas para subir imágenes ---
define('RUTA_UPLOADS', __DIR__ . '/../assets/img/uploads');
define('URL_UPLOADS', BASE_URL . '/assets/img/uploads');
