<?php
/**
 * tiendas.php - Listado y búsqueda de tiendas y productos
 * Ordenado por prioridad del plan vigente + rotación diaria.
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/funciones.php';

$error = '';
$q = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';
$categoriaId = (int) ($_GET['categoria'] ?? 0);
$zona = (isset($_GET['zona']) && is_string($_GET['zona'])) ? trim($_GET['zona']) : '';
$hayFiltros = ($q !== '' || $categoriaId > 0 || $zona !== '');

$categorias = [];
$zonas = [];
$tiendas = [];
$productos = [];

try {
    $pdo = getConexion();
    verificar_vencimiento_planes($pdo);

    $categorias = $pdo->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();
    $zonas = $pdo->query(
        "SELECT DISTINCT distrito FROM tiendas WHERE estado = 'activa' ORDER BY distrito"
    )->fetchAll(PDO::FETCH_COLUMN);

    $exprPrioridad = sql_prioridad_plan('t', 'pl');
    $exprCodigo    = sql_codigo_plan('t', 'pl');

    $sql = "SELECT t.id, t.nombre_comercial, t.descripcion, t.logo, t.rubro, t.distrito,
                   {$exprPrioridad} AS prioridad_plan,
                   {$exprCodigo} AS plan_codigo,
                   (SELECT AVG(c.puntuacion) FROM calificaciones c WHERE c.tienda_id = t.id) AS promedio,
                   (SELECT COUNT(*) FROM productos p
                     WHERE p.tienda_id = t.id AND p.activo = 1) AS num_productos
            FROM tiendas t
            LEFT JOIN planes pl ON pl.id = t.plan_id
            WHERE t.estado = 'activa'";
    $params = [];

    if ($q !== '') {
        $sql .= " AND (t.nombre_comercial ILIKE ? OR t.descripcion ILIKE ? OR t.rubro ILIKE ?
                       OR EXISTS (SELECT 1 FROM productos p2
                                  WHERE p2.tienda_id = t.id AND p2.activo = 1
                                    AND p2.nombre ILIKE ?))";
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like);
    }
    if ($categoriaId > 0) {
        $sql .= " AND EXISTS (SELECT 1 FROM productos p3
                              WHERE p3.tienda_id = t.id AND p3.activo = 1
                                AND p3.categoria_id = ?)";
        $params[] = $categoriaId;
    }
    if ($zona !== '') {
        $sql .= ' AND t.distrito = ?';
        $params[] = $zona;
    }
    $sql .= ' ORDER BY prioridad_plan DESC, MD5(CONCAT(t.id, CURRENT_DATE)) ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tiendas = $stmt->fetchAll();

    if ($hayFiltros) {
        $sqlP = "SELECT p.id, p.tienda_id, p.nombre, p.precio, p.foto, p.stock,
                        t.nombre_comercial, t.distrito, c.nombre AS categoria,
                        {$exprPrioridad} AS prioridad_plan,
                        {$exprCodigo} AS plan_codigo,
                        (SELECT MAX(pr.descuento) FROM promociones pr
                         WHERE pr.tienda_id = t.id AND pr.activo = 1
                           AND CURRENT_DATE BETWEEN pr.fecha_inicio AND pr.fecha_fin) AS descuento_promo
                 FROM productos p
                 JOIN tiendas t ON t.id = p.tienda_id
                 LEFT JOIN planes pl ON pl.id = t.plan_id
                 JOIN categorias c ON c.id = p.categoria_id
                 WHERE p.activo = 1 AND t.estado = 'activa'";
        $paramsP = [];

        if ($q !== '') {
            $sqlP .= ' AND p.nombre ILIKE ?';
            $paramsP[] = '%' . $q . '%';
        }
        if ($categoriaId > 0) {
            $sqlP .= ' AND p.categoria_id = ?';
            $paramsP[] = $categoriaId;
        }
        if ($zona !== '') {
            $sqlP .= ' AND t.distrito = ?';
            $paramsP[] = $zona;
        }
        $sqlP .= ' ORDER BY prioridad_plan DESC, MD5(CONCAT(p.id, CURRENT_DATE)) ASC LIMIT 24';

        $stmt = $pdo->prepare($sqlP);
        $stmt->execute($paramsP);
        $productos = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $error = 'No se pudieron cargar las tiendas. Revisa la conexión a la base de datos.';
}

$titulo_pagina = 'Tiendas';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-principal hero-principal--compacto">
    <div class="container">
        <span class="hero-chip"><i class="bi bi-shop"></i> Comercio local</span>
        <h1 class="h2 fw-bold mb-2">Tiendas de Cañete</h1>
        <p class="hero-subtitulo mb-0">Filtra por producto, categoría o distrito para encontrar tu tienda ideal.</p>
    </div>
</section>

<div class="container my-4">
    <form class="card card-moderna mb-4" method="get" action="<?php echo BASE_URL; ?>/tiendas.php">
        <div class="card-body p-3 p-md-4">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1" for="q">Buscar</label>
                    <input type="search" class="form-control" id="q" name="q"
                           value="<?php echo e($q); ?>" placeholder="Producto, tienda o rubro">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1" for="categoria">Categoría</label>
                    <select class="form-select" id="categoria" name="categoria">
                        <option value="0">Todas</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo (int) $cat['id']; ?>"
                                <?php echo $categoriaId === (int) $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo e($cat['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1" for="zona">Distrito</label>
                    <select class="form-select" id="zona" name="zona">
                        <option value="">Todos</option>
                        <?php foreach ($zonas as $z): ?>
                            <option value="<?php echo e($z); ?>"
                                <?php echo $zona === $z ? 'selected' : ''; ?>>
                                <?php echo e($z); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button class="btn btn-azul py-2" type="submit">
                        <i class="bi bi-funnel me-1"></i> Filtrar
                    </button>
                </div>
            </div>
            <?php if ($hayFiltros): ?>
                <div class="mt-3">
                    <a class="small fw-semibold text-decoration-none" href="<?php echo BASE_URL; ?>/tiendas.php">
                        <i class="bi bi-x-circle me-1"></i>Limpiar filtros
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger rounded-4 border-0 shadow-sm"><?php echo e($error); ?></div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 seccion-titulo mb-0">
            Tiendas encontradas
            <span class="badge rounded-pill bg-light text-dark border ms-1"><?php echo count($tiendas); ?></span>
        </h2>
    </div>

    <div class="row g-4">
        <?php if (empty($tiendas)): ?>
            <div class="col-12">
                <?php echo render_estado_vacio(
                    'No encontramos tiendas con esos filtros',
                    'Prueba quitando algunos filtros o buscando otro término.',
                    'Ver todas las tiendas',
                    BASE_URL . '/tiendas.php'
                ); ?>
            </div>
        <?php else: ?>
            <?php foreach ($tiendas as $tienda): ?>
                <div class="col-md-6 col-lg-4">
                    <?php require __DIR__ . '/includes/tarjeta_tienda.php'; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($hayFiltros): ?>
        <h2 class="h5 seccion-titulo mt-5 mb-3">
            Productos que coinciden
            <span class="badge rounded-pill bg-light text-dark border ms-1"><?php echo count($productos); ?></span>
        </h2>

        <div class="row g-4">
            <?php if (empty($productos)): ?>
                <div class="col-12">
                    <?php echo render_estado_vacio(
                        'Sin productos para esa búsqueda',
                        'No hallamos productos con esos criterios. Intenta con otra palabra clave.'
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
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
