<?php
/**
 * 404.php - Página de error 404 amigable
 * ------------------------------------------------------------------
 * Se muestra cuando el usuario accede a una ruta que no existe
 * (configurada en .htaccess mediante ErrorDocument 404).
 * No consulta la base de datos para funcionar siempre.
 * ------------------------------------------------------------------
 */

http_response_code(404);
$titulo_pagina = 'Página no encontrada';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow-sm text-center p-4 p-md-5">
                <div class="display-4 text-muted mb-2">
                    <i class="bi bi-compass"></i>
                </div>
                <h1 class="h3 seccion-titulo mb-2">404 · Página no encontrada</h1>
                <p class="text-muted mb-4">
                    Lo sentimos, la página que buscas no existe, fue movida o el enlace es incorrecto.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a class="btn btn-verde" href="<?php echo BASE_URL; ?>/index.php">
                        <i class="bi bi-house"></i> Ir al inicio
                    </a>
                    <a class="btn btn-outline-secondary" href="<?php echo BASE_URL; ?>/tiendas.php">
                        <i class="bi bi-shop"></i> Explorar tiendas
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
