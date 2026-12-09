<?php
/**
 * Estructura común de AdminLTE 3.2 para los paneles privados.
 * Personalizada con la identidad de EmprendeLocal (assets/css/panel.css).
 */

function panel_adminlte_estado_badge(string $estado): string
{
    $clases = [
        'pendiente'      => 'badge-warning',
        'enviada'        => 'badge-warning',
        'en_revision'    => 'badge-info',
        'confirmado'     => 'badge-info',
        'en_preparacion' => 'badge-primary',
        'enviado'        => 'badge-primary',
        'entregado'      => 'badge-success',
        'aprobada'       => 'badge-success',
        'activa'         => 'badge-success',
        'activo'         => 'badge-success',
        'cancelado'      => 'badge-danger',
        'rechazada'      => 'badge-danger',
        'inactiva'       => 'badge-secondary',
        'inactivo'       => 'badge-secondary',
        'vencida'        => 'badge-secondary',
    ];

    return $clases[$estado] ?? 'badge-light';
}

function panel_adminlte_header(string $titulo, string $seccionActual, array $extraHead = []): void
{
    evitar_cache_navegador();
    $usuario = usuario_actual();
    $rol = $usuario['rol'] ?? '';

    if ($rol === 'admin') {
        $rolTexto = 'Administrador';
        $grupoMenu = 'PLATAFORMA';
        $menu = [
            ['panel', 'Resumen', '/admin/panel.php', 'fa-tachometer-alt'],
            ['solicitudes', 'Solicitudes', '/admin/solicitudes.php', 'fa-clipboard-check'],
            ['tiendas', 'Tiendas', '/admin/tiendas.php', 'fa-store'],
            ['usuarios', 'Usuarios', '/admin/usuarios.php', 'fa-users'],
            ['calificaciones', 'Opiniones', '/admin/calificaciones.php', 'fa-star'],
        ];
    } elseif ($rol === 'emprendedor') {
        $rolTexto = 'Emprendedor';
        $grupoMenu = 'MI NEGOCIO';
        $tiendaActiva = true;
        try {
            $tiendaMenu = tienda_de_usuario(getConexion(), (int) ($usuario['id'] ?? 0));
            if ($tiendaMenu && ($tiendaMenu['estado'] ?? '') !== 'activa') {
                $tiendaActiva = false;
            }
        } catch (Throwable $e) {
            $tiendaActiva = true;
        }

        if ($tiendaActiva) {
            $menu = [
                ['dashboard', 'Resumen', '/emprendedor/dashboard.php', 'fa-tachometer-alt'],
                ['productos', 'Productos', '/emprendedor/productos.php', 'fa-box-open'],
                ['pedidos', 'Pedidos', '/emprendedor/pedidos.php', 'fa-receipt'],
                ['opiniones', 'Opiniones', '/emprendedor/opiniones.php', 'fa-star'],
                ['tienda', 'Mi tienda', '/emprendedor/tienda.php', 'fa-store'],
                ['plan', 'Mi plan', '/emprendedor/plan.php', 'fa-crown'],
                ['solicitud', 'Mi solicitud', '/emprendedor/solicitud.php', 'fa-clipboard-list'],
            ];
        } else {
            $menu = [
                ['solicitud', 'Mi solicitud', '/emprendedor/solicitud.php', 'fa-clipboard-list'],
                ['plan', 'Mi plan', '/emprendedor/plan.php', 'fa-crown'],
            ];
        }
    } else {
        throw new RuntimeException('Este diseño solo está disponible para paneles privados.');
    }

    $rutaInicio = $rol === 'admin'
        ? '/admin/panel.php'
        : (($rol === 'emprendedor' && isset($tiendaActiva) && !$tiendaActiva)
            ? '/emprendedor/solicitud.php'
            : '/emprendedor/dashboard.php');
    $flashMensaje = $_SESSION['mensaje'] ?? null;
    $flashError = $_SESSION['error'] ?? null;
    unset($_SESSION['mensaje'], $_SESSION['error']);
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?php echo e($titulo); ?> | EmprendeLocal</title>

        <!-- Favicon -->
        <link rel="icon" type="image/svg+xml" href="<?php echo BASE_URL; ?>/assets/img/brand/favicon.svg">
        <link rel="icon" type="image/png" sizes="32x32" href="<?php echo BASE_URL; ?>/assets/img/brand/favicon.png">

        <!-- Google Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">

        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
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
        <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/panel.css">
        <?php foreach ($extraHead as $etiquetaHead): ?>
            <?php echo $etiquetaHead . "\n"; ?>
        <?php endforeach; ?>
    </head>
    <body class="hold-transition sidebar-mini layout-fixed">
    <div class="wrapper">
        <nav class="main-header navbar navbar-expand navbar-white navbar-light">
            <ul class="navbar-nav align-items-center">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#" role="button"
                       aria-label="Mostrar u ocultar menú">
                        <i class="fas fa-bars"></i>
                    </a>
                </li>
                <li class="nav-item d-none d-sm-inline-block">
                    <span class="nav-link font-weight-bold text-dark"><?php echo e($titulo); ?></span>
                </li>
            </ul>

            <ul class="navbar-nav ml-auto align-items-center">
                <li class="nav-item mr-2">
                    <button type="button"
                            class="btn btn-sm btn-panel-tema"
                            data-tema-toggle
                            aria-label="Cambiar a modo oscuro"
                            aria-pressed="false"
                            title="Cambiar entre modo claro y oscuro">
                        <i class="fas fa-moon" aria-hidden="true" data-tema-icono="fa"></i>
                    </button>
                </li>
                <li class="nav-item d-none d-md-inline-block mr-3">
                    <span class="panel-saludo-chip">
                        <i class="fas fa-hand-sparkles"></i>
                        Hola, <?php echo e($usuario['nombre']); ?>
                    </span>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-danger font-weight-bold" href="<?php echo BASE_URL; ?>/auth/logout.php">
                        <i class="fas fa-sign-out-alt mr-1"></i> Salir
                    </a>
                </li>
            </ul>
        </nav>

        <aside class="main-sidebar sidebar-dark-primary elevation-4">
            <a href="<?php echo BASE_URL . $rutaInicio; ?>" class="brand-link">
                <img src="<?php echo BASE_URL; ?>/assets/img/brand/logo-blanco.svg"
                     alt="EmprendeLocal" class="brand-logo-panel">
            </a>

            <div class="sidebar">
                <div class="user-panel mt-3 pb-3 mb-3 d-flex align-items-center">
                    <div class="image">
                        <span class="avatar-panel-iniciales">
                            <?php echo e(iniciales_nombre($usuario['nombre'] ?? '')); ?>
                        </span>
                    </div>
                    <div class="info">
                        <span class="d-block text-white font-weight-bold"><?php echo e($usuario['nombre']); ?></span>
                        <small class="text-light" style="opacity: .72;"><?php echo e($rolTexto); ?></small>
                    </div>
                </div>

                <nav class="mt-2">
                    <ul class="nav nav-pills nav-sidebar flex-column" role="menu">
                        <li class="nav-header"><?php echo e($grupoMenu); ?></li>
                        <?php foreach ($menu as $enlace): ?>
                            <li class="nav-item">
                                <a href="<?php echo BASE_URL . $enlace[2]; ?>"
                                   class="nav-link <?php echo $seccionActual === $enlace[0] ? 'active' : ''; ?>">
                                    <i class="nav-icon fas <?php echo e($enlace[3]); ?>"></i>
                                    <p><?php echo e($enlace[1]); ?></p>
                                </a>
                            </li>
                        <?php endforeach; ?>
                        <li class="nav-header">PORTAL</li>
                        <li class="nav-item">
                            <a href="<?php echo BASE_URL; ?>/index.php" class="nav-link">
                                <i class="nav-icon fas fa-external-link-alt"></i>
                                <p>Ver sitio público</p>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </aside>

        <div class="content-wrapper">
            <section class="content-header">
                <div class="container-fluid">
                    <div class="row mb-2 align-items-center">
                        <div class="col-sm-6">
                            <h1 class="h3 font-weight-bold mb-0"><?php echo e($titulo); ?></h1>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-right mb-0">
                                <li class="breadcrumb-item">
                                    <a href="<?php echo BASE_URL; ?>/index.php">Inicio</a>
                                </li>
                                <li class="breadcrumb-item active"><?php echo e($titulo); ?></li>
                            </ol>
                        </div>
                    </div>
                </div>
            </section>

            <section class="content">
                <div class="container-fluid">
                    <?php if ($flashMensaje): ?>
                        <div class="alert alert-success alert-dismissible fade show shadow-sm">
                            <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">
                                <span aria-hidden="true">&times;</span>
                            </button>
                            <i class="fas fa-check-circle mr-1"></i> <?php echo e($flashMensaje); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($flashError): ?>
                        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
                            <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">
                                <span aria-hidden="true">&times;</span>
                            </button>
                            <i class="fas fa-exclamation-circle mr-1"></i> <?php echo e($flashError); ?>
                        </div>
                    <?php endif; ?>
    <?php
}

function panel_adminlte_footer(string $extraScripts = ''): void
{
    ?>
                </div>
            </section>
        </div>

        <footer class="main-footer text-sm">
            <strong>EmprendeLocal</strong> · Panel privado
            <div class="float-right d-none d-sm-inline-block">Hecho en Cañete · UNDC</div>
        </footer>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
    <script src="<?php echo BASE_URL; ?>/assets/js/tema.js"></script>
    <?php echo $extraScripts; ?>
    </body>
    </html>
    <?php
}
