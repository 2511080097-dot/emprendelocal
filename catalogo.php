<?php
/**
 * catalogo.php - Catálogo completo de productos con filtros.
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/funciones.php';

$error = '';
$erroresFiltros = [];
$q = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';
$categoriaRaw = (isset($_GET['categoria']) && is_string($_GET['categoria'])) ? trim($_GET['categoria']) : '';
$tiendaRaw = (isset($_GET['tienda']) && is_string($_GET['tienda'])) ? trim($_GET['tienda']) : '';
$distrito = (isset($_GET['distrito']) && is_string($_GET['distrito'])) ? trim($_GET['distrito']) : '';
$minRaw = (isset($_GET['min']) && is_string($_GET['min'])) ? trim($_GET['min']) : '';
$maxRaw = (isset($_GET['max']) && is_string($_GET['max'])) ? trim($_GET['max']) : '';
$categoriaId = $categoriaRaw !== '' ? filter_var($categoriaRaw, FILTER_VALIDATE_INT) : 0;
$tiendaId = $tiendaRaw !== '' ? filter_var($tiendaRaw, FILTER_VALIDATE_INT) : 0;
$minPrecio = null;
$maxPrecio = null;
$soloDescuento = isset($_GET['descuento']) && $_GET['descuento'] === '1';
$soloDisponibles = isset($_GET['disponible']) && $_GET['disponible'] === '1';
$orden = (isset($_GET['orden']) && is_string($_GET['orden'])) ? $_GET['orden'] : 'recomendados';
$ordenesPermitidos = ['recomendados', 'precio_asc', 'precio_desc', 'nuevos', 'nombre'];
if (!in_array($orden, $ordenesPermitidos, true)) {
    $orden = 'recomendados';
}

if ($categoriaId === false || $categoriaId < 0) {
    $categoriaId = 0;
    $erroresFiltros[] = 'La categoría seleccionada no es válida.';
}
if ($tiendaId === false || $tiendaId < 0) {
    $tiendaId = 0;
    $erroresFiltros[] = 'La tienda seleccionada no es válida.';
}

foreach (['min' => $minRaw, 'max' => $maxRaw] as $campoPrecio => $valorPrecio) {
    if ($valorPrecio === '') {
        continue;
    }
    if (!is_numeric($valorPrecio) || (float) $valorPrecio < 0 || (float) $valorPrecio > 99999999.99) {
        $erroresFiltros[] = 'Ingresa un precio válido y mayor o igual a cero.';
        continue;
    }
    if ($campoPrecio === 'min') {
        $minPrecio = (float) $valorPrecio;
    } else {
        $maxPrecio = (float) $valorPrecio;
    }
}
if ($minPrecio !== null && $maxPrecio !== null && $minPrecio > $maxPrecio) {
    $erroresFiltros[] = 'El precio mínimo no puede ser mayor que el máximo.';
    $minPrecio = null;
    $maxPrecio = null;
}

$categorias = [];
$tiendas = [];
$distritos = [];
$productos = [];
$precioMinCatalogo = null;
$precioMaxCatalogo = null;
$hayFiltros = $q !== '' || $categoriaId > 0 || $tiendaId > 0 || $distrito !== ''
    || $minRaw !== '' || $maxRaw !== '' || $soloDescuento || $soloDisponibles;

try {
    $pdo = getConexion();
    verificar_vencimiento_planes($pdo);

    $categorias = $pdo->query(
        "SELECT DISTINCT c.id, c.nombre
         FROM categorias c
         JOIN productos p ON p.categoria_id = c.id
         JOIN tiendas t ON t.id = p.tienda_id
         WHERE p.activo = 1 AND t.estado = 'activa'
         ORDER BY c.nombre"
    )->fetchAll();

    $tiendas = $pdo->query(
        "SELECT DISTINCT t.id, t.nombre_comercial
         FROM tiendas t
         JOIN productos p ON p.tienda_id = t.id
         WHERE p.activo = 1 AND t.estado = 'activa'
         ORDER BY t.nombre_comercial"
    )->fetchAll();

    $distritos = $pdo->query(
        "SELECT DISTINCT t.distrito
         FROM tiendas t
         JOIN productos p ON p.tienda_id = t.id
         WHERE p.activo = 1 AND t.estado = 'activa'
         ORDER BY t.distrito"
    )->fetchAll(PDO::FETCH_COLUMN);

    $rangoPrecio = $pdo->query(
        "SELECT MIN(p.precio), MAX(p.precio)
         FROM productos p
         JOIN tiendas t ON t.id = p.tienda_id
         WHERE p.activo = 1 AND t.estado = 'activa'"
    )->fetch(PDO::FETCH_NUM);
    if ($rangoPrecio && $rangoPrecio[0] !== null) {
        $precioMinCatalogo = (float) $rangoPrecio[0];
        $precioMaxCatalogo = (float) $rangoPrecio[1];
    }

    $exprPrioridad = sql_prioridad_plan('t', 'pl');
    $exprCodigo = sql_codigo_plan('t', 'pl');
    $sql = "SELECT p.id, p.tienda_id, p.nombre, p.precio, p.foto, p.stock,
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
    $parametros = [];

    if ($q !== '') {
        $sql .= ' AND (p.nombre ILIKE ? OR p.descripcion ILIKE ? OR t.nombre_comercial ILIKE ? OR c.nombre ILIKE ?)';
        $termino = '%' . $q . '%';
        array_push($parametros, $termino, $termino, $termino, $termino);
    }
    if ($categoriaId > 0) {
        $sql .= ' AND p.categoria_id = ?';
        $parametros[] = $categoriaId;
    }
    if ($tiendaId > 0) {
        $sql .= ' AND t.id = ?';
        $parametros[] = $tiendaId;
    }
    if ($distrito !== '') {
        $sql .= ' AND t.distrito = ?';
        $parametros[] = $distrito;
    }
    if ($minPrecio !== null) {
        $sql .= ' AND p.precio >= ?';
        $parametros[] = $minPrecio;
    }
    if ($maxPrecio !== null) {
        $sql .= ' AND p.precio <= ?';
        $parametros[] = $maxPrecio;
    }
    if ($soloDescuento) {
        $sql .= " AND EXISTS (
                      SELECT 1 FROM promociones prf
                      WHERE prf.tienda_id = t.id AND prf.activo = 1
                        AND CURRENT_DATE BETWEEN prf.fecha_inicio AND prf.fecha_fin
                  )";
    }
    if ($soloDisponibles) {
        $sql .= ' AND p.stock > 0';
    }

    switch ($orden) {
        case 'precio_asc':
            $sql .= ' ORDER BY p.precio ASC, p.nombre ASC';
            break;
        case 'precio_desc':
            $sql .= ' ORDER BY p.precio DESC, p.nombre ASC';
            break;
        case 'nuevos':
            $sql .= ' ORDER BY p.fecha_registro DESC, p.id DESC';
            break;
        case 'nombre':
            $sql .= ' ORDER BY p.nombre ASC';
            break;
        default:
            $sql .= ' ORDER BY prioridad_plan DESC, MD5(CONCAT(p.id, CURRENT_DATE)) ASC';
            break;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $productos = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'No se pudo cargar el catálogo. Revisa la conexión a la base de datos.';
}

$titulo_pagina = 'Catálogo de productos';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-principal hero-principal--compacto">
    <div class="container">
        <span class="hero-chip"><i class="bi bi-bag"></i> Compra local en Cañete</span>
        <h1 class="h2 fw-bold mb-2">Explora el catálogo</h1>
        <p class="hero-subtitulo mb-0">Encuentra productos de todas las tiendas activas y filtra para dar con lo que buscas.</p>
    </div>
</section>

<div class="container my-4">
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger rounded-4 border-0 shadow-sm"><?php echo e($error); ?></div>
    <?php endif; ?>

    <?php if (!empty($erroresFiltros)): ?>
        <div class="alert alert-warning rounded-4">
            <ul class="mb-0">
                <?php foreach ($erroresFiltros as $errorFiltro): ?>
                    <li><?php echo e($errorFiltro); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-4 align-items-start">
        <aside class="col-12 col-lg-3">
            <button class="btn btn-outline-marca w-100 mb-3 d-lg-none" type="button"
                    data-bs-toggle="collapse" data-bs-target="#filtrosCatalogo"
                    aria-expanded="false" aria-controls="filtrosCatalogo">
                <i class="bi bi-sliders me-2"></i>Filtros del catálogo
            </button>

            <div class="collapse d-lg-block catalogo-filtros-sticky" id="filtrosCatalogo">
                <form id="catalogoFiltrosForm" class="card card-moderna rounded-4 p-3" method="get"
                      action="<?php echo BASE_URL; ?>/catalogo.php">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="h5 fw-bold mb-0"><i class="bi bi-funnel me-2 text-success"></i>Filtros</h2>
                        <?php if ($hayFiltros): ?>
                            <a class="small text-decoration-none" href="<?php echo BASE_URL; ?>/catalogo.php">Limpiar</a>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="catalogoQ">¿Qué buscas?</label>
                        <input class="form-control" type="search" id="catalogoQ" name="q"
                               value="<?php echo e($q); ?>" placeholder="Producto o tienda">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="catalogoCategoria">Tipo / categoría</label>
                        <select class="form-select" id="catalogoCategoria" name="categoria">
                            <option value="0">Todas las categorías</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?php echo (int) $categoria['id']; ?>"
                                    <?php echo $categoriaId === (int) $categoria['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($categoria['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="catalogoTienda">Tienda</label>
                        <select class="form-select" id="catalogoTienda" name="tienda">
                            <option value="0">Todas las tiendas</option>
                            <?php foreach ($tiendas as $tienda): ?>
                                <option value="<?php echo (int) $tienda['id']; ?>"
                                    <?php echo $tiendaId === (int) $tienda['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($tienda['nombre_comercial']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="catalogoDistrito">Distrito</label>
                        <select class="form-select" id="catalogoDistrito" name="distrito">
                            <option value="">Todos los distritos</option>
                            <?php foreach ($distritos as $zona): ?>
                                <option value="<?php echo e($zona); ?>"
                                    <?php echo $distrito === $zona ? 'selected' : ''; ?>>
                                    <?php echo e($zona); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <fieldset class="mb-3">
                        <legend class="form-label small fw-semibold mb-2">Precio (S/)</legend>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="visually-hidden" for="catalogoPrecioMin">Precio mínimo</label>
                                <input class="form-control" type="number" id="catalogoPrecioMin" name="min"
                                       min="0" step="0.01" value="<?php echo e($minRaw); ?>"
                                       placeholder="<?php echo $precioMinCatalogo !== null ? e(number_format($precioMinCatalogo, 2, '.', '')) : 'Mínimo'; ?>">
                            </div>
                            <div class="col-6">
                                <label class="visually-hidden" for="catalogoPrecioMax">Precio máximo</label>
                                <input class="form-control" type="number" id="catalogoPrecioMax" name="max"
                                       min="0" step="0.01" value="<?php echo e($maxRaw); ?>"
                                       placeholder="<?php echo $precioMaxCatalogo !== null ? e(number_format($precioMaxCatalogo, 2, '.', '')) : 'Máximo'; ?>">
                            </div>
                        </div>
                    </fieldset>

                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="catalogoDescuento"
                               name="descuento" value="1" <?php echo $soloDescuento ? 'checked' : ''; ?>>
                        <label class="form-check-label small" for="catalogoDescuento">
                            Solo productos de tiendas con promociones vigentes
                        </label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="catalogoDisponible"
                               name="disponible" value="1" <?php echo $soloDisponibles ? 'checked' : ''; ?>>
                        <label class="form-check-label small" for="catalogoDisponible">
                            Solo productos con stock
                        </label>
                    </div>

                    <button class="btn btn-verde w-100" type="submit">
                        <i class="bi bi-funnel me-1"></i>Aplicar filtros
                    </button>
                </form>
            </div>
        </aside>

        <section class="col-12 col-lg-9" aria-labelledby="resultadosCatalogo">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 id="resultadosCatalogo" class="h4 seccion-titulo mb-1">Todos los productos</h2>
                    <p class="seccion-subtitulo mb-0">
                        <?php echo count($productos); ?> producto<?php echo count($productos) === 1 ? '' : 's'; ?>
                        encontrado<?php echo count($productos) === 1 ? '' : 's'; ?>
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <label class="visually-hidden" for="catalogoOrdenMovil">Ordenar productos</label>
                    <select class="form-select form-select-sm w-auto" id="catalogoOrdenMovil"
                            name="orden" form="catalogoFiltrosForm" aria-label="Ordenar productos">
                        <option value="recomendados" <?php echo $orden === 'recomendados' ? 'selected' : ''; ?>>Recomendados</option>
                        <option value="precio_asc" <?php echo $orden === 'precio_asc' ? 'selected' : ''; ?>>Menor precio</option>
                        <option value="precio_desc" <?php echo $orden === 'precio_desc' ? 'selected' : ''; ?>>Mayor precio</option>
                        <option value="nuevos" <?php echo $orden === 'nuevos' ? 'selected' : ''; ?>>Más recientes</option>
                        <option value="nombre" <?php echo $orden === 'nombre' ? 'selected' : ''; ?>>Nombre A-Z</option>
                    </select>
                    <button class="btn btn-outline-marca btn-sm" type="submit" form="catalogoFiltrosForm">
                        Ordenar
                    </button>
                </div>
            </div>

            <?php if (empty($productos)): ?>
                <?php echo render_estado_vacio(
                    $hayFiltros ? 'No encontramos productos con esos filtros' : 'Aún no hay productos publicados',
                    $hayFiltros
                        ? 'Prueba quitando algún filtro o usando otra búsqueda.'
                        : 'Cuando las tiendas publiquen sus productos, aparecerán aquí.',
                    $hayFiltros ? 'Limpiar filtros' : 'Explorar tiendas',
                    $hayFiltros ? BASE_URL . '/catalogo.php' : BASE_URL . '/tiendas.php'
                ); ?>
            <?php else: ?>
                <div class="row g-3 g-xl-4">
                    <?php foreach ($productos as $producto): ?>
                        <div class="col-6 col-xl-4 col-xxl-3">
                            <?php require __DIR__ . '/includes/tarjeta_producto.php'; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
