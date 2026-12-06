<?php
/**
 * categorias.php - Todas las categorías del marketplace
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/funciones.php';

$error = '';
$categorias = [];

try {
    $pdo = getConexion();

    $categorias = $pdo->query(
        "SELECT c.id, c.nombre, c.icono,
                (SELECT COUNT(*)
                 FROM productos p
                 JOIN tiendas t ON t.id = p.tienda_id
                 WHERE p.categoria_id = c.id
                   AND p.activo = 1
                   AND t.estado = 'activa') AS num_productos
         FROM categorias c
         ORDER BY c.nombre ASC"
    )->fetchAll();
} catch (PDOException $e) {
    $error = 'No se pudieron cargar las categorías. Revisa la conexión a la base de datos.';
}

$titulo_pagina = 'Categorías';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-principal hero-principal--compacto">
    <div class="container">
        <span class="hero-chip"><i class="bi bi-grid"></i> Directorio</span>
        <h1 class="h2 fw-bold mb-2">Categorías</h1>
        <p class="hero-subtitulo mb-0">Explora las tiendas y productos de Cañete según lo que buscas.</p>
    </div>
</section>

<div class="container my-5">
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger rounded-4 border-0 shadow-sm"><?php echo e($error); ?></div>
    <?php endif; ?>

    <?php if (empty($categorias)): ?>
        <?php echo render_estado_vacio(
            'Sin categorías disponibles',
            'Aún no se han registrado categorías en el catálogo.',
            'Volver al inicio',
            BASE_URL . '/index.php'
        ); ?>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($categorias as $cat): ?>
                <div class="col-6 col-md-4 col-lg-3 reveal">
                    <a class="categoria-card h-100"
                       href="<?php echo BASE_URL; ?>/catalogo.php?categoria=<?php echo (int) $cat['id']; ?>">
                        <span class="categoria-icono">
                            <i class="bi <?php echo e($cat['icono']); ?>"></i>
                        </span>
                        <span class="d-block fw-bold mb-1"><?php echo e($cat['nombre']); ?></span>
                        <span class="badge rounded-pill bg-light text-secondary border">
                            <?php echo (int) $cat['num_productos']; ?> productos
                        </span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
