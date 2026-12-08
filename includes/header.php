<?php
/**
 * header.php
 * ------------------------------------------------------------------
 * Cabecera común de las páginas públicas de EmprendeLocal:
 * tipografía, favicon, barra de navegación sticky con buscador y
 * notificaciones tipo toast para mensajes flash.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/funciones.php';

iniciar_sesion_segura();

evitar_cache_navegador();

$titulo_pagina = $titulo_pagina ?? 'EmprendeLocal';
$usuarioSesion = $_SESSION['usuario'] ?? null;
$valorBusqueda = (isset($_GET['q']) && is_string($_GET['q'])) ? $_GET['q'] : '';

$cantidadCarrito = 0;
if (!empty($_SESSION['carrito']) && is_array($_SESSION['carrito'])) {
    $cantidadCarrito = (int) array_sum(array_map('intval', $_SESSION['carrito']));
}

$scriptActual = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($titulo_pagina); ?> | EmprendeLocal</title>

    <!-- Favicon oficial -->
    <link rel="icon" type="image/svg+xml" href="<?php echo BASE_URL; ?>/assets/img/brand/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo BASE_URL; ?>/assets/img/brand/favicon.png">

    <!-- Datos para JavaScript (URL base y token CSRF) -->
    <meta name="base-url" content="<?php echo BASE_URL; ?>">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

    <!-- Google Fonts: Plus Jakarta Sans e Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 y Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Inicialización temprana del tema para evitar destellos al cargar -->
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

    <!-- Sistema de diseño EmprendeLocal -->
    <link href="<?php echo BASE_URL; ?>/assets/css/estilos.css" rel="stylesheet">
</head>
<body>

<header class="sticky-top">
    <nav class="navbar navbar-expand-xxl navbar-dark barra-superior">
        <div class="container-fluid px-3 px-xxl-4">
            <a class="navbar-brand d-flex align-items-center" href="<?php echo BASE_URL; ?>/index.php"
               aria-label="Ir al inicio de EmprendeLocal">
                <img src="<?php echo BASE_URL; ?>/assets/img/brand/logo-blanco.svg"
                     alt="EmprendeLocal" class="brand-logo-nav">
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse"
                    data-bs-target="#menuPrincipal" aria-controls="menuPrincipal"
                    aria-expanded="false" aria-label="Abrir menú">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="menuPrincipal">
                <form class="d-flex align-items-center buscador-nav my-3 my-lg-0 mx-lg-3 flex-grow-1 flex-lg-grow-0"
                      role="search" action="<?php echo BASE_URL; ?>/catalogo.php" method="get">
                    <input class="form-control form-control-sm" type="search" name="q"
                           placeholder="Buscar productos o tiendas..."
                           value="<?php echo e($valorBusqueda); ?>"
                           aria-label="Buscar productos o tiendas">
                    <button class="btn btn-verde btn-sm btn-buscar-nav" type="submit" aria-label="Buscar">
                        <i class="bi bi-search"></i>
                    </button>
                </form>

                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1 flex-nowrap">
                    <li class="nav-item">
                        <a class="nav-link nav-link-animada <?php echo $scriptActual === 'index.php' ? 'active' : ''; ?>"
                           href="<?php echo BASE_URL; ?>/index.php">Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-animada <?php echo in_array($scriptActual, ['tiendas.php', 'tienda.php'], true) ? 'active' : ''; ?>"
                           href="<?php echo BASE_URL; ?>/tiendas.php">Tiendas</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-animada <?php echo $scriptActual === 'categorias.php' ? 'active' : ''; ?>"
                           href="<?php echo BASE_URL; ?>/categorias.php">Categorías</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-animada <?php echo $scriptActual === 'ofertas.php' ? 'active' : ''; ?>"
                           href="<?php echo BASE_URL; ?>/ofertas.php">Ofertas</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-animada text-nowrap <?php echo $scriptActual === 'sobre_nosotros.php' ? 'active' : ''; ?>"
                           href="<?php echo BASE_URL; ?>/sobre_nosotros.php">Sobre nosotros</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-animada text-nowrap <?php echo $scriptActual === 'vende.php' ? 'active' : ''; ?>"
                           href="<?php echo BASE_URL; ?>/vende.php">Registra tu tienda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-animada <?php echo $scriptActual === 'carrito.php' ? 'active' : ''; ?>"
                           href="<?php echo BASE_URL; ?>/carrito.php">
                            <i class="bi bi-cart3 me-1"></i>Carrito
                            <span id="carrito-contador"
                                  class="badge rounded-pill badge-carrito-nav ms-1"><?php echo $cantidadCarrito; ?></span>
                        </a>
                    </li>
                    <li class="nav-item ms-lg-1 my-2 my-lg-0">
                        <button type="button"
                                class="btn btn-tema-toggle"
                                id="btn-tema-toggle"
                                data-tema-toggle
                                aria-label="Cambiar a modo oscuro"
                                aria-pressed="false"
                                title="Cambiar entre modo claro y oscuro">
                            <i class="bi bi-moon-stars-fill" aria-hidden="true" data-tema-icono></i>
                            <span class="d-xxl-none ms-1 small fw-medium" data-tema-texto>Modo oscuro</span>
                        </button>
                    </li>

                    <?php if ($usuarioSesion): ?>
                        <li class="nav-item dropdown ms-lg-2">
                            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 py-1"
                               href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="avatar-iniciales">
                                    <?php echo e(iniciales_nombre($usuarioSesion['nombre'] ?? '')); ?>
                                </span>
                                <span class="d-lg-inline"><?php echo e($usuarioSesion['nombre']); ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-moderno mt-2">
                                <li class="px-3 py-2 border-bottom mb-1">
                                    <div class="small fw-semibold text-dark"><?php echo e($usuarioSesion['nombre']); ?></div>
                                    <div class="small text-muted text-capitalize"><?php echo e($usuarioSesion['rol']); ?></div>
                                </li>
                                <?php if ($usuarioSesion['rol'] === 'emprendedor'): ?>
                                    <li>
                                        <a class="dropdown-item" href="<?php echo BASE_URL; ?>/emprendedor/dashboard.php">
                                            <i class="bi bi-speedometer2 me-2 text-success"></i>Mi panel
                                        </a>
                                    </li>
                                <?php elseif ($usuarioSesion['rol'] === 'admin'): ?>
                                    <li>
                                        <a class="dropdown-item" href="<?php echo BASE_URL; ?>/admin/panel.php">
                                            <i class="bi bi-shield-check me-2 text-primary"></i>Panel admin
                                        </a>
                                    </li>
                                <?php else: ?>
                                    <li>
                                        <a class="dropdown-item" href="<?php echo BASE_URL; ?>/cliente/mis_pedidos.php">
                                            <i class="bi bi-bag-check me-2 text-success"></i>Mis pedidos
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <a class="dropdown-item text-danger" href="<?php echo BASE_URL; ?>/auth/logout.php">
                                        <i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                            <a class="btn btn-verde btn-sm px-3 py-2" href="<?php echo BASE_URL; ?>/auth/login.php">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Ingresar
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>

<?php
$flashMensaje = $_SESSION['mensaje'] ?? null;
$flashError   = $_SESSION['error'] ?? null;
unset($_SESSION['mensaje'], $_SESSION['error']);
?>
<div id="toast-contenedor" class="toast-contenedor" aria-live="polite" aria-atomic="true">
    <?php if ($flashMensaje): ?>
        <div class="toast-moderno" data-toast-auto>
            <i class="bi bi-check-circle-fill text-success toast-icono"></i>
            <div class="small fw-medium flex-grow-1"><?php echo e($flashMensaje); ?></div>
            <button type="button" class="btn-close btn-sm" aria-label="Cerrar" data-toast-cerrar></button>
        </div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="toast-moderno toast-moderno--error" data-toast-auto>
            <i class="bi bi-exclamation-triangle-fill text-danger toast-icono"></i>
            <div class="small fw-medium flex-grow-1"><?php echo e($flashError); ?></div>
            <button type="button" class="btn-close btn-sm" aria-label="Cerrar" data-toast-cerrar></button>
        </div>
    <?php endif; ?>
</div>

<main>
