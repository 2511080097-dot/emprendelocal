<?php
/**
 * tienda.php - Página pública de una tienda
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/funciones.php';

$id = (int) ($_GET['id'] ?? 0);

$error = '';
$tienda = null;
$productos = [];
$promociones = [];
$calificaciones = [];

if ($id <= 0) {
    http_response_code(404);
    $error = 'La tienda solicitada no es válida.';
} else {
    try {
        $pdo = getConexion();
        verificar_vencimiento_planes($pdo);

        $exprCodigo = sql_codigo_plan('t', 'pl');

        $stmt = $pdo->prepare(
            "SELECT t.*,
                    {$exprCodigo} AS plan_codigo,
                    u.nombre AS emprendedor,
                    (SELECT AVG(c.puntuacion) FROM calificaciones c WHERE c.tienda_id = t.id) AS promedio,
                    (SELECT COUNT(*) FROM calificaciones c WHERE c.tienda_id = t.id) AS num_calificaciones,
                    (SELECT COUNT(*) FROM productos p WHERE p.tienda_id = t.id AND p.activo = 1) AS num_productos
             FROM tiendas t
             LEFT JOIN planes pl ON pl.id = t.plan_id
             JOIN usuarios u ON u.id = t.usuario_id
             WHERE t.id = ? AND t.estado = 'activa'
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $tienda = $stmt->fetch();

        if (!$tienda) {
            http_response_code(404);
            $error = 'La tienda no existe o no está activa.';
        } else {
            registrar_visita_tienda($pdo, $id);

            $stmt = $pdo->prepare(
                "SELECT p.id, p.tienda_id, p.nombre, p.precio, p.foto, p.stock,
                        t.nombre_comercial, c.nombre AS categoria,
                        ? AS plan_codigo
                 FROM productos p
                 JOIN tiendas t ON t.id = p.tienda_id
                 JOIN categorias c ON c.id = p.categoria_id
                 WHERE p.tienda_id = ? AND p.activo = 1
                 ORDER BY p.nombre ASC"
            );
            $stmt->execute([$tienda['plan_codigo'], $id]);
            $productos = $stmt->fetchAll();

            $stmt = $pdo->prepare(
                "SELECT titulo, descuento, fecha_inicio, fecha_fin
                 FROM promociones
                 WHERE tienda_id = ? AND activo = 1
                   AND CURRENT_DATE BETWEEN fecha_inicio AND fecha_fin
                 ORDER BY descuento DESC"
            );
            $stmt->execute([$id]);
            $promociones = $stmt->fetchAll();

            $stmt = $pdo->prepare(
                "SELECT c.puntuacion, c.comentario, c.fecha, u.nombre AS cliente
                 FROM calificaciones c
                 JOIN usuarios u ON u.id = c.cliente_id
                 WHERE c.tienda_id = ?
                 ORDER BY c.fecha DESC
                 LIMIT 5"
            );
            $stmt->execute([$id]);
            $calificaciones = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        $error = 'No se pudo cargar la tienda. Revisa la conexión a la base de datos.';
    }
}

$titulo_pagina = $tienda ? $tienda['nombre_comercial'] : 'Tienda';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <?php if ($error !== ''): ?>
        <?php echo render_estado_vacio(
            'Tienda no disponible',
            $error,
            'Volver a tiendas',
            BASE_URL . '/tiendas.php'
        ); ?>
    <?php else: ?>

        <!-- Cabecera de la tienda -->
        <div class="card card-moderna mb-4 overflow-hidden">
            <div class="p-4 p-md-5 text-white"
                 style="background: linear-gradient(120deg, var(--azul-marino) 0%, var(--azul-profundo) 65%, #14532D 100%);">
                <div class="row align-items-center g-4">
                    <div class="col-auto">
                        <img src="<?php echo e(url_imagen($tienda['logo'])); ?>"
                             class="rounded-circle border border-3 border-white shadow"
                             width="96" height="96"
                             style="object-fit: cover; background: #fff;"
                             alt="Logo de <?php echo e($tienda['nombre_comercial']); ?>">
                    </div>
                    <div class="col">
                        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                            <span class="badge rounded-pill bg-success bg-opacity-25 text-white border border-success border-opacity-50">
                                <i class="bi bi-tag me-1"></i><?php echo e($tienda['rubro']); ?>
                            </span>
                            <?php if (($tienda['plan_codigo'] ?? 'gratis') === 'premium'): ?>
                                <span class="badge-plan-premium">
                                    <i class="bi bi-gem me-1"></i>Tienda Premium
                                </span>
                            <?php elseif (($tienda['plan_codigo'] ?? 'gratis') === 'impulso'): ?>
                                <span class="badge-plan-impulso border border-light border-opacity-25">
                                    <i class="bi bi-stars me-1"></i>Destacado
                                </span>
                            <?php endif; ?>
                        </div>
                        <h1 class="h2 fw-bold mb-1"><?php echo e($tienda['nombre_comercial']); ?></h1>
                        <p class="mb-2 text-light opacity-75 small">
                            <i class="bi bi-geo-alt-fill text-success me-1"></i><?php echo e($tienda['distrito']); ?>
                            · <i class="bi bi-person me-1"></i>Por <?php echo e($tienda['emprendedor']); ?>
                        </p>
                        <div class="small">
                            <?php echo estrellas($tienda['promedio'] !== null ? (float) $tienda['promedio'] : null); ?>
                            <span class="text-light opacity-75 ms-1">
                                (<?php echo (int) $tienda['num_calificaciones']; ?> opiniones)
                            </span>
                        </div>
                    </div>
                    <div class="col-md-auto text-md-end">
                        <span class="badge rounded-pill bg-white text-dark px-3 py-2 fs-6">
                            <i class="bi bi-box-seam text-success me-1"></i>
                            <?php echo (int) $tienda['num_productos']; ?> productos
                        </span>
                    </div>
                </div>
            </div>

            <?php if (!empty($tienda['descripcion'])): ?>
                <div class="card-body px-4 py-3 bg-white">
                    <p class="mb-0 text-muted"><?php echo e($tienda['descripcion']); ?></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Promociones vigentes -->
        <?php if (!empty($promociones)): ?>
            <div class="row g-3 mb-4">
                <?php foreach ($promociones as $promo): ?>
                    <div class="col-md-6">
                        <div class="card card-moderna border-success border-opacity-25 bg-success-subtle">
                            <div class="card-body d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold text-success-emphasis">
                                        <i class="bi bi-megaphone me-1"></i><?php echo e($promo['titulo']); ?>
                                    </div>
                                    <div class="small text-muted">
                                        Válida del <?php echo date('d/m/Y', strtotime($promo['fecha_inicio'])); ?>
                                        al <?php echo date('d/m/Y', strtotime($promo['fecha_fin'])); ?>
                                    </div>
                                </div>
                                <span class="badge-oferta-pill fs-5 px-3 py-2">
                                    -<?php echo (int) round((float) $promo['descuento']); ?>%
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Productos -->
        <h2 class="h4 seccion-titulo mb-3">Catálogo de productos</h2>

        <div class="row g-4">
            <?php if (empty($productos)): ?>
                <div class="col-12">
                    <?php echo render_estado_vacio(
                        'Aún sin productos publicados',
                        'Esta tienda todavía no ha publicado productos en su catálogo.'
                    ); ?>
                </div>
            <?php else: ?>
                <?php foreach ($productos as $producto): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <?php require __DIR__ . '/includes/tarjeta_producto.php'; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Calificaciones -->
        <h2 class="h4 seccion-titulo mt-5 mb-3">Opiniones de clientes</h2>

        <?php if (empty($calificaciones)): ?>
            <?php echo render_estado_vacio(
                'Aún no hay calificaciones',
                'Sé el primero en realizar una compra en esta tienda y dejar tu opinión.'
            ); ?>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($calificaciones as $cal): ?>
                    <div class="col-md-6">
                        <div class="card card-moderna h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong><?php echo e($cal['cliente']); ?></strong>
                                    <span class="small text-muted">
                                        <?php echo date('d/m/Y', strtotime($cal['fecha'])); ?>
                                    </span>
                                </div>
                                <div class="small mb-2">
                                    <?php echo estrellas((float) $cal['puntuacion']); ?>
                                </div>
                                <?php if (!empty($cal['comentario'])): ?>
                                    <p class="mb-0 small text-muted"><?php echo e($cal['comentario']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
