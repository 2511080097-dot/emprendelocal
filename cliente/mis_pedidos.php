<?php
/**
 * cliente/mis_pedidos.php
 * ------------------------------------------------------------------
 * Historial de pedidos del cliente con su estado y detalle.
 * Si un pedido está "entregado", el cliente puede calificar la tienda
 * (de 1 a 5 estrellas, una calificación por tienda).
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['cliente']);

$usuario = usuario_actual();
$error = '';

$pedidos = [];
$detallesPorPedido = [];
$misCalificaciones = [];
$estados = estados_pedido();

try {
    $pdo = getConexion();

    // --- Guardar una calificación ---
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        verificar_csrf();

        if (($_POST['accion'] ?? '') === 'cancelar') {
            $pedidoId = (int) ($_POST['pedido_id'] ?? 0);
            try {
                cambiar_estado_pedido(
                    $pdo,
                    $pedidoId,
                    'cancelado',
                    null,
                    (int) $usuario['id']
                );
                $_SESSION['mensaje'] = 'Pedido cancelado y stock devuelto.';
            } catch (PDOException $e) {
                error_log('Error al cancelar pedido del cliente: ' . $e->getMessage());
                $_SESSION['error'] = 'No se pudo cancelar el pedido. Intenta de nuevo.';
            } catch (RuntimeException $e) {
                $_SESSION['error'] = $e->getMessage();
            }
            redirigir(BASE_URL . '/cliente/mis_pedidos.php');
        }

        $tiendaId = (int) ($_POST['tienda_id'] ?? 0);
        $puntuacion = (int) ($_POST['puntuacion'] ?? 0);
        $comentario = trim($_POST['comentario'] ?? '');

        if ($puntuacion < 1 || $puntuacion > 5) {
            $error = 'La puntuación debe estar entre 1 y 5 estrellas.';
        } else {
            // Solo se puede calificar una tienda donde hubo un pedido entregado.
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM pedidos
                 WHERE cliente_id = ? AND tienda_id = ? AND estado = 'entregado'"
            );
            $stmt->execute([(int) $usuario['id'], $tiendaId]);

            if ((int) $stmt->fetchColumn() === 0) {
                $error = 'Solo puedes calificar tiendas donde tengas un pedido entregado.';
            } else {
                // Si ya existía una calificación, la actualizamos.
                $stmt = $pdo->prepare(
                    'INSERT INTO calificaciones (cliente_id, tienda_id, puntuacion, comentario)
                     VALUES (?, ?, ?, ?)
                     ON CONFLICT (cliente_id, tienda_id) DO UPDATE SET
                        puntuacion = EXCLUDED.puntuacion,
                        comentario = EXCLUDED.comentario,
                        fecha = NOW()'
                );
                $stmt->execute([(int) $usuario['id'], $tiendaId, $puntuacion, $comentario]);

                $_SESSION['mensaje'] = '¡Gracias por tu calificación!';
                redirigir(BASE_URL . '/cliente/mis_pedidos.php');
            }
        }
    }

    // --- Pedidos del cliente ---
    $stmt = $pdo->prepare(
        'SELECT pe.*, t.nombre_comercial, t.logo
         FROM pedidos pe
         JOIN tiendas t ON t.id = pe.tienda_id
         WHERE pe.cliente_id = ?
         ORDER BY pe.fecha DESC'
    );
    $stmt->execute([(int) $usuario['id']]);
    $pedidos = $stmt->fetchAll();

    // --- Detalle de esos pedidos, agrupado por pedido ---
    $stmt = $pdo->prepare(
        'SELECT dp.pedido_id, dp.cantidad, dp.precio_unitario, dp.subtotal, p.nombre
         FROM detalle_pedido dp
         JOIN productos p ON p.id = dp.producto_id
         WHERE dp.pedido_id IN (SELECT id FROM pedidos WHERE cliente_id = ?)
         ORDER BY dp.pedido_id ASC, dp.id ASC'
    );
    $stmt->execute([(int) $usuario['id']]);

    foreach ($stmt->fetchAll() as $d) {
        $detallesPorPedido[$d['pedido_id']][] = $d;
    }

    // --- Calificaciones que ya hizo el cliente ---
    $stmt = $pdo->prepare(
        'SELECT tienda_id, puntuacion, comentario, fecha
         FROM calificaciones WHERE cliente_id = ?'
    );
    $stmt->execute([(int) $usuario['id']]);

    foreach ($stmt->fetchAll() as $cal) {
        $misCalificaciones[(int) $cal['tienda_id']] = $cal;
    }
} catch (PDOException $e) {
    $error = 'No se pudieron cargar tus pedidos. Revisa la conexión a la base de datos.';
}

$titulo_pagina = 'Mis pedidos';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container my-4">
    <h1 class="h3 seccion-titulo mb-1">Mis pedidos</h1>
    <p class="text-muted">Hola, <?php echo e($usuario['nombre']); ?>. Aquí ves tu historial.</p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?php echo e($error); ?></div>
    <?php endif; ?>
    <?php if (empty($pedidos)): ?>
        <div class="alert alert-light border">
            Todavía no tienes pedidos.
            <a href="<?php echo BASE_URL; ?>/tiendas.php">Explora las tiendas</a>.
        </div>
    <?php else: ?>
        <?php $formulariosMostrados = []; ?>
        <div class="row g-3">
            <?php foreach ($pedidos as $p): ?>
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <span class="fw-bold">Pedido #<?php echo (int) $p['id']; ?></span>
                                    <span class="badge <?php echo clase_estado_pedido($p['estado']); ?> ms-1">
                                        <?php echo e($estados[$p['estado']] ?? $p['estado']); ?>
                                    </span>
                                    <div class="small text-muted">
                                        <i class="bi bi-shop"></i>
                                        <a class="link-secondary text-decoration-none"
                                           href="<?php echo BASE_URL; ?>/tienda.php?id=<?php echo (int) $p['tienda_id']; ?>">
                                            <?php echo e($p['nombre_comercial']); ?>
                                        </a>
                                        · <?php echo date('d/m/Y H:i', strtotime($p['fecha'])); ?>
                                    </div>
                                </div>
                                <div class="h5 mb-0"><?php echo formatear_precio((float) $p['total']); ?></div>
                            </div>

                            <?php if ($p['estado'] === 'pendiente'): ?>
                                <form method="post" action="<?php echo BASE_URL; ?>/cliente/mis_pedidos.php"
                                      class="mb-3">
                                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                    <input type="hidden" name="accion" value="cancelar">
                                    <input type="hidden" name="pedido_id" value="<?php echo (int) $p['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        Cancelar pedido
                                    </button>
                                </form>
                            <?php endif; ?>

                            <div class="row small mb-2">
                                <div class="col-md-6">
                                    <div>
                                        <strong>Entrega:</strong>
                                        <?php echo $p['tipo_entrega'] === 'delivery' ? 'Delivery' : 'Recojo en tienda'; ?>
                                    </div>
                                    <?php if ($p['tipo_entrega'] === 'delivery'): ?>
                                        <div><strong>Dirección:</strong> <?php echo e($p['direccion'] ?: 'No indicada'); ?></div>
                                    <?php endif; ?>
                                    <div><strong>Teléfono:</strong> <?php echo e($p['telefono'] ?: 'No indicado'); ?></div>
                                </div>
                                <?php if (!empty($p['notas'])): ?>
                                    <div class="col-md-6">
                                        <strong>Notas:</strong> <?php echo e($p['notas']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($detallesPorPedido[$p['id']])): ?>
                                <ul class="list-group list-group-flush small mb-2">
                                    <?php foreach ($detallesPorPedido[$p['id']] as $d): ?>
                                        <li class="list-group-item d-flex justify-content-between px-0">
                                            <span>
                                                <?php echo e($d['nombre']); ?>
                                                <span class="text-muted">
                                                    × <?php echo (int) $d['cantidad']; ?>
                                                    (<?php echo formatear_precio((float) $d['precio_unitario']); ?>)
                                                </span>
                                            </span>
                                            <span><?php echo formatear_precio((float) $d['subtotal']); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>

                            <?php if ($p['estado'] === 'entregado'): ?>
                                <?php $tiendaId = (int) $p['tienda_id']; ?>

                                <?php if (isset($misCalificaciones[$tiendaId])): ?>
                                    <?php $cal = $misCalificaciones[$tiendaId]; ?>
                                    <div class="alert alert-success small mb-0">
                                        <strong>Tu calificación:</strong>
                                        <?php echo estrellas((float) $cal['puntuacion']); ?>
                                        <?php if (!empty($cal['comentario'])): ?>
                                            <div class="mt-1">"<?php echo e($cal['comentario']); ?>"</div>
                                        <?php endif; ?>
                                    </div>
                                <?php elseif (!isset($formulariosMostrados[$tiendaId])): ?>
                                    <?php $formulariosMostrados[$tiendaId] = true; ?>
                                    <div class="border rounded p-3 mt-2">
                                        <h3 class="h6 mb-2">Califica esta tienda</h3>
                                        <form method="post"
                                              action="<?php echo BASE_URL; ?>/cliente/mis_pedidos.php">
                                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                            <input type="hidden" name="tienda_id" value="<?php echo $tiendaId; ?>">

                                            <div class="row g-2 align-items-end">
                                                <div class="col-sm-3">
                                                    <label class="form-label small"
                                                           for="puntuacion-<?php echo $tiendaId; ?>">
                                                        Puntuación
                                                    </label>
                                                    <select class="form-select form-select-sm"
                                                            id="puntuacion-<?php echo $tiendaId; ?>"
                                                            name="puntuacion" required>
                                                        <option value="5">5 estrellas</option>
                                                        <option value="4">4 estrellas</option>
                                                        <option value="3">3 estrellas</option>
                                                        <option value="2">2 estrellas</option>
                                                        <option value="1">1 estrella</option>
                                                    </select>
                                                </div>
                                                <div class="col-sm-6">
                                                    <label class="form-label small"
                                                           for="comentario-<?php echo $tiendaId; ?>">
                                                        Comentario (opcional)
                                                    </label>
                                                    <input type="text" class="form-control form-control-sm"
                                                           id="comentario-<?php echo $tiendaId; ?>"
                                                           name="comentario" maxlength="255">
                                                </div>
                                                <div class="col-sm-3">
                                                    <button class="btn btn-sm btn-verde w-100" type="submit">
                                                        Enviar
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
