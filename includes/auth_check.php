<?php
/**
 * auth_check.php
 * ------------------------------------------------------------------
 * Se incluye al inicio de TODA página privada. Comprueba que haya
 * una sesión iniciada y, si se indica, que el rol sea el correcto.
 *
 * Ejemplos de uso:
 *   require_once __DIR__ . '/../includes/auth_check.php';
 *   require_rol(['emprendedor']);          // solo emprendedores
 *   require_rol(['admin']);                // solo admin
 *   require_rol(['cliente', 'admin']);     // cliente o admin
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/funciones.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Devuelve los datos del usuario logueado o null si no hay sesión.
 */
function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

/**
 * Devuelve la URL del panel principal según el rol.
 */
function url_panel(string $rol): string
{
    if ($rol === 'emprendedor') {
        return BASE_URL . '/emprendedor/dashboard.php';
    }
    if ($rol === 'admin') {
        return BASE_URL . '/admin/panel.php';
    }
    return BASE_URL . '/index.php';
}

/**
 * Obliga a tener sesión iniciada. Si no hay, manda al login.
 */
function require_login(): void
{
    if (!usuario_actual()) {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $_SESSION['redirect_after_login'] = $uri;
        $_SESSION['error'] = 'Inicia sesión para continuar.';

        $rolLogin = 'cliente';
        if (str_contains($uri, '/emprendedor/')) {
            $rolLogin = 'emprendedor';
        } elseif (str_contains($uri, '/admin/')) {
            $rolLogin = 'admin';
        }
        redirigir(BASE_URL . '/auth/login.php?rol=' . $rolLogin);
    }
}

/**
 * Obliga a tener sesión Y uno de los roles permitidos.
 * Si el rol no corresponde, regresa al inicio con un mensaje.
 */
function require_rol(array $rolesPermitidos): void
{
    require_login();

    $rol = usuario_actual()['rol'] ?? '';
    if (!in_array($rol, $rolesPermitidos, true)) {
        $_SESSION['error'] = 'No tienes permiso para acceder a esa sección.';
        redirigir(BASE_URL . '/index.php');
    }

    // Si es emprendedor y accede a páginas operativas del panel,
    // validamos que su tienda haya sido aprobada (estado = 'activa').
    if ($rol === 'emprendedor') {
        $scriptActual = basename($_SERVER['SCRIPT_NAME'] ?? '');
        $permitidasSinActivar = ['solicitud.php', 'plan.php'];
        if (!in_array($scriptActual, $permitidasSinActivar, true)) {
            try {
                $pdo = getConexion();
                $tienda = tienda_de_usuario($pdo, (int) usuario_actual()['id']);
                if ($tienda && $tienda['estado'] !== 'activa') {
                    $_SESSION['error'] = 'Tu tienda aún no está activa. Revisa el estado de tu solicitud.';
                    redirigir(BASE_URL . '/emprendedor/solicitud.php');
                }
            } catch (PDOException $e) {
                // Si falla la BD, la propia página mostrará el mensaje amigable.
            }
        }
    }
}
