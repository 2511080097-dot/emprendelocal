<?php
/**
 * includes/tarjeta_producto.php
 * ------------------------------------------------------------------
 * Tarjeta reutilizable para mostrar un producto con zoom suave al hover,
 * insignias de plan/oferta/stock y botón con control de agotado.
 * ------------------------------------------------------------------
 */

$nombreCategoria = $producto['categoria'] ?? 'Producto';
$stockActual = (int) ($producto['stock'] ?? 0);
$planCodigo = $producto['plan_codigo'] ?? 'gratis';
$descuentoProducto = (float) ($producto['descuento'] ?? 0);
$precioOriginal = (float) ($producto['precio'] ?? 0);
$precioConDescuento = $descuentoProducto > 0
    ? $precioOriginal * (1 - $descuentoProducto / 100)
    : $precioOriginal;

if ($stockActual <= 0) {
    $claseStock = 'text-bg-danger';
    $textoStock = 'Agotado';
} else {
    $claseStock = $stockActual <= 5
        ? 'text-bg-warning text-dark'
        : 'bg-success-subtle text-success-emphasis border border-success-subtle';
    $textoStock = 'Quedan ' . $stockActual;
}
?>
<article class="card tarjeta-producto h-100 reveal">
    <div class="tarjeta-producto-media">
        <a class="tarjeta-producto-imagen"
           href="<?php echo BASE_URL; ?>/producto.php?id=<?php echo (int) $producto['id']; ?>"
           aria-label="Ver detalles y reseñas de <?php echo e($producto['nombre']); ?>">
            <img src="<?php echo e(url_imagen($producto['foto'] ?? null)); ?>"
                 class="card-img-top foto"
                 alt="<?php echo e($producto['nombre']); ?>"
                 loading="lazy">
        </a>

        <div class="tarjeta-badges-flotantes">
            <div>
                <?php if ($planCodigo === 'premium'): ?>
                    <span class="badge-plan-premium">
                        <i class="bi bi-gem me-1"></i>Premium
                    </span>
                <?php elseif ($planCodigo === 'impulso'): ?>
                    <span class="badge-plan-impulso">
                        <i class="bi bi-stars me-1"></i>Destacado
                    </span>
                <?php endif; ?>
            </div>
            <div>
                <?php if ($descuentoProducto > 0): ?>
                    <span class="badge-oferta-pill">-<?php echo (int) round($descuentoProducto); ?>%</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card-body d-flex flex-column p-3">
        <span class="badge-categoria-pill align-self-start mb-2">
            <?php echo e($nombreCategoria); ?>
        </span>

        <h3 class="h6 fw-bold mb-1">
            <a class="link-dark text-decoration-none"
               href="<?php echo BASE_URL; ?>/producto.php?id=<?php echo (int) $producto['id']; ?>">
                <?php echo e($producto['nombre']); ?>
            </a>
        </h3>
        <a class="small link-secondary text-decoration-none mb-2"
           href="<?php echo BASE_URL; ?>/producto.php?id=<?php echo (int) $producto['id']; ?>">
            Ver detalles y reseñas <i class="bi bi-arrow-up-right"></i>
        </a>

        <?php if (!empty($producto['nombre_comercial'])): ?>
            <p class="small text-muted mb-3">
                <i class="bi bi-shop me-1 text-success"></i>
                <a class="link-secondary text-decoration-none fw-medium"
                   href="<?php echo BASE_URL; ?>/tienda.php?id=<?php echo (int) ($producto['tienda_id'] ?? 0); ?>">
                    <?php echo e($producto['nombre_comercial']); ?>
                </a>
            </p>
        <?php endif; ?>

        <div class="mt-auto d-flex justify-content-between align-items-center gap-2 pt-2 border-top">
            <?php if ($descuentoProducto > 0): ?>
                <span>
                    <span class="precio"><?php echo formatear_precio($precioConDescuento); ?></span>
                    <span class="small text-muted text-decoration-line-through ms-1">
                        <?php echo formatear_precio($precioOriginal); ?>
                    </span>
                </span>
            <?php else: ?>
                <span class="precio"><?php echo formatear_precio($precioOriginal); ?></span>
            <?php endif; ?>
            <span class="badge rounded-pill <?php echo $claseStock; ?>"
                  data-stock-badge="<?php echo (int) $producto['id']; ?>">
                <?php echo e($textoStock); ?>
            </span>
        </div>

        <button type="button"
                class="btn btn-verde btn-sm w-100 mt-3 py-2"
                data-agregar-producto="<?php echo (int) $producto['id']; ?>"
                <?php echo $stockActual <= 0 ? 'disabled aria-disabled="true"' : ''; ?>>
            <i class="bi <?php echo $stockActual <= 0 ? 'bi-x-circle' : 'bi-cart-plus'; ?> me-1"></i>
            <?php echo $stockActual <= 0 ? 'Agotado' : 'Agregar al carrito'; ?>
        </button>
    </div>
</article>
