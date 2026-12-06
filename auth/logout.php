<?php
/**
 * auth/logout.php
 * ------------------------------------------------------------------
 * Cierra la sesión: borra las variables, elimina la cookie de sesión
 * y destruye la sesión. Luego vuelve al inicio.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/funciones.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vaciamos las variables de sesión.
$_SESSION = [];

// Borramos la cookie de sesión del navegador.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

redirigir(BASE_URL . '/index.php');
