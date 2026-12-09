<?php
/**
 * Página pública de detalle de producto con reseñas de clientes.
 */

require_once __DIR__ . '/includes/auth_check.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$error = '';
$errorResena = '';
$producto = null;
$resenas = [];
$resenaActual = null;
$puntuacionFormulario = 5;
$comentarioFormulario = '';
$usuario = usuario_actual();

if ($id === false || $id <= 0) {
    http_response_code(404);
    $error = 'El producto solicitado no es válido.';
} else {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        require_rol(['cliente']);
        verificar_csrf();

        $puntuacionRecibida = filter_var($_POST['puntuacion'] ?? '', FILTER_VALIDATE_INT);
        $comentarioRecibido = $_POST['comentario'] ?? '';

        if ($puntuacionRecibida === false || $puntuacionRecibida < 1 || $puntuacionRecibida > 5) {
            $errorResena = 'Selecciona una puntuación entre 1 y 5 estrellas.';
        } elseif (!is_string($comentarioRecibido)) {
            $errorResena = 'El comentario no es válido.';
        } else {
            $puntuacionFormulario = $puntuacionRecibida;
            $comentarioFormulario = trim($comentarioRecibido);

            if (mb_strlen($comentarioFormulario) > 1000) {
                $errorResena = 'El comentario no puede superar los 1000 caracteres.';
            }
        }
    }

    try {
        $pdo = getConexion();
        $stmt = $pdo->prepare(
            "SELECT p.id, p.nombre, p.descripcion, p.precio, p.descuento, p.foto, p.stock,
                    c.nombre AS categoria,
                    t.id AS tienda_id, t.nombre_comercial, t.logo AS logo_tienda,
                    t.distrito, t.telefono, u.nombre AS emprendedor,
                    (SELECT AVG(r.puntuacion)
                     FROM resenas_productos r WHERE r.producto_id = p.id) AS promedio,
                    (SELECT COUNT(*)
                     FROM resenas_productos r WHERE r.producto_id = p.id) AS num_resenas
             FROM productos p
             JOIN tiendas t ON t.id = p.tienda_id
             JOIN usuarios u ON u.id = t.usuario_id
             LEFT JOIN categorias c ON c.id = p.categoria_id
             WHERE p.id = ? AND p.activo = 1 AND t.estado = 'activa'
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $producto = $stmt->fetch();

        if (!$producto) {
            http_response_code(404);
            $error = 'El producto no existe o no está disponible.';
        } else {
            if (!$usuario && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $_SESSION['redirect_after_login'] = '/producto.php?id=' . (int) $producto['id'];
            }

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $errorResena === '') {
                $stmt = $pdo->prepare(
                    'INSERT INTO resenas_productos (cliente_id, producto_id, puntuacion, comentario)
                     VALUES (?, ?, ?, ?)
                     ON CONFLICT (cliente_id, producto_id) DO UPDATE SET
                        puntuacion = EXCLUDED.puntuacion,
                        comentario = EXCLUDED.comentario,
                        fecha = NOW()'
                );
                $stmt->execute([
                    (int) $usuario['id'],
                    (int) $producto['id'],
                    $puntuacionFormulario,
                    $comentarioFormulario !== '' ? $comentarioFormulario : null,
                ]);

                $_SESSION['mensaje'] = 'Tu reseña del producto se guardó correctamente.';
                redirigir(BASE_URL . '/producto.php?id=' . (int) $producto['id'] . '#resenas');
            }

            $stmt = $pdo->prepare(
                'SELECT r.cliente_id, r.puntuacion, r.comentario, r.fecha, u.nombre AS cliente
                 FROM resenas_productos r
                 JOIN usuarios u ON u.id = r.cliente_id
                 WHERE r.producto_id = ?
                 ORDER BY r.fecha DESC
                 LIMIT 50'
            );
            $stmt->execute([(int) $producto['id']]);
            $resenas = $stmt->fetchAll();

            if ($usuario && ($usuario['rol'] ?? '') === 'cliente') {
                foreach ($resenas as $resena) {
                    if ((int) $resena['cliente_id'] === (int) $usuario['id']) {
                        $resenaActual = $resena;
                        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                            $puntuacionFormulario = (int) $resena['puntuacion'];
                            $comentarioFormulario = (string) ($resena['comentario'] ?? '');
                        }
                        break;
                    }
                }
            }
        }
    } catch (PDOException $e) {
        $error = 'No se pudo cargar el producto y sus reseñas. Revisa la conexión y que la tabla de reseñas de productos esté creada.';
    }
}

