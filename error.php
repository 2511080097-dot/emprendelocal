<?php
/**
 * error.php - Página de error general amigable
 * ------------------------------------------------------------------
 * Muestra un mensaje claro cuando ocurre un error inesperado del
 * servidor (500), sin exponer detalles técnicos ni contraseñas.
 * No consulta la base de datos para poder mostrarse aunque MySQL falle.
 * ------------------------------------------------------------------
 */

if (http_response_code() < 400) {
    http_response_code(500);
}

$titulo_pagina = 'Ocurrió un problema';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow-sm text-center p-4 p-md-5">
                <div class="display-4 text-danger mb-2">
                    <i class="bi bi-exclamation-octagon"></i>
                </div>
                <h1 class="h3 seccion-titulo mb-2">Ocurrió un problema inesperado</h1>
                <p class="text-muted mb-4">
                    No pudimos completar tu solicitud en este momento. Intenta recargar la página
                    o vuelve al inicio.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a class="btn btn-verde" href="<?php echo BASE_URL; ?>/index.php">
                        <i class="bi bi-house"></i> Volver al inicio
                    </a>
                    <a class="btn btn-outline-secondary" href="<?php echo BASE_URL; ?>/tiendas.php">
                        <i class="bi bi-shop"></i> Ver tiendas
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
