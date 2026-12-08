<?php
/**
 * auth/google_callback.php
 * ------------------------------------------------------------------
 * Recibe el código de Google, lo intercambia por un token con cURL
 * y usa ese token para consultar el perfil del usuario.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';

// Si ya hay sesión iniciada, evitamos reprocesar y vamos al panel correspondiente.
if (usuario_actual()) {
    redirigir(url_panel(usuario_actual()['rol']));
}

// Si el usuario canceló o Google devolvió un error, mostramos un aviso.
if (isset($_GET['error'])) {
    unset($_SESSION['google_oauth_state']);
    $_SESSION['error'] = $_GET['error'] === 'access_denied'
        ? 'Se canceló el inicio de sesión con Google.'
        : 'Google no pudo completar el inicio de sesión. Intenta de nuevo.';
    redirigir(BASE_URL . '/auth/login.php');
}

// Comprobamos que la respuesta corresponda a la solicitud guardada en sesión.
$stateRecibido = $_GET['state'] ?? '';
$stateGuardado = $_SESSION['google_oauth_state'] ?? '';
unset($_SESSION['google_oauth_state']);

if (!is_string($stateRecibido) || !is_string($stateGuardado)
    || $stateRecibido === '' || $stateGuardado === ''
    || !hash_equals($stateGuardado, $stateRecibido)) {
    $_SESSION['error'] = 'La solicitud de acceso con Google expiró o no es válida. Intenta de nuevo.';
    redirigir(BASE_URL . '/auth/login.php');
}

// Google debe devolver un código para poder continuar.
$codigo = $_GET['code'] ?? '';
if (!is_string($codigo) || trim($codigo) === '') {
    $_SESSION['error'] = 'No se recibió el código de autorización de Google.';
    redirigir(BASE_URL . '/auth/login.php');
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

    // Enviamos el código a Google para recibir el token de acceso.
    $conexion = curl_init('https://oauth2.googleapis.com/token');
    if ($conexion === false) {
        throw new RuntimeException('No se pudo iniciar la conexión segura con Google.');
    }

    $opcionesConfiguradas = curl_setopt_array($conexion, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'code' => $codigo,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
    ]);

    if (!$opcionesConfiguradas) {
        curl_close($conexion);
        throw new RuntimeException('No se pudo preparar la solicitud de acceso con Google.');
    }

    $respuestaToken = curl_exec($conexion);
    $estadoToken = curl_getinfo($conexion, CURLINFO_HTTP_CODE);
    curl_close($conexion);

    if ($respuestaToken === false || $estadoToken !== 200) {
        throw new RuntimeException('Google no pudo validar la autorización. Intenta de nuevo.');
    }

    $datosToken = json_decode($respuestaToken, true);
    $accessToken = is_array($datosToken) && is_string($datosToken['access_token'] ?? null)
        ? $datosToken['access_token']
        : '';
    if ($accessToken === '') {
        throw new RuntimeException('Google no devolvió un token de acceso válido.');
    }

    // Consultamos el perfil usando el token recibido, sin enviar la contraseña.
    $conexion = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
    if ($conexion === false) {
        throw new RuntimeException('No se pudo consultar tu perfil en Google.');
    }

    $opcionesConfiguradas = curl_setopt_array($conexion, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Authorization: Bearer ' . $accessToken,
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
    ]);

    if (!$opcionesConfiguradas) {
        curl_close($conexion);
        throw new RuntimeException('No se pudo preparar la consulta de perfil de Google.');
    }

    $respuestaPerfil = curl_exec($conexion);
    $estadoPerfil = curl_getinfo($conexion, CURLINFO_HTTP_CODE);
    curl_close($conexion);

    if ($respuestaPerfil === false || $estadoPerfil !== 200) {
        throw new RuntimeException('No se pudo verificar tu perfil de Google. Intenta de nuevo.');
    }

    $perfil = json_decode($respuestaPerfil, true);
    if (!is_array($perfil)) {
        throw new RuntimeException('Google devolvió una respuesta de perfil no válida.');
    }

    $googleId = is_string($perfil['sub'] ?? null) ? trim($perfil['sub']) : '';
    $correo = is_string($perfil['email'] ?? null) ? trim($perfil['email']) : '';
    $nombre = is_string($perfil['name'] ?? null) ? trim($perfil['name']) : '';

    if ($googleId === '' || $correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Google no devolvió un correo electrónico válido.');
    }

    // Solo aceptamos cuentas cuyo correo Google ya verificó.
    if (($perfil['email_verified'] ?? false) !== true) {
        throw new RuntimeException('Tu correo de Google debe estar verificado para continuar.');
    }

    if ($nombre === '') {
        $nombre = explode('@', $correo)[0];
    }
    $nombre = mb_substr($nombre, 0, 100);

    // Buscamos la cuenta por su identificador de Google.
    $pdo = getConexion();
    $stmt = $pdo->prepare(
        'SELECT id, nombre, correo, rol, estado
         FROM usuarios WHERE google_id = ? LIMIT 1'
    );
    $stmt->execute([$googleId]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        // Si no existe por Google ID, buscamos una cuenta con el mismo correo.
        $stmt = $pdo->prepare(
            'SELECT id, nombre, correo, google_id, rol, estado
             FROM usuarios WHERE correo = ? LIMIT 1'
        );
        $stmt->execute([$correo]);
        $usuario = $stmt->fetch();

        if ($usuario) {
            if ($usuario['estado'] !== 'activo') {
                $_SESSION['error'] = 'Tu cuenta está inactiva. Comunícate con el administrador.';
                redirigir(BASE_URL . '/auth/login.php');
            }

            if ($usuario['google_id'] !== null && $usuario['google_id'] !== $googleId) {
                throw new RuntimeException(
                    'Esta cuenta ya está vinculada con otro perfil de Google.'
                );
            }

            // Vinculamos la cuenta existente con su identificador de Google.
            $upd = $pdo->prepare('UPDATE usuarios SET google_id = ? WHERE id = ?');
            $upd->execute([$googleId, (int) $usuario['id']]);
        } else {
            // Si no existe, creamos un cliente que entrará con Google.
            $ins = $pdo->prepare(
                "INSERT INTO usuarios (nombre, correo, password_hash, google_id, rol, estado)
                 VALUES (?, ?, NULL, ?, 'cliente', 'activo')"
            );
            $ins->execute([$nombre, $correo, $googleId]);

            $usuario = [
                'id'     => (int) $pdo->lastInsertId('usuarios_id_seq'),
                'nombre' => $nombre,
                'correo' => $correo,
                'rol'    => 'cliente',
                'estado' => 'activo',
            ];
        }
    }

    // Una cuenta inactiva no puede iniciar sesión aunque el correo esté verificado.
    if ($usuario['estado'] !== 'activo') {
        $_SESSION['error'] = 'Tu cuenta está inactiva. Comunícate con el administrador.';
        redirigir(BASE_URL . '/auth/login.php');
    }

    // Renovamos el identificador de sesión y guardamos los datos del usuario.
    session_regenerate_id(true);

    $_SESSION['usuario'] = [
        'id'     => (int) $usuario['id'],
        'nombre' => $usuario['nombre'],
        'correo' => $usuario['correo'],
        'rol'    => $usuario['rol'],
    ];

    // Redirigimos al panel del rol, igual que el login normal.
    $destino   = url_panel($usuario['rol']);
    $pendiente = $_SESSION['redirect_after_login'] ?? '';
    unset($_SESSION['redirect_after_login']);

    if (is_string($pendiente) && $pendiente !== ''
        && str_starts_with($pendiente, '/')
        && !str_starts_with($pendiente, '//')) {
        $destino = $pendiente;
    }

    redirigir($destino);
} catch (PDOException $e) {
    $_SESSION['error'] = 'Ocurrió un error al guardar tu cuenta. Intenta de nuevo.';
    redirigir(BASE_URL . '/auth/login.php');
} catch (RuntimeException $e) {
    $_SESSION['error'] = $e->getMessage();
    redirigir(BASE_URL . '/auth/login.php');
} catch (Throwable $e) {
    $_SESSION['error'] = 'Ocurrió un error al iniciar sesión con Google. Intenta de nuevo.';
    redirigir(BASE_URL . '/auth/login.php');
}