$titulo_pagina = $producto ? $producto['nombre'] : 'Producto';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container my-4 my-lg-5">
    <?php if ($error !== ''): ?>
        <?php echo render_estado_vacio(
            'Producto no disponible',
            $error,
            'Volver al catálogo',
            BASE_URL . '/catalogo.php'
        ); ?>
    <?php elseif ($producto): ?>
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>/catalogo.php">Catálogo</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?php echo e($producto['nombre']); ?></li>
            </ol>
        </nav>

        <section class="card card-moderna overflow-hidden mb-4">
            <div class="row g-0">
                <div class="col-lg-5">
                    <div class="producto-detalle-imagen h-100">
                        <img src="<?php echo e(url_imagen($producto['foto'])); ?>"
                             alt="<?php echo e($producto['nombre']); ?>">
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="card-body p-4 p-lg-5">
                        <?php if (!empty($producto['categoria'])): ?>
                            <span class="badge-categoria-pill mb-3 d-inline-block">
                                <?php echo e($producto['categoria']); ?>
                            </span>
                        <?php endif; ?>
                        <h1 class="h2 fw-bold mb-2"><?php echo e($producto['nombre']); ?></h1>
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <?php echo estrellas($producto['promedio'] !== null ? (float) $producto['promedio'] : null); ?>
                            <a class="small link-secondary" href="#resenas">
                                (<?php echo (int) $producto['num_resenas']; ?> reseñas)
                            </a>
                        </div>
                        <?php
                        $descuentoDetalle = (float) ($producto['descuento'] ?? 0);
                        $precioDetalle = (float) $producto['precio'];
                        $precioDetalleOferta = $descuentoDetalle > 0
                            ? $precioDetalle * (1 - $descuentoDetalle / 100)
                            : $precioDetalle;
                        ?>
                        <?php if ($descuentoDetalle > 0): ?>
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <p class="h3 fw-bold text-success mb-0">
                                    <?php echo formatear_precio($precioDetalleOferta); ?>
                                </p>
                                <span class="badge-oferta-pill">-<?php echo (int) round($descuentoDetalle); ?>%</span>
                            </div>
                            <p class="small text-muted text-decoration-line-through mb-3">
                                Precio anterior: <?php echo formatear_precio($precioDetalle); ?>
                            </p>
                        <?php else: ?>
                            <p class="h3 fw-bold text-success mb-3">
                                <?php echo formatear_precio($precioDetalle); ?>
                            </p>
                        <?php endif; ?>
                        <p class="mb-4"><?php echo nl2br(e($producto['descripcion'] ?? 'Este producto no tiene descripción.')); ?></p>

                        <p class="mb-3">
                            <?php if ((int) $producto['stock'] > 0): ?>
                                <span class="badge rounded-pill bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2">
                                    <i class="bi bi-check-circle me-1"></i>
                                    <?php echo (int) $producto['stock']; ?> disponibles
                                </span>
                            <?php else: ?>
                                <span class="badge rounded-pill text-bg-danger px-3 py-2">Agotado</span>
                            <?php endif; ?>
                        </p>

                        <button type="button" class="btn btn-verde px-4"
                                data-agregar-producto="<?php echo (int) $producto['id']; ?>"
                                <?php echo (int) $producto['stock'] <= 0 ? 'disabled aria-disabled="true"' : ''; ?>>
                            <i class="bi bi-cart-plus me-1"></i>
                            <?php echo (int) $producto['stock'] <= 0 ? 'Agotado' : 'Agregar al carrito'; ?>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section class="card card-moderna mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3"><i class="bi bi-shop text-success me-2"></i>Vendido por</h2>
                <div class="d-flex align-items-center gap-3">
                    <img class="producto-detalle-logo-tienda"
                         src="<?php echo e(url_imagen($producto['logo_tienda'])); ?>"
                         alt="Logo de <?php echo e($producto['nombre_comercial']); ?>">
                    <div>
                        <a class="h6 fw-bold link-dark text-decoration-none mb-1 d-inline-block"
                           href="<?php echo BASE_URL; ?>/tienda.php?id=<?php echo (int) $producto['tienda_id']; ?>">
                            <?php echo e($producto['nombre_comercial']); ?>
                        </a>
                        <div class="small text-muted">
                            <?php echo e($producto['emprendedor']); ?>
                            <?php if (!empty($producto['distrito'])): ?>
                                · <?php echo e($producto['distrito']); ?>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($producto['telefono'])): ?>
                            <div class="small text-muted"><?php echo e($producto['telefono']); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <section id="resenas" class="card card-moderna">
            <div class="card-header bg-transparent p-4">
                <h2 class="h4 fw-bold mb-1">Reseñas del producto</h2>
                <p class="text-muted mb-0">Calificaciones y comentarios de la comunidad.</p>
            </div>
            <div class="card-body p-4">
                <?php if ($errorResena !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?php echo e($errorResena); ?></div>
                <?php endif; ?>

                <?php if ($usuario && ($usuario['rol'] ?? '') === 'cliente'): ?>
                    <form method="post" action="<?php echo BASE_URL; ?>/producto.php?id=<?php echo (int) $producto['id']; ?>#resenas"
                          class="producto-resena-form mb-4">
                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                        <label class="form-label fw-semibold">Tu puntuación</label>
                        <div class="producto-resena-estrellas" role="radiogroup" aria-label="Puntuación del producto">
                            <?php for ($estrella = 5; $estrella >= 1; $estrella--): ?>
                                <input class="visually-hidden" type="radio"
                                       id="resena-puntuacion-<?php echo $estrella; ?>"
                                       name="puntuacion" value="<?php echo $estrella; ?>"
                                       <?php echo $estrella === 5 ? 'required' : ''; ?>
                                       <?php echo $puntuacionFormulario === $estrella ? 'checked' : ''; ?>>
                                <label for="resena-puntuacion-<?php echo $estrella; ?>"
                                       title="<?php echo $estrella; ?> <?php echo $estrella === 1 ? 'estrella' : 'estrellas'; ?>">
                                    <i class="bi bi-star-fill" aria-hidden="true"></i>
                                    <span class="visually-hidden"><?php echo $estrella; ?> estrellas</span>
                                </label>
                            <?php endfor; ?>
                        </div>
                        <label class="form-label fw-semibold mt-3" for="resena-comentario">Comentario (opcional)</label>
                        <textarea class="form-control" id="resena-comentario" name="comentario"
                                  rows="3" maxlength="1000"
                                  placeholder="Comparte tu opinión sobre este producto"><?php echo e($comentarioFormulario); ?></textarea>
                        <button class="btn btn-verde mt-3" type="submit">
                            <i class="bi bi-send me-1"></i>
                            <?php echo $resenaActual ? 'Actualizar reseña' : 'Enviar reseña'; ?>
                        </button>
                    </form>
                <?php elseif (!$usuario): ?>
                    <div class="alert alert-light border mb-4">
                        <a href="<?php echo BASE_URL; ?>/auth/login.php?rol=cliente">Inicia sesión como cliente</a>
                        para dejar una reseña.
                    </div>
                <?php else: ?>
                    <div class="alert alert-light border mb-4">
                        Las reseñas de productos están disponibles para cuentas de cliente.
                    </div>
                <?php endif; ?>

                <?php if (empty($resenas)): ?>
                    <p class="text-muted mb-0">Aún no hay reseñas. ¡Sé el primero en opinar!</p>
                <?php else: ?>
                    <div class="d-grid gap-3">
                        <?php foreach ($resenas as $resena): ?>
                            <article class="producto-resena-item">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <div>
                                        <strong><?php echo e($resena['cliente']); ?></strong>
                                        <div class="small" aria-label="<?php echo (int) $resena['puntuacion']; ?> de 5 estrellas">
                                            <?php echo estrellas((float) $resena['puntuacion']); ?>
                                        </div>
                                    </div>
                                    <time class="small text-muted" datetime="<?php echo e(date(DATE_ATOM, strtotime($resena['fecha']))); ?>">
                                        <?php echo e(date('d/m/Y', strtotime($resena['fecha']))); ?>
                                    </time>
                                </div>
                                <?php if (!empty($resena['comentario'])): ?>
                                    <p class="mb-0 mt-2"><?php echo nl2br(e($resena['comentario'])); ?></p>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
