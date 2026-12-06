<?php
/**
 * emprendedor/pedidos.php
 * ------------------------------------------------------------------
 * Pedidos recibidos por MI tienda. Permite cambiar el estado del
 * pedido (pendiente, confirmado, en preparación, enviado, entregado,
 * cancelado) y ver el detalle de cada uno.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['emprendedor']);

$usuario = usuario_actual();
$error = '';

$tienda = null;
$pedidos = [];
$detallesPorPedido = [];

// Filtro por estado (opcional).
$estados = estados_pedido();
$filtroEstado = $_GET['estado'] ?? '';
if (!isset($estados[$filtroEstado])) {
    $filtroEstado = '';
}

try {
    $pdo = getConexion();
    $tienda = tienda_de_usuario($pdo, (int) $usuario['id']);

    if (!$tienda) {
        $error = 'Tu cuenta no tiene una tienda asociada.';
    } else {
        $tiendaId = (int) $tienda['id'];

        // --- Cambiar el estado de un pedido ---
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            verificar_csrf();

            $pedidoId = (int) ($_POST['pedido_id'] ?? 0);
            $nuevoEstado = $_POST['estado'] ?? '';

            if (!isset($estados[$nuevoEstado])) {
                $error = 'El estado seleccionado no es válido.';
            } else {
                // Verificamos que el pedido sea de mi tienda.
                $stmt = $pdo->prepare('SELECT id FROM pedidos WHERE id = ? AND tienda_id = ? LIMIT 1');
                $stmt->execute([$pedidoId, $tiendaId]);

                if (!$stmt->fetch()) {
                    $error = 'El pedido no existe en tu tienda.';
                } else {
                    try {
                        cambiar_estado_pedido($pdo, $pedidoId, $nuevoEstado, $tiendaId);
                        $_SESSION['mensaje'] = 'Estado del pedido actualizado.';
                        redirigir(BASE_URL . '/emprendedor/pedidos.php');
                    } catch (PDOException $e) {
                        error_log('Error al cambiar estado del pedido: ' . $e->getMessage());
                        $error = 'No se pudo actualizar el estado del pedido. Intenta de nuevo.';
                    } catch (RuntimeException $e) {
                        $error = $e->getMessage();
                    }
                }
            }
        }

        // --- Lista de pedidos ---
        $sql = 'SELECT pe.*, u.nombre AS cliente, u.correo,
                       (SELECT COUNT(*) FROM detalle_pedido dp WHERE dp.pedido_id = pe.id) AS num_items
                FROM pedidos pe
                JOIN usuarios u ON u.id = pe.cliente_id
                WHERE pe.tienda_id = ?';
        $params = [$tiendaId];

        if ($filtroEstado !== '') {
            $sql .= ' AND pe.estado = ?';
            $params[] = $filtroEstado;
        }
        $sql .= ' ORDER BY pe.fecha DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $pedidos = $stmt->fetchAll();

        // --- Detalle de todos los pedidos de mi tienda, agrupado por pedido ---
        $stmt = $pdo->prepare(
            'SELECT dp.pedido_id, dp.cantidad, dp.precio_unitario, dp.subtotal, p.nombre
             FROM detalle_pedido dp
             JOIN productos p ON p.id = dp.producto_id
             WHERE dp.pedido_id IN (SELECT id FROM pedidos WHERE tienda_id = ?)
             ORDER BY dp.pedido_id ASC, dp.id ASC'
        );
        $stmt->execute([$tiendaId]);

        foreach ($stmt->fetchAll() as $d) {
            $detallesPorPedido[$d['pedido_id']][] = $d;
        }
    }
} catch (PDOException $e) {
    $error = 'No se pudieron cargar los pedidos. Revisa la conexión a la base de datos.';
}

require_once __DIR__ . '/../includes/adminlte_layout.php';
panel_adminlte_header('Pedidos de mi tienda', 'pedidos');
?>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<?php if ($tienda): ?>
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">Filtrar por estado</h3>
        </div>
        <div class="card-body">
            <div class="nav nav-pills flex-wrap">
                <a class="nav-link mr-1 mb-1 <?php echo $filtroEstado === '' ? 'active' : ''; ?>"
                   href="<?php echo BASE_URL; ?>/emprendedor/pedidos.php">Todos</a>
                <?php foreach ($estados as $clave => $texto): ?>
                    <a class="nav-link mr-1 mb-1 <?php echo $filtroEstado === $clave ? 'active' : ''; ?>"
                       href="<?php echo BASE_URL; ?>/emprendedor/pedidos.php?estado=<?php echo e($clave); ?>">
                        <?php echo e($texto); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php if (empty($pedidos)): ?>
        <div class="alert alert-light border">No hay pedidos para mostrar.</div>
    <?php else: ?>
        <?php foreach ($pedidos as $p): ?>
            <div class="card card-outline card-primary">
                <div class="card-header">
                    <h3 class="card-title">
                        Pedido #<?php echo (int) $p['id']; ?>
                        <span class="badge <?php echo panel_adminlte_estado_badge($p['estado']); ?> ml-1">
                            <?php echo e($estados[$p['estado']] ?? $p['estado']); ?>
                        </span>
                    </h3>
                    <div class="card-tools text-muted">
                        <?php echo date('d/m/Y H:i', strtotime($p['fecha'])); ?>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div><strong>Cliente:</strong> <?php echo e($p['cliente']); ?></div>
                            <div><strong>Correo:</strong> <?php echo e($p['correo']); ?></div>
                            <div><strong>Teléfono:</strong> <?php echo e($p['telefono'] ?: 'No indicado'); ?></div>
                        </div>
                        <div class="col-md-6">
                            <div>
                                <strong>Entrega:</strong>
                                <?php echo $p['tipo_entrega'] === 'delivery' ? 'Delivery' : 'Recojo en tienda'; ?>
                            </div>
                            <?php if ($p['tipo_entrega'] === 'delivery'): ?>
                                <div><strong>Dirección:</strong> <?php echo e($p['direccion'] ?: 'No indicada'); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($p['notas'])): ?>
                                <div><strong>Notas:</strong> <?php echo e($p['notas']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($detallesPorPedido[$p['id']])): ?>
                        <div class="table-responsive mb-3">
                            <table class="table table-sm table-bordered">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Cantidad</th>
                                        <th>Precio unitario</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($detallesPorPedido[$p['id']] as $d): ?>
                                        <tr>
                                            <td><?php echo e($d['nombre']); ?></td>
                                            <td><?php echo (int) $d['cantidad']; ?></td>
                                            <td><?php echo formatear_precio((float) $d['precio_unitario']); ?></td>
                                            <td><?php echo formatear_precio((float) $d['subtotal']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex flex-wrap justify-content-between align-items-center">
                        <strong class="h5 mb-2"><?php echo formatear_precio((float) $p['total']); ?></strong>
                        <form method="post" action="<?php echo BASE_URL; ?>/emprendedor/pedidos.php"
                              class="form-inline">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                            <input type="hidden" name="pedido_id" value="<?php echo (int) $p['id']; ?>">
                            <label class="mr-2 mb-2" for="estado-<?php echo (int) $p['id']; ?>">
                                Cambiar estado
                            </label>
                            <select class="custom-select custom-select-sm mr-2 mb-2"
                                    id="estado-<?php echo (int) $p['id']; ?>" name="estado">
                                <?php foreach ($estados as $clave => $texto): ?>
                                    <option value="<?php echo e($clave); ?>"
                                        <?php echo $p['estado'] === $clave ? 'selected' : ''; ?>>
                                        <?php echo e($texto); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-primary btn-sm mb-2" type="submit">Actualizar</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
<?php endif; ?>

<?php panel_adminlte_footer(); ?>
