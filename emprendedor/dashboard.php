<?php
/**
 * emprendedor/dashboard.php
 * ------------------------------------------------------------------
 * Panel principal del emprendedor: plan actual, ventas, pedidos,
 * productos, alerta de stock bajo y estadísticas avanzadas (Premium).
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['emprendedor']);

$usuario = usuario_actual();
$error = '';

$tienda = null;
$planActual = planes_catalogo_defecto()[0];
$ventas = 0;
$numPedidos = 0;
$numProductos = 0;
$visitasTienda = 0;
$stockBajo = [];
$topProductos = [];
$pedidosRecientes = [];
$ventasPorMes = [];

try {
    $pdo = getConexion();
    verificar_vencimiento_planes($pdo);
    $tienda = tienda_de_usuario($pdo, (int) $usuario['id']);

    if (!$tienda) {
        $error = 'Tu cuenta no tiene una tienda asociada. Contacta al administrador.';
    } else {
        $tiendaId = (int) $tienda['id'];
        $planActual = plan_de_tienda($pdo, $tienda);
        $visitasTienda = (int) ($tienda['visitas'] ?? 0);

        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(total), 0) FROM pedidos
             WHERE tienda_id = ? AND estado <> 'cancelado'"
        );
        $stmt->execute([$tiendaId]);
        $ventas = (float) $stmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM pedidos WHERE tienda_id = ?');
        $stmt->execute([$tiendaId]);
        $numPedidos = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM productos WHERE tienda_id = ?');
        $stmt->execute([$tiendaId]);
        $numProductos = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare(
            'SELECT id, nombre, stock FROM productos
             WHERE tienda_id = ? AND activo = 1 AND stock <= 5
             ORDER BY stock ASC'
        );
        $stmt->execute([$tiendaId]);
        $stockBajo = $stmt->fetchAll();

        $stmt = $pdo->prepare(
            "SELECT p.nombre, SUM(dp.cantidad) AS vendidos
             FROM detalle_pedido dp
             JOIN pedidos pe ON pe.id = dp.pedido_id
             JOIN productos p ON p.id = dp.producto_id
             WHERE pe.tienda_id = ? AND pe.estado <> 'cancelado'
             GROUP BY p.id, p.nombre
             ORDER BY vendidos DESC
             LIMIT 5"
        );
        $stmt->execute([$tiendaId]);
        $topProductos = $stmt->fetchAll();

        $stmt = $pdo->prepare(
            'SELECT pe.id, pe.fecha, pe.estado, pe.total, u.nombre AS cliente
             FROM pedidos pe
             JOIN usuarios u ON u.id = pe.cliente_id
             WHERE pe.tienda_id = ?
             ORDER BY pe.fecha DESC
             LIMIT 5'
        );
        $stmt->execute([$tiendaId]);
        $pedidosRecientes = $stmt->fetchAll();

        if ((int) ($planActual['estadisticas'] ?? 0) === 1) {
            $stmt = $pdo->prepare(
                "SELECT DATE_FORMAT(fecha, '%Y-%m') AS mes,
                        COALESCE(SUM(total), 0) AS total_mes
                 FROM pedidos
                 WHERE tienda_id = ? AND estado <> 'cancelado'
                   AND fecha >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                 GROUP BY DATE_FORMAT(fecha, '%Y-%m')
                 ORDER BY mes ASC"
            );
            $stmt->execute([$tiendaId]);
            $ventasPorMes = $stmt->fetchAll();
        }
    }
} catch (PDOException $e) {
    $error = 'No se pudo cargar el panel. Revisa la conexión a la base de datos.';
}

require_once __DIR__ . '/../includes/adminlte_layout.php';
panel_adminlte_header('Resumen de tu tienda', 'dashboard');
$esPremium = ((int) ($planActual['estadisticas'] ?? 0) === 1);
?>

<p class="text-muted mb-3">
    Hola, <strong><?php echo e($usuario['nombre']); ?></strong>. Aquí tienes el resumen de tu negocio en Cañete.
</p>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle mr-1"></i> <?php echo e($error); ?>
    </div>
<?php endif; ?>

<?php if ($tienda): ?>
    <div class="card card-outline card-success mb-4">
        <div class="card-body py-3">
            <div class="d-flex flex-wrap align-items-center">
                <div class="mr-3 mb-2 mb-md-0">
                    <i class="fas fa-store text-success mr-1"></i>
                    <strong><?php echo e($tienda['nombre_comercial']); ?></strong>
                </div>
                <span class="badge <?php echo panel_adminlte_estado_badge($tienda['estado']); ?> mr-2 mb-2 mb-md-0">
                    <?php echo e(ucfirst($tienda['estado'])); ?>
                </span>
                <span class="badge badge-plan-<?php echo e($planActual['codigo']); ?> mr-3 mb-2 mb-md-0">
                    Plan <?php echo e($planActual['nombre']); ?>
                </span>
                <div class="ml-md-auto">
                    <a class="btn btn-outline-primary btn-sm mr-1"
                       href="<?php echo BASE_URL; ?>/emprendedor/plan.php">
                        <i class="fas fa-crown mr-1"></i> Mi plan
                    </a>
                    <a class="btn btn-outline-success btn-sm"
                       href="<?php echo BASE_URL; ?>/emprendedor/tienda.php">
                        <i class="fas fa-edit mr-1"></i> Editar mi tienda
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3 class="text-truncate"><?php echo formatear_precio($ventas); ?></h3>
                <p>Ventas totales</p>
            </div>
            <div class="icon"><i class="fas fa-chart-line"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3><?php echo $numPedidos; ?></h3>
                <p>Pedidos recibidos</p>
            </div>
            <div class="icon"><i class="fas fa-receipt"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3><?php echo $numProductos; ?></h3>
                <p>Productos publicados</p>
            </div>
            <div class="icon"><i class="fas fa-box-open"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3><?php echo $esPremium ? $visitasTienda : count($stockBajo); ?></h3>
                <p><?php echo $esPremium ? 'Visitas a tu tienda' : 'Productos con stock bajo'; ?></p>
            </div>
            <div class="icon">
                <i class="fas <?php echo $esPremium ? 'fa-eye' : 'fa-exclamation-triangle'; ?>"></i>
            </div>
        </div>
    </div>
</div>

<!-- Sección Estadísticas (Solo Premium) -->
<?php if ($esPremium): ?>
    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-chart-bar mr-1 text-success"></i> Ventas por mes (últimos 6 meses)
                    </h3>
                    <div class="card-tools">
                        <span class="badge badge-plan-premium">Premium</span>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="chartVentasMes" height="140"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-chart-pie mr-1 text-primary"></i> Top productos vendidos
                    </h3>
                </div>
                <div class="card-body">
                    <canvas id="chartTopProductos" height="190"></canvas>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card border-warning mb-4">
        <div class="card-body text-center py-4">
            <div class="mb-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning text-dark"
                      style="width: 52px; height: 52px;">
                    <i class="fas fa-lock fa-lg"></i>
                </span>
            </div>
            <h3 class="h5 font-weight-bold mb-1">Estadísticas avanzadas bloqueadas</h3>
            <p class="small text-muted mx-auto mb-3" style="max-width: 520px;">
                Desbloquea gráficos de ventas por mes, productos más vendidos y contador de visitas a tu tienda
                pasando al <strong>Plan Premium</strong>.
            </p>
            <a href="<?php echo BASE_URL; ?>/emprendedor/plan.php" class="btn btn-warning font-weight-bold btn-sm px-4">
                <i class="fas fa-crown mr-1"></i> Pasar a Premium
            </a>
        </div>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-star mr-1 text-warning"></i> Productos más vendidos
                </h3>
            </div>
            <div class="card-body p-0">
                <?php if (empty($topProductos)): ?>
                    <p class="text-muted p-3 mb-0">Todavía no tienes ventas.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($topProductos as $tp): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo e($tp['nombre']); ?>
                                <span class="badge badge-light">
                                    <?php echo (int) $tp['vendidos']; ?> vendidos
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-exclamation-triangle mr-1 text-danger"></i> Alerta de stock bajo
                </h3>
            </div>
            <div class="card-body p-0">
                <?php if (empty($stockBajo)): ?>
                    <p class="text-muted p-3 mb-0">Todo tu stock está en orden.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($stockBajo as $p): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo e($p['nombre']); ?>
                                <span class="badge badge-danger">
                                    <?php echo (int) $p['stock']; ?> restantes
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="card-footer">
                        <a href="<?php echo BASE_URL; ?>/emprendedor/productos.php">
                            Actualizar stock
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-receipt mr-1"></i> Pedidos recientes
        </h3>
        <div class="card-tools">
            <a class="btn btn-tool" href="<?php echo BASE_URL; ?>/emprendedor/pedidos.php"
               title="Ver todos los pedidos">
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($pedidosRecientes)): ?>
            <p class="text-muted p-3 mb-0">Aún no has recibido pedidos.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Pedido</th>
                            <th>Cliente</th>
                            <th>Fecha</th>
                            <th>Total</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pedidosRecientes as $p): ?>
                            <tr>
                                <td class="font-weight-bold">#<?php echo (int) $p['id']; ?></td>
                                <td><?php echo e($p['cliente']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($p['fecha'])); ?></td>
                                <td><?php echo formatear_precio((float) $p['total']); ?></td>
                                <td>
                                    <span class="badge <?php echo panel_adminlte_estado_badge($p['estado']); ?>">
                                        <?php echo e(estados_pedido()[$p['estado']] ?? $p['estado']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$extraScripts = '';
if ($esPremium) {
    $mesesLabels = json_encode(array_column($ventasPorMes, 'mes'), JSON_UNESCAPED_UNICODE);
    $mesesValores = json_encode(array_map('floatval', array_column($ventasPorMes, 'total_mes')));
    $topLabels = json_encode(array_column($topProductos, 'nombre'), JSON_UNESCAPED_UNICODE);
    $topValores = json_encode(array_map('intval', array_column($topProductos, 'vendidos')));

    $extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
    (function () {
        var ctxVentas = document.getElementById("chartVentasMes");
        if (ctxVentas) {
            new Chart(ctxVentas, {
                type: "bar",
                data: {
                    labels: ' . $mesesLabels . ',
                    datasets: [{
                        label: "Ventas (S/)",
                        data: ' . $mesesValores . ',
                        backgroundColor: "rgba(22, 163, 74, 0.75)",
                        borderColor: "#16A34A",
                        borderWidth: 1,
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }
        var ctxTop = document.getElementById("chartTopProductos");
        if (ctxTop) {
            new Chart(ctxTop, {
                type: "doughnut",
                data: {
                    labels: ' . $topLabels . ',
                    datasets: [{
                        data: ' . $topValores . ',
                        backgroundColor: ["#0B2545", "#16A34A", "#F59E0B", "#2563EB", "#10B981"]
                    }]
                },
                options: { responsive: true }
            });
        }
    })();
    </script>';
}
panel_adminlte_footer($extraScripts);
?>
