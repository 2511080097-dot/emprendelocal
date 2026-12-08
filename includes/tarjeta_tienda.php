<?php
/**
 * includes/tarjeta_tienda.php
 * ------------------------------------------------------------------
 * Tarjeta reutilizable para mostrar una tienda con insignia de plan
 * (Premium / Destacado), calificación, distrito y productos.
 * ------------------------------------------------------------------
 */

$promedioTienda = isset($tienda['promedio']) && $tienda['promedio'] !== null
    ? (float) $tienda['promedio']
    : null;
$planCodigo = $tienda['plan_codigo'] ?? 'gratis';
$esPremium = ($planCodigo === 'premium');
$esImpulso = ($planCodigo === 'impulso');
$clasePlan = $esPremium ? 'tarjeta-tienda--premium' : ($esImpulso ? 'tarjeta-tienda--impulso' : 'tarjeta-tienda--gratis');
?>
<article class="card tarjeta-tienda h-100 reveal <?php echo $clasePlan; ?>">
    <div class="card-body d-flex flex-column p-4">
        <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
            <div class="d-flex align-items-center gap-3">
                <img src="<?php echo e(url_imagen($tienda['logo'] ?? null)); ?>"
                     class="tienda-logo-avatar"
                     alt="Logo de <?php echo e($tienda['nombre_comercial']); ?>"
                     loading="lazy">
                <div>
                    <h3 class="h6 fw-bold mb-0 text-dark"><?php echo e($tienda['nombre_comercial']); ?></h3>
                    <span class="small text-muted"><?php echo e($tienda['rubro'] ?? 'Emprendimiento'); ?></span>
                </div>
            </div>

            <?php if ($planCodigo === 'premium'): ?>
                <span class="badge-plan-premium flex-shrink-0">
                    <i class="bi bi-gem me-1"></i>Premium
                </span>
            <?php elseif ($planCodigo === 'impulso'): ?>
                <span class="badge-plan-impulso flex-shrink-0">
                    <i class="bi bi-stars me-1"></i>Destacado
                </span>
            <?php endif; ?>
        </div>

        <p class="small text-muted mb-3">
            <?php echo e(mb_strimwidth($tienda['descripcion'] ?? '', 0, 115, '...')); ?>
        </p>

        <div class="d-flex justify-content-between align-items-center small mb-2">
            <span class="text-muted">
                <i class="bi bi-geo-alt-fill text-success me-1"></i><?php echo e($tienda['distrito']); ?>
            </span>
            <span><?php echo estrellas($promedioTienda); ?></span>
        </div>

        <?php if (isset($tienda['num_productos'])): ?>
            <div class="small text-muted mb-3">
                <i class="bi bi-box-seam me-1"></i>
                <?php echo (int) $tienda['num_productos']; ?> productos activos
            </div>
        <?php endif; ?>

        <a href="<?php echo BASE_URL; ?>/tienda.php?id=<?php echo (int) $tienda['id']; ?>"
           class="btn btn-outline-marca btn-sm w-100 mt-auto py-2">
            Visitar tienda <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
</article>
