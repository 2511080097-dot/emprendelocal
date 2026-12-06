<?php
/**
 * Opiniones que los clientes dejaron a las tiendas.
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['admin']);

$error = '';
$opiniones = [];
$resumen = ['cantidad' => 0, 'promedio' => 0.0];

try {
    $pdo = getConexion();
    $resumen = $pdo->query(
        'SELECT COUNT(*) AS cantidad, COALESCE(AVG(puntuacion), 0) AS promedio
         FROM calificaciones'
    )->fetch();

    $opiniones = $pdo->query(
        'SELECT c.id, c.puntuacion, c.comentario, c.fecha,
                u.nombre AS cliente, t.nombre_comercial AS tienda
         FROM calificaciones c
         JOIN usuarios u ON u.id = c.cliente_id
         JOIN tiendas t ON t.id = c.tienda_id
         ORDER BY c.fecha DESC
         LIMIT 200'
    )->fetchAll();
} catch (PDOException $e) {
    $error = 'No se pudieron cargar las opiniones. Revisa la conexión a la base de datos.';
}

require_once __DIR__ . '/../includes/adminlte_layout.php';
panel_adminlte_header('Opiniones y calificaciones', 'calificaciones');
?>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-warning"><i class="fas fa-star"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Calificación promedio</span>
                <span class="info-box-number">
                    <?php echo number_format((float) $resumen['promedio'], 1); ?> / 5
                </span>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-info"><i class="fas fa-comment-dots"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Opiniones recibidas</span>
                <span class="info-box-number"><?php echo (int) $resumen['cantidad']; ?></span>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Opiniones recientes</h3>
        <div class="card-tools">
            <span class="badge badge-info"><?php echo count($opiniones); ?> mostradas</span>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($opiniones)): ?>
            <p class="text-center text-muted p-4 mb-0">Todavía no hay opiniones registradas.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Tienda</th>
                            <th>Cliente</th>
                            <th>Calificación</th>
                            <th>Comentario</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($opiniones as $opinion): ?>
                            <tr>
                                <td class="font-weight-bold"><?php echo e($opinion['tienda']); ?></td>
                                <td><?php echo e($opinion['cliente']); ?></td>
                                <td>
                                    <span class="text-warning">
                                        <?php echo (int) $opinion['puntuacion']; ?> / 5
                                        <i class="fas fa-star"></i>
                                    </span>
                                </td>
                                <td><?php echo e($opinion['comentario'] ?? ''); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($opinion['fecha'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <div class="card-footer text-muted small">
        Por rendimiento, se muestran como máximo las 200 opiniones más recientes.
    </div>
</div>

<?php panel_adminlte_footer(); ?>
