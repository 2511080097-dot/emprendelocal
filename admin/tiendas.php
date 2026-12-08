<?php
/**
 * admin/tiendas.php
 * ------------------------------------------------------------------
 * Administración de tiendas, aprobación y asignación de planes.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['admin']);

$admin = usuario_actual();
$error = '';
$pendientes = [];
$tiendas = [];
$planes = planes_catalogo_defecto();

try {
    $pdo = getConexion();
    verificar_vencimiento_planes($pdo);
    $planes = obtener_planes($pdo);

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        verificar_csrf();

        $tiendaId = (int) ($_POST['tienda_id'] ?? 0);
        $accion   = $_POST['accion'] ?? '';

        if ($tiendaId <= 0) {
            $_SESSION['error'] = 'Tienda no válida.';
        } elseif ($accion === 'aprobar') {
            resolver_solicitud_tienda($pdo, $tiendaId, 'aprobada', (int) $admin['id']);
            $_SESSION['mensaje'] = 'Tienda aprobada y activada.';
        } elseif ($accion === 'activar' || $accion === 'desactivar') {
            $nuevoEstado = $accion === 'activar' ? 'activa' : 'inactiva';
            $stmt = $pdo->prepare('UPDATE tiendas SET estado = ? WHERE id = ?');
            $stmt->execute([$nuevoEstado, $tiendaId]);
            $_SESSION['mensaje'] = $nuevoEstado === 'activa' ? 'Tienda activada.' : 'Tienda desactivada.';
        } elseif ($accion === 'cambiar_plan') {
            $nuevoPlanId = (int) ($_POST['plan_id'] ?? 0);
            $planDestino = null;
            foreach ($planes as $pl) {
                if ((int) $pl['id'] === $nuevoPlanId) {
                    $planDestino = $pl;
                    break;
                }
            }
            if (!$planDestino) {
                $_SESSION['error'] = 'El plan seleccionado no es válido.';
            } else {
                $pdo->beginTransaction();
                try {
                    $esGratis = ((float) $planDestino['precio'] <= 0);
                    $inicio = date('Y-m-d');
                    $fin = $esGratis ? null : date('Y-m-d', strtotime('+30 days'));

                    $stmt = $pdo->prepare(
                        "UPDATE suscripciones SET estado = 'cancelada'
                         WHERE tienda_id = ? AND estado = 'activa'"
                    );
                    $stmt->execute([$tiendaId]);

                    $stmt = $pdo->prepare(
                        'UPDATE tiendas SET plan_id = ?, plan_inicio = ?, plan_fin = ? WHERE id = ?'
                    );
                    $stmt->execute([$nuevoPlanId, $esGratis ? null : $inicio, $fin, $tiendaId]);

                    if (!$esGratis) {
                        $stmt = $pdo->prepare(
                            "INSERT INTO suscripciones
                                (tienda_id, plan_id, monto, estado, fecha_inicio, fecha_fin, metodo)
                             VALUES (?, ?, ?, 'activa', ?, ?, 'manual_admin')"
                        );
                        $stmt->execute([
                            $tiendaId,
                            $nuevoPlanId,
                            (float) $planDestino['precio'],
                            $inicio,
                            $fin,
                        ]);
                    }
                    $pdo->commit();
                    $_SESSION['mensaje'] = 'Plan actualizado a ' . $planDestino['nombre'] . '.';
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $_SESSION['error'] = 'No se pudo cambiar el plan.';
                }
            }
        } else {
            $_SESSION['error'] = 'Acción no válida.';
        }

        redirigir(BASE_URL . '/admin/tiendas.php');
    }

    $pendientes = $pdo->query(
        "SELECT t.id, t.nombre_comercial, t.rubro, t.distrito, t.fecha_registro,
                u.nombre AS emprendedor, u.correo
         FROM tiendas t
         JOIN usuarios u ON u.id = t.usuario_id
         WHERE t.estado = 'pendiente'
         ORDER BY t.fecha_registro ASC"
    )->fetchAll();

    $exprCodigo = sql_codigo_plan('t', 'pl');
    $tiendas = $pdo->query(
        "SELECT t.id, t.nombre_comercial, t.rubro, t.distrito, t.estado, t.plan_id, t.plan_fin,
                {$exprCodigo} AS plan_codigo,
                COALESCE(pl.nombre, 'Gratis') AS plan_nombre,
                u.nombre AS emprendedor, u.correo,
                (SELECT COUNT(*) FROM productos p WHERE p.tienda_id = t.id) AS num_productos
         FROM tiendas t
         JOIN usuarios u ON u.id = t.usuario_id
         LEFT JOIN planes pl ON pl.id = t.plan_id
         ORDER BY CASE t.estado WHEN 'pendiente' THEN 1 WHEN 'activa' THEN 2 WHEN 'inactiva' THEN 3 ELSE 4 END, t.nombre_comercial ASC"
    )->fetchAll();
} catch (PDOException $e) {
    $error = 'No se pudieron cargar las tiendas. Revisa la conexión a la base de datos.';
}

require_once __DIR__ . '/../includes/adminlte_layout.php';
panel_adminlte_header('Gestión de tiendas', 'tiendas');
?>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<div class="card card-outline card-warning">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-clipboard-check mr-1"></i> Pendientes de aprobación</h3>
        <div class="card-tools">
            <span class="badge badge-warning"><?php echo count($pendientes); ?> pendientes</span>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($pendientes)): ?>
            <p class="text-muted text-center p-4 mb-0">No hay tiendas pendientes.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Tienda</th>
                            <th>Emprendedor</th>
                            <th>Rubro / zona</th>
                            <th>Registro</th>
                            <th class="text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendientes as $tienda): ?>
                            <tr>
                                <td class="font-weight-bold"><?php echo e($tienda['nombre_comercial']); ?></td>
                                <td>
                                    <?php echo e($tienda['emprendedor']); ?>
                                    <div class="small text-muted"><?php echo e($tienda['correo']); ?></div>
                                </td>
                                <td>
                                    <?php echo e($tienda['rubro']); ?>
                                    <div class="small text-muted"><?php echo e($tienda['distrito']); ?></div>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($tienda['fecha_registro'])); ?></td>
                                <td class="text-right">
                                    <form method="post" action="<?php echo BASE_URL; ?>/admin/tiendas.php" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                        <input type="hidden" name="accion" value="aprobar">
                                        <input type="hidden" name="tienda_id" value="<?php echo (int) $tienda['id']; ?>">
                                        <button class="btn btn-success btn-sm" type="submit">
                                            <i class="fas fa-check mr-1"></i> Aprobar
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-store mr-1"></i> Todas las tiendas y planes</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Tienda</th>
                        <th>Emprendedor</th>
                        <th>Plan actual</th>
                        <th>Estado</th>
                        <th>Productos</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tiendas)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted p-4">No hay tiendas registradas.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tiendas as $tienda): ?>
                            <tr>
                                <td>
                                    <span class="font-weight-bold"><?php echo e($tienda['nombre_comercial']); ?></span>
                                    <div class="small text-muted">
                                        <?php echo e($tienda['rubro']); ?> · <?php echo e($tienda['distrito']); ?>
                                    </div>
                                </td>
                                <td>
                                    <?php echo e($tienda['emprendedor']); ?>
                                    <div class="small text-muted"><?php echo e($tienda['correo']); ?></div>
                                </td>
                                <td>
                                    <span class="badge badge-plan-<?php echo e($tienda['plan_codigo']); ?>">
                                        <?php echo e($tienda['plan_nombre']); ?>
                                    </span>
                                    <?php if (!empty($tienda['plan_fin']) && $tienda['plan_codigo'] !== 'gratis'): ?>
                                        <div class="small text-muted">
                                            Hasta <?php echo date('d/m/Y', strtotime($tienda['plan_fin'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?php echo panel_adminlte_estado_badge($tienda['estado']); ?>">
                                        <?php echo e(ucfirst($tienda['estado'])); ?>
                                    </span>
                                </td>
                                <td><?php echo (int) $tienda['num_productos']; ?></td>
                                <td class="text-right">
                                    <button type="button"
                                            class="btn btn-outline-primary btn-sm mb-1"
                                            data-toggle="modal" data-target="#modalCambiarPlan"
                                            data-tienda-id="<?php echo (int) $tienda['id']; ?>"
                                            data-tienda-nombre="<?php echo e($tienda['nombre_comercial']); ?>"
                                            data-plan-id="<?php echo (int) ($tienda['plan_id'] ?? 1); ?>">
                                        <i class="fas fa-crown"></i> Plan
                                    </button>

                                    <form method="post" action="<?php echo BASE_URL; ?>/admin/tiendas.php" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                        <input type="hidden" name="tienda_id" value="<?php echo (int) $tienda['id']; ?>">
                                        <?php if ($tienda['estado'] === 'pendiente'): ?>
                                            <input type="hidden" name="accion" value="aprobar">
                                            <button class="btn btn-success btn-sm mb-1" type="submit">Aprobar</button>
                                        <?php elseif ($tienda['estado'] === 'activa'): ?>
                                            <input type="hidden" name="accion" value="desactivar">
                                            <button class="btn btn-outline-danger btn-sm mb-1" type="submit">Desactivar</button>
                                        <?php else: ?>
                                            <input type="hidden" name="accion" value="activar">
                                            <button class="btn btn-outline-success btn-sm mb-1" type="submit">Activar</button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Cambiar Plan -->
<div class="modal fade" id="modalCambiarPlan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <form method="post" action="<?php echo BASE_URL; ?>/admin/tiendas.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="accion" value="cambiar_plan">
                <input type="hidden" name="tienda_id" id="planTiendaId" value="">

                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-crown text-warning mr-1"></i> Asignar plan
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">
                        Selecciona el plan para <strong id="planTiendaNombre"></strong>:
                    </p>
                    <div class="form-group mb-0">
                        <label for="planSelectId" class="small font-weight-bold">Plan</label>
                        <select class="custom-select" name="plan_id" id="planSelectId" required>
                            <?php foreach ($planes as $pl): ?>
                                <option value="<?php echo (int) $pl['id']; ?>">
                                    <?php echo e($pl['nombre']); ?>
                                    (<?php echo (float) $pl['precio'] > 0 ? formatear_precio((float) $pl['precio']) . '/mes' : 'Gratis'; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success btn-sm">Guardar plan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extra = <<<'HTML'
<script>
$('#modalCambiarPlan').on('show.bs.modal', function (e) {
    var b = $(e.relatedTarget);
    $('#planTiendaId').val(b.data('tienda-id'));
    $('#planTiendaNombre').text(b.data('tienda-nombre'));
    $('#planSelectId').val(b.data('plan-id'));
});
</script>
HTML;
panel_adminlte_footer($extra);
?>
