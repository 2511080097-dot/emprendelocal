<?php
/**
 * auth/google_login.php
 * ------------------------------------------------------------------
 * Inicia OAuth: guarda un state en la sesión y redirige a Google.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';

// Si el usuario ya inició sesión, lo enviamos directo a su panel.
if (usuario_actual()) {
    redirigir(url_panel(usuario_actual()['rol']));
}

try {
    $rutaConfig = __DIR__ . '/../config/google.php';
    if (!is_file($rutaConfig)) {
        throw new RuntimeException(
            'Copia config/google.example.php como config/google.php y completa tus credenciales.'
        );
    }
    require_once $rutaConfig;

    $clientId = defined('GOOGLE_CLIENT_ID') ? trim((string) GOOGLE_CLIENT_ID) : '';
    $clientSecret = defined('GOOGLE_CLIENT_SECRET') ? trim((string) GOOGLE_CLIENT_SECRET) : '';
    $redirectUri = defined('GOOGLE_REDIRECT_URI') ? trim((string) GOOGLE_REDIRECT_URI) : '';

    if ($clientId === '' || $clientSecret === '' || $redirectUri === ''
        || str_starts_with($clientId, 'TU_') || str_starts_with($clientSecret, 'TU_')) {
        throw new RuntimeException(
            'El acceso con Google aún no está configurado. Completa config/google.php.'
        );
    }

    // Generamos un "state" aleatorio y único para esta solicitud OAuth.
    $state = bin2hex(random_bytes(32));
    $_SESSION['google_oauth_state'] = $state;

    // Estos parámetros indican a Google qué aplicación solicita el acceso.
    $parametros = [
        'client_id' => $clientId,
        'redirect_uri' => $redirectUri,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'prompt' => 'select_account',
    ];
    $urlGoogle = 'https://accounts.google.com/o/oauth2/v2/auth?'
        . http_build_query($parametros, '', '&', PHP_QUERY_RFC3986);
    redirigir($urlGoogle);
} catch (Throwable $e) {
    // Si falta configuración o hay un error, regresamos al login con un aviso.
    $_SESSION['error'] = $e instanceof RuntimeException
        ? $e->getMessage()
        : 'No se pudo iniciar el acceso con Google. Intenta de nuevo.';
    redirigir(BASE_URL . '/auth/login.php');
}
