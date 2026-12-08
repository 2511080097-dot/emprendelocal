<?php
/**
 * ofertas.php - Promociones vigentes ordenadas por prioridad de plan y descuento
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/funciones.php';

$error = '';
$promociones = [];

try {
    $pdo = getConexion();
    verificar_vencimiento_planes($pdo);

    $exprPrioridad = sql_prioridad_plan('t', 'pl');
    $exprCodigo    = sql_codigo_plan('t', 'pl');

    $promociones = $pdo->query(
        "SELECT pr.id, pr.titulo, pr.descuento, pr.fecha_inicio, pr.fecha_fin,
                t.id AS tienda_id, t.nombre_comercial, t.logo, t.distrito,
                {$exprPrioridad} AS prioridad_plan,
                {$exprCodigo} AS plan_codigo
         FROM promociones pr
         JOIN tiendas t ON t.id = pr.tienda_id
         LEFT JOIN planes pl ON pl.id = t.plan_id
         WHERE pr.activo = 1
           AND t.estado = 'activa'
           AND CURRENT_DATE BETWEEN pr.fecha_inicio AND pr.fecha_fin
         ORDER BY prioridad_plan DESC, pr.descuento DESC, MD5(CONCAT(pr.id, CURRENT_DATE)) ASC"
    )->fetchAll();
} catch (PDOException $e) {
    $error = 'No se pudieron cargar las ofertas. Revisa la conexión a la base de datos.';
}

$titulo_pagina = 'Ofertas';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-principal hero-principal--compacto">
    <div class="container">
        <span class="hero-chip"><i class="bi bi-tags-fill"></i> Descuentos locales</span>
        <h1 class="h2 fw-bold mb-2">Ofertas vigentes</h1>
        <p class="hero-subtitulo mb-0">Promociones activas creadas por las tiendas de Cañete.</p>
    </div>
</section>

<div class="container my-5">
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger rounded-4 border-0 shadow-sm"><?php echo e($error); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <?php if (empty($promociones)): ?>
            <div class="col-12">
                <?php echo render_estado_vacio(
                    'No hay ofertas vigentes hoy',
                    'Por ahora las tiendas no tienen descuentos activos. Explora el catálogo completo.',
                    'Ver tiendas',
                    BASE_URL . '/tiendas.php'
                ); ?>
            </div>
        <?php else: ?>
            <?php foreach ($promociones as $promo): ?>
                <div class="col-md-6 col-lg-4 reveal">
                    <div class="card card-moderna card-moderna--hover h-100">
                        <div class="card-body d-flex flex-column p-4">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="d-flex flex-column gap-1 align-items-start">
                                    <span class="badge-oferta-pill fs-6 px-3 py-2">
                                        -<?php echo (int) round((float) $promo['descuento']); ?>%
                                    </span>
                                    <?php if (($promo['plan_codigo'] ?? 'gratis') === 'premium'): ?>
                                        <span class="badge-plan-premium"><i class="bi bi-gem me-1"></i>Premium</span>
                                    <?php elseif (($promo['plan_codigo'] ?? 'gratis') === 'impulso'): ?>
                                        <span class="badge-plan-impulso"><i class="bi bi-stars me-1"></i>Destacado</span>
                                    <?php endif; ?>
                                </div>
                                <img src="<?php echo e(url_imagen($promo['logo'])); ?>"
                                     class="tienda-logo-avatar" style="width: 52px; height: 52px;"
                                     alt="Logo de <?php echo e($promo['nombre_comercial']); ?>">
                            </div>

                            <h2 class="h5 fw-bold mb-2"><?php echo e($promo['titulo']); ?></h2>
                            <p class="small text-muted mb-2">
                                <i class="bi bi-shop text-success me-1"></i> <?php echo e($promo['nombre_comercial']); ?>
                                <span class="d-block mt-1">
                                    <i class="bi bi-geo-alt text-success me-1"></i> <?php echo e($promo['distrito']); ?>
                                </span>
                            </p>

                            <p class="small text-muted mb-3">
                                <i class="bi bi-calendar-event me-1"></i>
                                Válida del <?php echo date('d/m/Y', strtotime($promo['fecha_inicio'])); ?>
                                al <?php echo date('d/m/Y', strtotime($promo['fecha_fin'])); ?>
                            </p>

                            <a class="btn btn-outline-marca btn-sm mt-auto py-2"
                               href="<?php echo BASE_URL; ?>/tienda.php?id=<?php echo (int) $promo['tienda_id']; ?>">
                                Ver tienda <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
