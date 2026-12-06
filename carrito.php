<?php
/**
 * carrito.php - Carrito de compras
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/funciones.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';
$detalle = ['items' => [], 'total' => 0.0, 'cantidad' => 0];
$grupos = [];

try {
    $pdo = getConexion();
    $detalle = carrito_detallado($pdo);

    foreach ($detalle['items'] as $item) {
        $grupos[(int) $item['tienda_id']][] = $item;
    }
} catch (PDOException $e) {
    $error = 'No se pudo cargar el carrito. Revisa la conexión a la base de datos.';
}

$titulo_pagina = 'Carrito';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <h1 class="h3 seccion-titulo mb-4">Mi carrito</h1>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger rounded-4 border-0 shadow-sm"><?php echo e($error); ?></div>
    <?php endif; ?>

    <?php if (empty($detalle['items'])): ?>
        <?php echo render_estado_vacio(
            'Tu carrito está vacío',
            'Explora las tiendas de emprendedores de Cañete y agrega tus productos favoritos.',
            'Explorar tiendas',
            BASE_URL . '/tiendas.php'
        ); ?>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <?php foreach ($grupos as $tiendaId => $items): ?>
                    <?php
                    $subtotalTienda = 0;
                    foreach ($items as $it) {
                        $subtotalTienda += (float) $it['subtotal'];
                    }
                    ?>
                    <div class="card card-moderna mb-3 overflow-hidden">
                        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
                            <div>
                                <i class="bi bi-shop text-success me-1"></i>
                                <a class="fw-bold link-dark text-decoration-none"
                                   href="<?php echo BASE_URL; ?>/tienda.php?id=<?php echo (int) $tiendaId; ?>">
                                    <?php echo e($items[0]['tienda_nombre']); ?>
                                </a>
                            </div>
                            <span class="small text-muted">Se coordina directo con esta tienda</span>
                        </div>

                        <div class="card-body p-0">
                            <?php foreach ($items as $it): ?>
                                <div class="p-3 border-bottom">
                                    <div class="row g-3 align-items-center">
                                        <div class="col-3 col-md-2">
                                            <img src="<?php echo e(url_imagen($it['foto'])); ?>"
                                                 class="img-fluid rounded-3"
                                                 style="height: 68px; width: 100%; object-fit: cover;"
                                                 alt="<?php echo e($it['nombre']); ?>">
                                        </div>
                                        <div class="col-9 col-md-4">
                                            <div class="fw-bold text-dark"><?php echo e($it['nombre']); ?></div>
                                            <div class="small text-muted">
                                                <?php echo formatear_precio((float) $it['precio']); ?> c/u
                                                ·
                                                <?php if ((int) $it['stock'] <= 0): ?>
                                                    <span class="text-danger fw-semibold">Agotado</span>
                                                <?php else: ?>
                                                    <span class="<?php echo (int) $it['stock'] <= 5 ? 'text-warning-emphasis fw-semibold' : ''; ?>">
                                                        Quedan <?php echo (int) $it['stock']; ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!$it['disponible']): ?>
                                                <span class="badge text-bg-danger mt-1">
                                                    Stock insuficiente o producto no disponible
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="col-8 col-md-4">
                                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                                <form method="post"
                                                      action="<?php echo BASE_URL; ?>/carrito.php"
                                                      data-carrito-form class="d-flex gap-1">
                                                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                                    <input type="hidden" name="accion" value="actualizar">
                                                    <input type="hidden" name="producto_id" value="<?php echo (int) $it['id']; ?>">
                                                    <input type="number" name="cantidad" min="1"
                                                           max="<?php echo max(1, (int) $it['stock']); ?>"
                                                           value="<?php echo (int) $it['cantidad']; ?>"
                                                           class="form-control form-control-sm"
                                                           <?php echo (int) $it['stock'] <= 0 ? 'disabled' : ''; ?>
                                                           style="width: 78px;" aria-label="Cantidad">
                                                    <button class="btn btn-sm btn-outline-marca" type="submit"
                                                            <?php echo (int) $it['stock'] <= 0 ? 'disabled' : ''; ?>>
                                                        Actualizar
                                                    </button>
                                                </form>

                                                <form method="post"
                                                      action="<?php echo BASE_URL; ?>/carrito.php"
                                                      data-carrito-form>
                                                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                                    <input type="hidden" name="accion" value="eliminar">
                                                    <input type="hidden" name="producto_id" value="<?php echo (int) $it['id']; ?>">
                                                    <button class="btn btn-sm btn-outline-danger" type="submit"
                                                            title="Quitar del carrito">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>

                                        <div class="col-4 col-md-2 text-end">
                                            <span class="fw-bold text-dark">
                                                <?php echo formatear_precio((float) $it['subtotal']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="card-footer bg-light text-end small py-2 px-3">
                            Subtotal tienda:
                            <span class="fw-bold text-dark"><?php echo formatear_precio($subtotalTienda); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="col-lg-4">
                <div class="card card-moderna sticky-top" style="top: 90px;">
                    <div class="card-body p-4">
                        <h2 class="h5 seccion-titulo mb-3">Resumen de compra</h2>
                        <div class="d-flex justify-content-between small mb-2">
                            <span class="text-muted">Unidades</span>
                            <span class="fw-semibold"><?php echo (int) $detalle['cantidad']; ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-4 pt-2 border-top">
                            <span class="fw-bold">Total</span>
                            <span class="h4 fw-bold text-success mb-0"><?php echo formatear_precio((float) $detalle['total']); ?></span>
                        </div>

                        <a class="btn btn-verde w-100 py-2"
                           href="<?php echo BASE_URL; ?>/cliente/checkout.php">
                            <i class="bi bi-bag-check me-1"></i> Confirmar pedido
                        </a>
                        <a class="btn btn-outline-marca w-100 mt-2 py-2"
                           href="<?php echo BASE_URL; ?>/tiendas.php">Seguir comprando</a>

                        <p class="small text-muted mb-0 mt-3">
                            El pago es demostrativo: el pedido queda como
                            <strong>pendiente de coordinación</strong> con cada tienda.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
