<?php
/**
 * Vista global de las promociones creadas por las tiendas.
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['admin']);

$error = '';
$promociones = [];
$resumen = ['vigentes' => 0, 'programadas' => 0, 'inactivas' => 0];

try {
    $pdo = getConexion();
    $resumen = $pdo->query(
        "SELECT
            SUM(CASE WHEN activo = 1 AND CURRENT_DATE BETWEEN fecha_inicio AND fecha_fin THEN 1 ELSE 0 END) AS vigentes,
            SUM(CASE WHEN activo = 1 AND CURRENT_DATE < fecha_inicio THEN 1 ELSE 0 END) AS programadas,
            SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END) AS inactivas
         FROM promociones"
    )->fetch();

    $promociones = $pdo->query(
        "SELECT pr.id, pr.titulo, pr.descuento, pr.fecha_inicio, pr.fecha_fin, pr.activo,
                t.nombre_comercial AS tienda,
                CASE
                    WHEN pr.activo = 0 THEN 'inactiva'
                    WHEN CURRENT_DATE < pr.fecha_inicio THEN 'programada'
                    WHEN CURRENT_DATE > pr.fecha_fin THEN 'vencida'
                    ELSE 'vigente'
                END AS estado
         FROM promociones pr
         JOIN tiendas t ON t.id = pr.tienda_id
         ORDER BY pr.fecha_inicio DESC
         LIMIT 200"
    )->fetchAll();
} catch (PDOException $e) {
    $error = 'No se pudieron cargar las promociones. Revisa la conexión a la base de datos.';
}

require_once __DIR__ . '/../includes/adminlte_layout.php';
panel_adminlte_header('Promociones de las tiendas', 'promociones');
?>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4">
        <div class="small-box bg-success">
            <div class="inner">
                <h3><?php echo (int) ($resumen['vigentes'] ?? 0); ?></h3>
                <p>Vigentes hoy</p>
            </div>
            <div class="icon"><i class="fas fa-tags"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="small-box bg-info">
            <div class="inner">
                <h3><?php echo (int) ($resumen['programadas'] ?? 0); ?></h3>
                <p>Programadas</p>
            </div>
            <div class="icon"><i class="fas fa-calendar-alt"></i></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="small-box bg-secondary">
            <div class="inner">
                <h3><?php echo (int) ($resumen['inactivas'] ?? 0); ?></h3>
                <p>Desactivadas</p>
            </div>
            <div class="icon"><i class="fas fa-ban"></i></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Promociones registradas</h3>
        <div class="card-tools">
            <span class="badge badge-info"><?php echo count($promociones); ?> mostradas</span>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Promoción</th>
                        <th>Tienda</th>
                        <th>Descuento</th>
                        <th>Vigencia</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($promociones)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted p-4">
                                Todavía no hay promociones registradas.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($promociones as $promocion): ?>
                            <?php
                            $claseEstado = [
                                'vigente' => 'badge-success',
                                'programada' => 'badge-info',
                                'vencida' => 'badge-secondary',
                                'inactiva' => 'badge-dark',
                            ][$promocion['estado']] ?? 'badge-light';
                            ?>
                            <tr>
                                <td class="font-weight-bold"><?php echo e($promocion['titulo']); ?></td>
                                <td><?php echo e($promocion['tienda']); ?></td>
                                <td><?php echo number_format((float) $promocion['descuento'], 0); ?>%</td>
                                <td>
                                    <?php echo date('d/m/Y', strtotime($promocion['fecha_inicio'])); ?>
                                    <span class="text-muted">a</span>
                                    <?php echo date('d/m/Y', strtotime($promocion['fecha_fin'])); ?>
                                </td>
                                <td>
                                    <span class="badge <?php echo $claseEstado; ?>">
                                        <?php echo e(ucfirst($promocion['estado'])); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer text-muted small">
        Esta sección permite supervisar las promociones. Su creación y edición corresponden a cada tienda.
    </div>
</div>

<?php panel_adminlte_footer(); ?>
