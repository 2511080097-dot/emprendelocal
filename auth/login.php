<?php
/**
 * auth/login.php
 * ------------------------------------------------------------------
 * Login único con diseño split-screen según el rol:
 *   ?rol=cliente | emprendedor | admin (por defecto: cliente)
 *
 * Mantiene sesión, CSRF, password_verify() y redirección por rol.
 * No muestra navbar, footer ni bloque de cuentas de prueba.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';

if (usuario_actual()) {
    redirigir(url_panel(usuario_actual()['rol']));
}

$rolVista = $_GET['rol'] ?? 'cliente';
if (!in_array($rolVista, ['cliente', 'emprendedor', 'admin'], true)) {
    $rolVista = 'cliente';
}

// Recordar correo si el usuario marcó "Recordarme" previamente.
$correoRecordado = isset($_COOKIE['el_recordar_correo']) && is_string($_COOKIE['el_recordar_correo'])
    ? trim($_COOKIE['el_recordar_correo'])
    : '';

$error = '';
$correo = $correoRecordado;
$recordarme = ($correoRecordado !== '');
$rolEnlaceAlterno = null;

$flashMensaje = $_SESSION['mensaje'] ?? null;
$flashError   = $_SESSION['error'] ?? null;
unset($_SESSION['mensaje'], $_SESSION['error']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verificar_csrf();

    $rolPost = $_POST['rol_vista'] ?? $rolVista;
    if (in_array($rolPost, ['cliente', 'emprendedor', 'admin'], true)) {
        $rolVista = $rolPost;
    }

    $correo     = trim($_POST['correo'] ?? '');
    $password   = $_POST['password'] ?? '';
    $recordarme = isset($_POST['recordarme']);

    if ($correo === '' || $password === '') {
        $error = 'Ingresa tu correo y tu contraseña.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo no tiene un formato válido.';
    } else {
        try {
            $pdo = getConexion();

            $stmt = $pdo->prepare(
                'SELECT id, nombre, correo, password_hash, rol, estado
                 FROM usuarios WHERE correo = ? LIMIT 1'
            );
            $stmt->execute([$correo]);
            $usuario = $stmt->fetch();

            if (!$usuario) {
                $error = 'Correo o contraseña incorrectos.';
            } elseif ($usuario['password_hash'] === null) {
                $error = 'Esta cuenta se creó con Google. Usa el botón "Iniciar con Google".';
            } elseif ($usuario['estado'] !== 'activo') {
                $error = 'Tu cuenta está inactiva. Comunícate con el administrador.';
            } elseif (!password_verify($password, $usuario['password_hash'])) {
                $error = 'Correo o contraseña incorrectos.';
            } elseif ($usuario['rol'] !== $rolVista) {
                // El usuario intentó ingresar por el acceso de otro rol.
                $nombresRol = [
                    'cliente'     => 'cliente',
                    'emprendedor' => 'emprendedor',
                    'admin'       => 'administrador',
                ];
                $rolRealTexto = $nombresRol[$usuario['rol']] ?? $usuario['rol'];
                $rolEnlaceAlterno = $usuario['rol'];
                $error = 'Tu cuenta pertenece al perfil de ' . $rolRealTexto
                    . '. Inicia sesión desde el acceso correspondiente.';
            } else {
                session_regenerate_id(true);

                $_SESSION['usuario'] = [
                    'id'     => (int) $usuario['id'],
                    'nombre' => $usuario['nombre'],
                    'correo' => $usuario['correo'],
                    'rol'    => $usuario['rol'],
                ];

                // Guardar o limpiar cookie de correo recordado.
                if ($recordarme) {
                    setcookie('el_recordar_correo', $usuario['correo'], [
                        'expires'  => time() + (30 * 86400),
                        'path'     => '/',
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                } else {
                    setcookie('el_recordar_correo', '', [
                        'expires'  => time() - 3600,
                        'path'     => '/',
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                }

                // Redirección según rol (y estado de solicitud si es emprendedor).
                $destino = url_panel($usuario['rol']);
                if ($usuario['rol'] === 'emprendedor') {
                    $tienda = tienda_de_usuario($pdo, (int) $usuario['id']);
                    if ($tienda && $tienda['estado'] !== 'activa') {
                        $destino = BASE_URL . '/emprendedor/solicitud.php';
                    }
                }

                $pendiente = $_SESSION['redirect_after_login'] ?? '';
                unset($_SESSION['redirect_after_login']);

                if (is_string($pendiente) && $pendiente !== ''
                    && str_starts_with($pendiente, '/')
                    && !str_starts_with($pendiente, '//')) {
                    // Solo retomamos rutas compatibles con su rol.
                    if ($usuario['rol'] === 'emprendedor' && isset($tienda) && $tienda && $tienda['estado'] !== 'activa') {
                        $destino = BASE_URL . '/emprendedor/solicitud.php';
                    } else {
                        $destino = $pendiente;
                    }
                }

                redirigir($destino);
            }
        } catch (PDOException $e) {
            $error = 'Ocurrió un error al iniciar sesión. Intenta de nuevo.';
        }
    }
}

// Configuración visual por tema/rol.
$temas = [
    'cliente' => [
        'titulo_tab'    => 'Iniciar sesión',
        'subtitulo'     => 'Ingresa a tu cuenta para seguir tus pedidos y comprar en Cañete.',
        'badge'         => 'Acceso Clientes',
        'badge_icono'   => 'bi-bag-heart-fill',
        'imagen'        => BASE_URL . '/assets/img/comunidad/login-cliente.jpg',
        'titular'       => 'Compra local, apoya lo nuestro',
        'texto'         => 'Descubre tiendas auténticas de Cañete, arma tu carrito y coordina directo con cada emprendedor.',
        'frase'         => 'Cada pedido fortalece a un negocio de tu distrito.',
        'mostrar_google'=> true,
        'registro_texto'=> '¿No tienes cuenta?',
        'registro_link' => 'Regístrate como cliente',
        'registro_url'  => BASE_URL . '/auth/registrar.php?tipo=cliente',
    ],
    'emprendedor' => [
        'titulo_tab'    => 'Acceso Emprendedores',
        'subtitulo'     => 'Administra tu tienda, catálogo, stock y pedidos desde un solo lugar.',
        'badge'         => 'Comunidad Emprendedora',
        'badge_icono'   => 'bi-shop',
        'imagen'        => BASE_URL . '/assets/img/comunidad/login-emprendedor.jpg',
        'titular'       => '¡TUS IDEAS MERECEN LLEGAR MÁS LEJOS!',
        'texto'         => 'Conoce algunos negocios activos de la comunidad EmprendeLocal.',
        'frase'         => 'Impulsa tu negocio en toda la provincia de Cañete.',
        'mostrar_google'=> true,
        'registro_texto'=> '¿Aún no vendes aquí?',
        'registro_link' => 'Registra tu emprendimiento',
        'registro_url'  => BASE_URL . '/auth/registrar.php?tipo=emprendedor',
    ],
    'admin' => [
        'titulo_tab'    => 'Panel de administración',
        'subtitulo'     => 'Acceso exclusivo para administradores de EmprendeLocal.',
        'badge'         => 'Administración',
        'badge_icono'   => 'bi-shield-lock-fill',
        'imagen'        => BASE_URL . '/assets/img/comunidad/login-admin.jpg',
        'titular'       => 'Panel de administración',
        'texto'         => 'Supervisa solicitudes de nuevos emprendimientos, planes, tiendas activas y métricas de la plataforma.',
        'frase'         => 'Gestión segura y centralizada · Cañete, Perú',
        'mostrar_google'=> false,
        'registro_texto'=> '',
        'registro_link' => '',
        'registro_url'  => '',
    ],
];
$tema = $temas[$rolVista];

$emprendedoresCollage = [];
$errorCargaTiendas = false;
if ($rolVista === 'emprendedor') {
    try {
        $stmt = getConexion()->query(
            "SELECT nombre_comercial, logo, rubro, distrito
             FROM tiendas
             WHERE estado = 'activa'
             ORDER BY fecha_registro DESC, id DESC
             LIMIT 3"
        );

        foreach ($stmt->fetchAll() as $tiendaActiva) {
            $detalle = array_filter([
                $tiendaActiva['rubro'] ?? '',
                $tiendaActiva['distrito'] ?? '',
            ]);

            $emprendedoresCollage[] = [
                'foto'    => url_imagen($tiendaActiva['logo'] ?? null),
                'negocio' => $tiendaActiva['nombre_comercial'],
                'frase'   => implode(' · ', $detalle),
            ];
        }
    } catch (PDOException $e) {
        error_log('No se pudieron cargar las tiendas del acceso emprendedor: ' . $e->getMessage());
        $errorCargaTiendas = true;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($tema['titulo_tab']); ?> | EmprendeLocal</title>

    <link rel="icon" type="image/svg+xml" href="<?php echo BASE_URL; ?>/assets/img/brand/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo BASE_URL; ?>/assets/img/brand/favicon.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script>
        (function () {
            try {
                var guardado = localStorage.getItem('emprendelocal_theme');
                var prefiereOscuro = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var tema = (guardado === 'dark' || guardado === 'light') ? guardado : (prefiereOscuro ? 'dark' : 'light');
                document.documentElement.setAttribute('data-bs-theme', tema);
            } catch (e) {}
        })();
    </script>
    <link href="<?php echo BASE_URL; ?>/assets/css/auth.css" rel="stylesheet">
</head>
<body class="auth-body <?php echo $rolVista === 'admin' ? 'auth-body--admin' : ''; ?>">

<button type="button"
        class="btn auth-tema-toggle"
        data-tema-toggle
        aria-label="Cambiar a modo oscuro"
        aria-pressed="false"
        title="Cambiar entre modo claro y oscuro">
    <i class="bi bi-moon-stars-fill" aria-hidden="true" data-tema-icono></i>
</button>

<div class="auth-card <?php echo $rolVista === 'admin' ? 'auth-card--admin' : ''; ?>">
    <div class="row g-0">
        <!-- Mitad izquierda visual -->
        <div class="col-lg-6">
            <div class="auth-visual auth-visual--<?php echo e($rolVista); ?>">
                <img src="<?php echo e($tema['imagen']); ?>" alt="<?php echo e($tema['titular']); ?>" class="auth-visual-img">
                <div class="auth-visual-overlay"></div>

                <div class="auth-visual-contenido d-flex justify-content-between align-items-center mb-4">
                    <a href="<?php echo BASE_URL; ?>/index.php" class="d-inline-flex align-items-center text-decoration-none">
                        <img src="<?php echo BASE_URL; ?>/assets/img/brand/logo-blanco.svg"
                             alt="EmprendeLocal" class="auth-logo-img">
                    </a>
                    <span class="auth-badge-tema">
                        <i class="bi <?php echo e($tema['badge_icono']); ?>"></i>
                        <?php echo e($tema['badge']); ?>
                    </span>
                </div>

                <div class="auth-visual-contenido my-auto py-3">
                    <h1 class="display-6 fw-bold mb-3 <?php echo $rolVista === 'emprendedor' ? 'text-uppercase' : ''; ?>">
                        <?php echo e($tema['titular']); ?>
                    </h1>
                    <p class="mb-3 opacity-90" style="max-width: 440px;">
                        <?php echo e($tema['texto']); ?>
                    </p>

                    <?php if ($rolVista === 'emprendedor'): ?>
                        <div class="d-none d-md-grid gap-2 mt-4">
                            <?php if (empty($emprendedoresCollage)): ?>
                                <div class="auth-collage-item small text-light opacity-75">
                                    <?php echo $errorCargaTiendas
                                        ? 'No se pudieron cargar las tiendas en este momento.'
                                        : 'Aún no hay tiendas activas para mostrar.'; ?>
                                </div>
                            <?php else: ?>
                                <?php foreach ($emprendedoresCollage as $emp): ?>
                                    <div class="auth-collage-item d-flex align-items-center gap-3">
                                        <img src="<?php echo e($emp['foto']); ?>"
                                             alt="<?php echo e($emp['negocio']); ?>"
                                             class="auth-collage-foto">
                                        <div>
                                            <div class="fw-bold small text-white"><?php echo e($emp['negocio']); ?></div>
                                            <?php if ($emp['frase'] !== ''): ?>
                                                <div class="small text-light opacity-75" style="font-size: 0.78rem;">
                                                    <?php echo e($emp['frase']); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="auth-visual-contenido d-none d-lg-flex justify-content-between align-items-center pt-3 border-top border-white border-opacity-25 small opacity-75">
                    <span><?php echo e($tema['frase']); ?></span>
                    <a href="<?php echo BASE_URL; ?>/index.php" class="text-white text-decoration-none fw-semibold">
                        <i class="bi bi-arrow-left me-1"></i>Inicio
                    </a>
                </div>
            </div>
        </div>

        <!-- Mitad derecha formulario -->
        <div class="col-lg-6 d-flex align-items-center">
            <div class="auth-form-panel w-100">
                <?php if ($rolVista !== 'admin'): ?>
                    <div class="auth-tabs-rol mb-4" role="tablist" aria-label="Tipo de acceso">
                        <a href="<?php echo BASE_URL; ?>/auth/login.php?rol=cliente"
                           class="auth-tab-rol <?php echo $rolVista === 'cliente' ? 'active' : ''; ?>">
                            <i class="bi bi-bag me-1"></i> Soy cliente
                        </a>
                        <a href="<?php echo BASE_URL; ?>/auth/login.php?rol=emprendedor"
                           class="auth-tab-rol <?php echo $rolVista === 'emprendedor' ? 'active' : ''; ?>">
                            <i class="bi bi-shop me-1"></i> Soy emprendedor
                        </a>
                    </div>
                <?php else: ?>
                    <div class="mb-3">
                        <img src="<?php echo BASE_URL; ?>/assets/img/brand/logo-blanco.svg"
                             alt="EmprendeLocal" style="height: 32px;">
                    </div>
                <?php endif; ?>

                <h2 class="h3 fw-bold mb-1"><?php echo e($tema['titulo_tab']); ?></h2>
                <p class="small mb-4 <?php echo $rolVista === 'admin' ? 'text-secondary' : 'text-muted'; ?>">
                    <?php echo e($tema['subtitulo']); ?>
                </p>

                <?php if ($flashMensaje): ?>
                    <div class="alert alert-success py-2 small rounded-3">
                        <i class="bi bi-check-circle me-1"></i> <?php echo e($flashMensaje); ?>
                    </div>
                <?php endif; ?>

                <?php if ($flashError): ?>
                    <div class="alert alert-warning py-2 small rounded-3">
                        <i class="bi bi-info-circle me-1"></i> <?php echo e($flashError); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger py-2 small rounded-3">
                        <i class="bi bi-exclamation-triangle me-1"></i> <?php echo e($error); ?>
                        <?php if ($rolEnlaceAlterno): ?>
                            <div class="mt-1">
                                <a class="fw-bold text-danger-emphasis"
                                   href="<?php echo BASE_URL; ?>/auth/login.php?rol=<?php echo e($rolEnlaceAlterno); ?>">
                                    Ir al acceso de <?php echo e($rolEnlaceAlterno); ?> →
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?php echo BASE_URL; ?>/auth/login.php?rol=<?php echo e($rolVista); ?>" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="rol_vista" value="<?php echo e($rolVista); ?>">

                    <div class="mb-3">
                        <label for="correo" class="form-label small fw-semibold">Correo electrónico</label>
                        <div class="auth-input-icono">
                            <i class="bi bi-envelope icono-izq"></i>
                            <input type="email" class="form-control" id="correo" name="correo"
                                   value="<?php echo e($correo); ?>" placeholder="tu@correo.com" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label small fw-semibold">Contraseña</label>
                        <div class="auth-input-icono">
                            <i class="bi bi-lock icono-izq"></i>
                            <input type="password" class="form-control con-ojo" id="password"
                                   name="password" placeholder="Ingresa tu contraseña" required>
                            <button type="button" class="btn-ojo-pass" data-toggle-pass="#password"
                                    aria-label="Mostrar u ocultar contraseña">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4 small">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="recordarme" name="recordarme"
                                   <?php echo $recordarme ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="recordarme">Recordarme</label>
                        </div>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none"
                                data-bs-toggle="modal" data-bs-target="#modalOlvidePass">
                            ¿Olvidaste tu contraseña?
                        </button>
                    </div>

                    <button type="submit" class="btn btn-auth-principal w-100">
                        <i class="bi bi-box-arrow-in-right me-1"></i>
                        <?php echo $rolVista === 'admin' ? 'Ingresar al panel' : 'Iniciar sesión'; ?>
                    </button>
                </form>

                <?php if ($tema['mostrar_google']): ?>
                    <div class="d-flex align-items-center my-3">
                        <hr class="flex-grow-1">
                        <span class="px-3 text-muted small">o</span>
                        <hr class="flex-grow-1">
                    </div>

                    <a href="<?php echo BASE_URL; ?>/auth/google_login.php"
                       class="btn btn-google-auth w-100 d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-google text-danger"></i>
                        <span>Iniciar con Google</span>
                    </a>
                <?php endif; ?>

                <?php if ($tema['registro_link'] !== ''): ?>
                    <p class="text-center small mt-4 mb-0 text-muted">
                        <?php echo e($tema['registro_texto']); ?>
                        <a href="<?php echo e($tema['registro_url']); ?>" class="fw-bold text-success text-decoration-none">
                            <?php echo e($tema['registro_link']); ?>
                        </a>
                    </p>
                <?php endif; ?>

                <div class="text-center mt-3 d-lg-none">
                    <a href="<?php echo BASE_URL; ?>/index.php" class="small text-decoration-none <?php echo $rolVista === 'admin' ? 'text-secondary' : 'text-muted'; ?>">
                        <i class="bi bi-arrow-left me-1"></i> Volver al portal
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal informativo de recuperación -->
<div class="modal fade" id="modalOlvidePass" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow text-dark">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Recuperar contraseña</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body small text-muted">
                En este prototipo académico, si olvidaste tu contraseña comunícate con el administrador
                de EmprendeLocal para restablecer tu acceso, o ingresa usando tu cuenta de Google si la vinculaste.
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-success btn-sm px-4" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>/assets/js/tema.js"></script>
<script>
document.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const input = document.querySelector(btn.getAttribute('data-toggle-pass'));
        if (!input) return;
        const icono = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            if (icono) icono.className = 'bi bi-eye-slash';
        } else {
            input.type = 'password';
            if (icono) icono.className = 'bi bi-eye';
        }
    });
});
</script>
</body>
</html>
