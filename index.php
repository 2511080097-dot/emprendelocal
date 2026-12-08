<?php
/**
 * index.php - Página de inicio del portal público
 * ------------------------------------------------------------------
 * Muestra: hero con buscador y stats, banner Premium (si existe),
 * categorías, tiendas destacadas (Impulso/Premium), tiendas del portal
 * y productos recientes ordenados por prioridad de plan + rotación diaria.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/funciones.php';

$error = '';
$categorias = [];
$tiendasPremium = [];
$tiendasDestacadas = [];
$tiendas = [];
$productos = [];
$stats = [
    'tiendas' => 0,
    'productos' => 0,
    'emprendedores' => 0,
];

try {
    $pdo = getConexion();
    verificar_vencimiento_planes($pdo);

    $stats['tiendas'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM tiendas WHERE estado = 'activa'"
    )->fetchColumn();
    $stats['productos'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM productos p
         JOIN tiendas t ON t.id = p.tienda_id
         WHERE p.activo = 1 AND t.estado = 'activa'"
    )->fetchColumn();
    $stats['emprendedores'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM usuarios WHERE rol = 'emprendedor' AND estado = 'activo'"
    )->fetchColumn();

    $categorias = $pdo->query(
        'SELECT id, nombre, icono FROM categorias ORDER BY id'
    )->fetchAll();

    $exprPrioridad = sql_prioridad_plan('t', 'pl');
    $exprCodigo    = sql_codigo_plan('t', 'pl');

    // Tiendas activas ordenadas por prioridad de plan + rotación diaria justa.
    $todasTiendas = $pdo->query(
        "SELECT t.id, t.nombre_comercial, t.descripcion, t.logo, t.rubro, t.distrito,
                {$exprPrioridad} AS prioridad_plan,
                {$exprCodigo} AS plan_codigo,
                (SELECT AVG(c.puntuacion) FROM calificaciones c WHERE c.tienda_id = t.id) AS promedio,
                (SELECT COUNT(*) FROM productos p
                  WHERE p.tienda_id = t.id AND p.activo = 1) AS num_productos
         FROM tiendas t
         LEFT JOIN planes pl ON pl.id = t.plan_id
         WHERE t.estado = 'activa'
         ORDER BY prioridad_plan DESC, MD5(CONCAT(t.id, CURRENT_DATE)) ASC"
    )->fetchAll();

    foreach ($todasTiendas as $td) {
        if ($td['plan_codigo'] === 'premium') {
            $tiendasPremium[] = $td;
        }
        if (in_array($td['plan_codigo'], ['premium', 'impulso'], true)) {
            $tiendasDestacadas[] = $td;
        }
    }
    $tiendas = array_slice($todasTiendas, 0, 6);
    $tiendasDestacadas = array_slice($tiendasDestacadas, 0, 3);

    // Productos activos ordenados por prioridad de plan + rotación diaria.
    $productos = $pdo->query(
        "SELECT p.id, p.tienda_id, p.nombre, p.precio, p.foto, p.stock,
                t.nombre_comercial, c.nombre AS categoria,
                {$exprPrioridad} AS prioridad_plan,
                {$exprCodigo} AS plan_codigo,
                (SELECT MAX(pr.descuento) FROM promociones pr
                 WHERE pr.tienda_id = t.id AND pr.activo = 1
                   AND CURRENT_DATE BETWEEN pr.fecha_inicio AND pr.fecha_fin) AS descuento_promo
         FROM productos p
         JOIN tiendas t ON t.id = p.tienda_id
         LEFT JOIN planes pl ON pl.id = t.plan_id
         JOIN categorias c ON c.id = p.categoria_id
         WHERE p.activo = 1 AND t.estado = 'activa'
         ORDER BY prioridad_plan DESC, MD5(CONCAT(p.id, CURRENT_DATE)) ASC
         LIMIT 8"
    )->fetchAll();
} catch (PDOException $e) {
    $error = 'No se pudo cargar el contenido. Revisa la conexión a la base de datos.';
}

$heroTiendas = array_slice($tiendasDestacadas, 0, 2);
foreach ($heroTiendas as $indice => $heroTienda) {
    $imagenTienda = $heroTienda['logo'] ?? null;
    foreach ($productos as $producto) {
        if ((int) $producto['tienda_id'] === (int) $heroTienda['id'] && !empty($producto['foto'])) {
            $imagenTienda = $producto['foto'];
            break;
        }
    }
    $heroTiendas[$indice]['hero_imagen'] = $imagenTienda;
}

$heroOfertas = [];
foreach ($productos as $producto) {
    if ((float) ($producto['descuento_promo'] ?? 0) > 0) {
        $heroOfertas[] = $producto;
        if (count($heroOfertas) === 2) {
            break;
        }
    }
}
$heroSlideCount = 1 + count($heroTiendas) + count($heroOfertas);

$titulo_pagina = 'Inicio';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero principal -->
<section class="hero-principal hero-principal--carrusel">
    <svg class="hero-decoracion-svg" viewBox="0 0 1440 520" preserveAspectRatio="none" aria-hidden="true">
        <circle cx="1260" cy="95" r="210" fill="#22C55E" fill-opacity="0.35"/>
        <circle cx="140" cy="430" r="180" fill="#38BDF8" fill-opacity="0.2"/>
        <path d="M0 440 C 320 360, 620 510, 980 420 C 1200 365, 1340 430, 1440 400 L 1440 520 L 0 520 Z"
              fill="#FFFFFF" fill-opacity="0.16"/>
    </svg>

    <div id="inicioHeroCarrusel"
         class="carousel slide hero-carrusel"
         data-bs-ride="carousel"
         data-bs-interval="6500"
         data-bs-pause="hover"
         data-bs-touch="true">
        <?php if ($heroSlideCount > 1): ?>
            <div class="carousel-indicators">
                <?php for ($i = 0; $i < $heroSlideCount; $i++): ?>
                    <button type="button"
                            data-bs-target="#inicioHeroCarrusel"
                            data-bs-slide-to="<?php echo $i; ?>"
                            class="<?php echo $i === 0 ? 'active' : ''; ?>"
                            <?php echo $i === 0 ? 'aria-current="true"' : ''; ?>
                            aria-label="Panel <?php echo $i + 1; ?>"></button>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

        <div class="carousel-inner">
            <div class="carousel-item active">
                <div class="hero-slide-base">
                    <div class="container position-relative">
                        <div class="row align-items-center gy-4">
                            <div class="col-lg-7">
                                <span class="hero-chip">
                                    <i class="bi bi-geo-alt-fill"></i> Marketplace local de Cañete, Perú
                                </span>
                                <h1 class="mb-3">Compra local, apoya lo nuestro</h1>
                                <p class="hero-subtitulo mb-4">
                                    Descubre productos únicos y tiendas de emprendedores de tu distrito.
                                    Pide directo, rápido y fortalece la economía cañetana.
                                </p>

                                <form class="hero-buscador d-flex align-items-center mb-4"
                                      action="<?php echo BASE_URL; ?>/catalogo.php" method="get">
                                    <i class="bi bi-search text-muted ms-3"></i>
                                    <input type="search" class="form-control" name="q"
                                           placeholder="¿Qué producto o tienda buscas en Cañete?"
                                           aria-label="Buscar productos o tiendas">
                                    <button class="btn btn-verde flex-shrink-0" type="submit">
                                        Buscar
                                    </button>
                                </form>

                                <div class="hero-stats">
                                    <div class="hero-stat-item">
                                        <div class="hero-stat-valor"><?php echo $stats['tiendas']; ?>+</div>
                                        <div class="hero-stat-etiqueta">Tiendas activas</div>
                                    </div>
                                    <div class="hero-stat-item">
                                        <div class="hero-stat-valor"><?php echo $stats['productos']; ?>+</div>
                                        <div class="hero-stat-etiqueta">Productos locales</div>
                                    </div>
                                    <div class="hero-stat-item">
                                        <div class="hero-stat-valor"><?php echo $stats['emprendedores']; ?>+</div>
                                        <div class="hero-stat-etiqueta">Emprendedores</div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-5">
                                <div class="hero-tarjeta-visual">
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <img src="<?php echo BASE_URL; ?>/assets/img/brand/logo-icono.svg"
                                             alt="Símbolo EmprendeLocal" width="52" height="52">
                                        <div>
                                            <div class="fw-bold fs-5">Comercio con identidad</div>
                                            <div class="small text-light opacity-75">San Vicente · Imperial · Lunahuaná · Mala</div>
                                        </div>
                                    </div>
                                    <div class="d-grid gap-2 small">
                                        <div class="p-3 rounded-3 hero-visual-detalle">
                                            <i class="bi bi-bag-heart text-warning me-2"></i>
                                            Trato directo con cada tienda de tu comunidad
                                        </div>
                                        <div class="p-3 rounded-3 hero-visual-detalle">
                                            <i class="bi bi-truck text-info me-2"></i>
                                            Elige recojo en tienda o delivery en tu zona
                                        </div>
                                        <div class="p-3 rounded-3 hero-visual-detalle">
                                            <i class="bi bi-shield-check text-success me-2"></i>
                                            Emprendimientos verificados por la plataforma
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php foreach ($heroTiendas as $heroTienda): ?>
                <div class="carousel-item">
                    <article class="hero-slide-completo">
                        <img class="hero-slide-fondo"
                             src="<?php echo e(url_imagen($heroTienda['hero_imagen'] ?? null)); ?>"
                             alt=""
                             loading="lazy">
                        <div class="hero-slide-velo" aria-hidden="true"></div>
                        <div class="container position-relative">
                            <div class="hero-slide-contenido">
                                <span class="hero-carrusel-etiqueta">
                                    <i class="bi bi-stars me-1"></i>
                                    <?php echo ($heroTienda['plan_codigo'] ?? '') === 'premium' ? 'Tienda Premium' : 'Tienda destacada'; ?>
                                </span>
                                <h2><?php echo e($heroTienda['nombre_comercial']); ?></h2>
                                <p><?php echo e(mb_strimwidth($heroTienda['descripcion'] ?? '', 0, 150, '...')); ?></p>
                                <a class="btn btn-light"
                                   href="<?php echo BASE_URL; ?>/tienda.php?id=<?php echo (int) $heroTienda['id']; ?>">
                                    Conocer tienda <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>

            <?php foreach ($heroOfertas as $heroOferta): ?>
                <div class="carousel-item">
                    <article class="hero-slide-completo">
                        <img class="hero-slide-fondo"
                             src="<?php echo e(url_imagen($heroOferta['foto'] ?? null)); ?>"
                             alt=""
                             loading="lazy">
                        <div class="hero-slide-velo" aria-hidden="true"></div>
                        <div class="container position-relative">
                            <div class="hero-slide-contenido">
                                <span class="hero-carrusel-etiqueta">
                                    <i class="bi bi-tag-fill me-1"></i>
                                    Oferta activa · -<?php echo (int) round((float) $heroOferta['descuento_promo']); ?>%
                                </span>
                                <h2><?php echo e($heroOferta['nombre']); ?></h2>
                                <p>Disponible en <?php echo e($heroOferta['nombre_comercial']); ?></p>
                                <a class="btn btn-light" href="<?php echo BASE_URL; ?>/ofertas.php">
                                    Ver ofertas <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($heroSlideCount > 1): ?>
            <button class="carousel-control-prev" type="button"
                    data-bs-target="#inicioHeroCarrusel" data-bs-slide="prev"
                    aria-label="Panel anterior">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            </button>
            <button class="carousel-control-next" type="button"
                    data-bs-target="#inicioHeroCarrusel" data-bs-slide="next"
                    aria-label="Panel siguiente">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
            </button>
        <?php endif; ?>
    </div>
</section>

<?php if ($error !== ''): ?>
    <div class="container mt-4">
        <div class="alert alert-danger rounded-4 border-0 shadow-sm"><?php echo e($error); ?></div>
    </div>
<?php endif; ?>

<!-- Banner de portada para tiendas Premium -->
<?php if (!empty($tiendasPremium)): ?>
    <?php $premHero = $tiendasPremium[0]; ?>
    <section class="container mt-5 reveal">
        <div class="banner-premium-destacado p-4 p-md-4">
            <div class="row align-items-center g-3">
                <div class="col-auto">
                    <img src="<?php echo e(url_imagen($premHero['logo'])); ?>"
                         class="tienda-logo-avatar border-warning" style="width: 72px; height: 72px;"
                         alt="<?php echo e($premHero['nombre_comercial']); ?>">
                </div>
                <div class="col">
                    <span class="badge-plan-premium mb-1 d-inline-block">
                        <i class="bi bi-gem me-1"></i>Tienda Premium Recomendada
                    </span>
                    <h2 class="h4 fw-bold mb-1 text-dark"><?php echo e($premHero['nombre_comercial']); ?></h2>
                    <p class="small text-muted mb-0">
                        <?php echo e(mb_strimwidth($premHero['descripcion'] ?? '', 0, 140, '...')); ?>
                        · <i class="bi bi-geo-alt-fill text-success"></i> <?php echo e($premHero['distrito']); ?>
                    </p>
                </div>
                <div class="col-md-auto">
                    <a href="<?php echo BASE_URL; ?>/tienda.php?id=<?php echo (int) $premHero['id']; ?>"
                       class="btn btn-azul px-4">
                        Explorar tienda <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Categorías -->
<section class="container my-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h2 class="h4 seccion-titulo mb-1">Explora por categoría</h2>
            <p class="seccion-subtitulo mb-0">Encuentra rápidamente lo que necesitas cerca de ti.</p>
        </div>
        <a class="btn btn-outline-marca btn-sm" href="<?php echo BASE_URL; ?>/categorias.php">
            Ver todas <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>

    <div class="row g-3">
        <?php foreach ($categorias as $cat): ?>
            <div class="col-6 col-md-4 col-lg-2 reveal">
                <a class="categoria-card"
                   href="<?php echo BASE_URL; ?>/catalogo.php?categoria=<?php echo (int) $cat['id']; ?>">
                    <span class="categoria-icono"><i class="bi <?php echo e($cat['icono']); ?>"></i></span>
                    <span class="d-block small fw-bold"><?php echo e($cat['nombre']); ?></span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Sección Destacados (Planes Impulso y Premium) -->
<?php if (!empty($tiendasDestacadas)): ?>
    <section class="container my-5">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis mb-1">
                    <i class="bi bi-stars me-1"></i>Promoción destacada
                </span>
                <h2 class="h4 seccion-titulo mb-1">Emprendimientos destacados</h2>
                <p class="seccion-subtitulo mb-0">Tiendas con planes Impulso y Premium vigentes en Cañete.</p>
            </div>
            <a class="btn btn-outline-marca btn-sm" href="<?php echo BASE_URL; ?>/tiendas.php">
                Ver todos <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($tiendasDestacadas as $tienda): ?>
                <div class="col-md-4">
                    <?php require __DIR__ . '/includes/tarjeta_tienda.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- Tiendas del portal -->
<section class="container my-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h2 class="h4 seccion-titulo mb-1">Tiendas de nuestra comunidad</h2>
            <p class="seccion-subtitulo mb-0">Ordenadas por relevancia y rotación diaria justa.</p>
        </div>
        <a class="btn btn-outline-marca btn-sm" href="<?php echo BASE_URL; ?>/tiendas.php">
            Ver todas <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>

    <div class="row g-4">
        <?php if (empty($tiendas)): ?>
            <div class="col-12">
                <?php echo render_estado_vacio(
                    'Aún no hay tiendas activas',
                    'Muy pronto verás aquí a los emprendedores verificados de Cañete.',
                    'Registra tu tienda',
                    BASE_URL . '/vende.php'
                ); ?>
            </div>
        <?php else: ?>
            <?php foreach ($tiendas as $tienda): ?>
                <div class="col-md-4">
                    <?php require __DIR__ . '/includes/tarjeta_tienda.php'; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- Productos -->
<section class="container my-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h2 class="h4 seccion-titulo mb-1">Productos recomendados</h2>
            <p class="seccion-subtitulo mb-0">Catálogo local actualizado en tiempo real.</p>
        </div>
        <a class="btn btn-outline-marca btn-sm" href="<?php echo BASE_URL; ?>/catalogo.php">
            Explorar catálogo <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>

    <div class="row g-4">
        <?php if (empty($productos)): ?>
            <div class="col-12">
                <?php echo render_estado_vacio(
                    'Aún no hay productos publicados',
                    'Cuando las tiendas publiquen su catálogo podrás agregarlos a tu carrito.',
                    'Explorar tiendas',
                    BASE_URL . '/catalogo.php'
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
</section>

<!-- Llamado a emprendedores -->
<section class="container my-5 reveal">
    <div class="cta-canete p-4 p-md-5">
        <div class="row align-items-center gy-3">
            <div class="col-lg-8">
                <span class="badge rounded-pill bg-success bg-opacity-25 text-white border border-success border-opacity-50 mb-2">
                    Comunidad EmprendeLocal
                </span>
                <h2 class="h3 fw-bold mb-2">¿Tienes un negocio o emprendimiento en Cañete?</h2>
                <p class="mb-0 text-light opacity-75">
                    Abre tu tienda digital en minutos, gestiona tu stock y llega a más clientes de tu provincia.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a class="btn btn-verde btn-lg px-4" href="<?php echo BASE_URL; ?>/vende.php">
                    <i class="bi bi-shop me-1"></i> Registra tu tienda
                </a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
