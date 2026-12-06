<?php
/**
 * config/google.example.php
 * ------------------------------------------------------------------
 * PLANTILLA de configuración para "Iniciar con Google" (OAuth 2.0).
 *
 * Cómo usarla:
 *   1. Copia este archivo como config/google.php
 *        copy config\google.example.php config\google.php
 *   2. Pega tus credenciales reales en config/google.php.
 *
 * config/google.php está en .gitignore: NUNCA se sube a Git.
 * La REDIRECT_URI debe coincidir EXACTAMENTE con la configurada en
 * Google Cloud Console.
 * ------------------------------------------------------------------
 */

define('GOOGLE_CLIENT_ID', 'TU_CLIENT_ID.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', 'TU_CLIENT_SECRET');
define('GOOGLE_REDIRECT_URI', 'http://localhost/emprendelocal/auth/google_callback.php');
