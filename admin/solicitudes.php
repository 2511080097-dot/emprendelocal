<?php
/**
 * admin/solicitudes.php
 * ------------------------------------------------------------------
 * Historial completo de solicitudes de emprendedores con filtros por
 * estado (enviada, en_revision, aprobada, rechazada) y acciones.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['admin']);

$admin = usuario_actual();
$error = '';
$solicitudes = [];

$estadosValidos = [
    'enviada'     => 'Enviada',
    'en_revision' => 'En revisión',
    'aprobada'    => 'Aprobada',
    'rechazada'   => 'Rechazada',
];
$filtroEstado = is_string($_GET['estado'] ?? null) ? $_GET['estado'] : '';
if (!isset($estadosValidos[$filtroEstado])) {
    $filtroEstado = '';
}

try {
    $pdo = getConexion();

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        verificar_csrf();

        $tiendaId = (int) ($_POST['tienda_id'] ?? 0);
        $accion   = $_POST['accion'] ?? '';
        $motivo   = trim($_POST['motivo_rechazo'] ?? '');

        if ($tiendaId <= 0) {
            $_SESSION['error'] = 'Tienda no válida.';
        } elseif ($accion === 'aprobar') {
            resolver_solicitud_tienda($pdo, $tiendaId, 'aprobada', (int) $admin['id']);
            $_SESSION['mensaje'] = 'Solicitud aprobada y tienda activada.';
        } elseif ($accion === 'en_revision') {
            resolver_solicitud_tienda($pdo, $tiendaId, 'en_revision', (int) $admin['id']);
            $_SESSION['mensaje'] = 'Solicitud marcada como "En revisión".';
        } elseif ($accion === 'rechazar') {
            if ($motivo === '') {
                $_SESSION['error'] = 'Debes indicar un motivo de rechazo.';
            } else {
                resolver_solicitud_tienda($pdo, $tiendaId, 'rechazada', (int) $admin['id'], $motivo);
                $_SESSION['mensaje'] = 'Solicitud rechazada.';
            }
        } else {
            $_SESSION['error'] = 'Acción no válida.';
        }

        redirigir(BASE_URL . '/admin/solicitudes.php' . ($filtroEstado !== '' ? '?estado=' . urlencode($filtroEstado) : ''));
    }

    $sql = "SELECT s.id, s.tienda_id, s.estado, s.motivo_rechazo, s.fecha_envio, s.fecha_revision,
                   t.nombre_comercial, t.rubro, t.distrito, t.telefono, t.descripcion,
                   u.nombre AS emprendedor, u.correo,
                   COALESCE(pl.nombre, 'Gratis') AS plan_nombre,
                   rev.nombre AS revisor_nombre
            FROM solicitudes_tienda s
            JOIN tiendas t ON t.id = s.tienda_id
            JOIN usuarios u ON u.id = t.usuario_id
            LEFT JOIN planes pl ON pl.id = t.plan_id
            LEFT JOIN usuarios rev ON rev.id = s.revisado_por";
    $params = [];

    if ($filtroEstado !== '') {
        $sql .= ' WHERE s.estado = ?';
        $params[] = $filtroEstado;
    }
    $sql .= " ORDER BY CASE s.estado WHEN 'enviada' THEN 1 WHEN 'en_revision' THEN 2 WHEN 'rechazada' THEN 3 WHEN 'aprobada' THEN 4 ELSE 5 END, s.fecha_envio DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $solicitudes = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'No se pudieron cargar las solicitudes. Revisa la conexión a la base de datos.';
}

require_once __DIR__ . '/../includes/adminlte_layout.php';
panel_adminlte_header('Solicitudes de emprendimientos', 'solicitudes');
?>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Filtrar por estado</h3>
    </div>
    <div class="card-body">
        <div class="nav nav-pills flex-wrap">
            <a class="nav-link mr-1 mb-1 <?php echo $filtroEstado === '' ? 'active' : ''; ?>"
               href="<?php echo BASE_URL; ?>/admin/solicitudes.php">Todas</a>
            <?php foreach ($estadosValidos as $clave => $texto): ?>
                <a class="nav-link mr-1 mb-1 <?php echo $filtroEstado === $clave ? 'active' : ''; ?>"
                   href="<?php echo BASE_URL; ?>/admin/solicitudes.php?estado=<?php echo e($clave); ?>">
                    <?php echo e($texto); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-clipboard-list mr-1"></i> Historial de solicitudes</h3>
        <div class="card-tools">
            <span class="badge badge-info"><?php echo count($solicitudes); ?> registros</span>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Negocio</th>
                        <th>Emprendedor</th>
                        <th>Rubro / Distrito</th>
                        <th>Enviada</th>
                        <th>Estado</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($solicitudes)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted p-4">
                                No hay solicitudes con ese estado.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($solicitudes as $sol): ?>
                            <tr>
                                <td>
                                    <div class="font-weight-bold"><?php echo e($sol['nombre_comercial']); ?></div>
                                    <div class="small text-muted">Plan: <?php echo e($sol['plan_nombre']); ?></div>
                                </td>
                                <td>
                                    <?php echo e($sol['emprendedor']); ?>
                                    <div class="small text-muted"><?php echo e($sol['correo']); ?></div>
                                </td>
                                <td>
                                    <?php echo e($sol['rubro']); ?>
                                    <div class="small text-muted"><?php echo e($sol['distrito']); ?></div>
                                </td>
                                <td class="small">
                                    <?php echo date('d/m/Y H:i', strtotime($sol['fecha_envio'])); ?>
                                    <?php if (!empty($sol['revisor_nombre'])): ?>
                                        <div class="text-muted">Rev: <?php echo e($sol['revisor_nombre']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?php echo panel_adminlte_estado_badge($sol['estado']); ?>">
                                        <?php echo e($estadosValidos[$sol['estado']] ?? $sol['estado']); ?>
                                    </span>
                                    <?php if ($sol['estado'] === 'rechazada' && !empty($sol['motivo_rechazo'])): ?>
                                        <div class="small text-danger mt-1" style="max-width: 220px;">
                                            <?php echo e($sol['motivo_rechazo']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right">
                                    <button type="button" class="btn btn-outline-info btn-sm mb-1"
                                            data-toggle="modal" data-target="#modalDetalleSol"
                                            data-negocio="<?php echo e($sol['nombre_comercial']); ?>"
                                            data-emprendedor="<?php echo e($sol['emprendedor']); ?>"
                                            data-correo="<?php echo e($sol['correo']); ?>"
                                            data-telefono="<?php echo e($sol['telefono'] ?: 'No indicado'); ?>"
                                            data-rubro="<?php echo e($sol['rubro']); ?>"
                                            data-distrito="<?php echo e($sol['distrito']); ?>"
                                            data-descripcion="<?php echo e($sol['descripcion'] ?: 'Sin descripción'); ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>

                                    <?php if ($sol['estado'] === 'enviada'): ?>
                                        <form method="post" action="<?php echo BASE_URL; ?>/admin/solicitudes.php<?php echo $filtroEstado !== '' ? '?estado=' . e($filtroEstado) : ''; ?>" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                            <input type="hidden" name="tienda_id" value="<?php echo (int) $sol['tienda_id']; ?>">
                                            <input type="hidden" name="accion" value="en_revision">
                                            <button class="btn btn-outline-primary btn-sm mb-1" type="submit" title="Marcar en revisión">
                                                <i class="fas fa-search"></i> En revisión
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($sol['estado'] !== 'aprobada'): ?>
                                        <form method="post" action="<?php echo BASE_URL; ?>/admin/solicitudes.php<?php echo $filtroEstado !== '' ? '?estado=' . e($filtroEstado) : ''; ?>" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                            <input type="hidden" name="tienda_id" value="<?php echo (int) $sol['tienda_id']; ?>">
                                            <input type="hidden" name="accion" value="aprobar">
                                            <button class="btn btn-success btn-sm mb-1" type="submit">
                                                <i class="fas fa-check"></i> Aprobar
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($sol['estado'] !== 'rechazada'): ?>
                                        <button type="button" class="btn btn-outline-danger btn-sm mb-1"
                                                data-toggle="modal" data-target="#modalRechazarSol"
                                                data-tienda-id="<?php echo (int) $sol['tienda_id']; ?>"
                                                data-negocio="<?php echo e($sol['nombre_comercial']); ?>">
                                            <i class="fas fa-times"></i> Rechazar
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detalle -->
<div class="modal fade" id="modalDetalleSol" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-weight-bold" id="solDetNegocio">Detalle</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body small">
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-muted">Emprendedor</dt>
                    <dd class="col-sm-8" id="solDetEmprendedor"></dd>
                    <dt class="col-sm-4 text-muted">Correo</dt>
                    <dd class="col-sm-8" id="solDetCorreo"></dd>
                    <dt class="col-sm-4 text-muted">Teléfono</dt>
                    <dd class="col-sm-8" id="solDetTelefono"></dd>
                    <dt class="col-sm-4 text-muted">Rubro</dt>
                    <dd class="col-sm-8" id="solDetRubro"></dd>
                    <dt class="col-sm-4 text-muted">Distrito</dt>
                    <dd class="col-sm-8" id="solDetDistrito"></dd>
                    <dt class="col-sm-4 text-muted">Descripción</dt>
                    <dd class="col-sm-8 mb-0" id="solDetDescripcion"></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<!-- Modal Rechazar -->
<div class="modal fade" id="modalRechazarSol" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <form method="post" action="<?php echo BASE_URL; ?>/admin/solicitudes.php<?php echo $filtroEstado !== '' ? '?estado=' . e($filtroEstado) : ''; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="accion" value="rechazar">
                <input type="hidden" name="tienda_id" id="solRejTiendaId" value="">

                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-danger">Rechazar solicitud</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">
                        Motivo de rechazo para <strong id="solRejNegocio"></strong>:
                    </p>
                    <textarea class="form-control" name="motivo_rechazo" id="solMotivoRechazo" rows="3" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-sm">Confirmar rechazo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extra = '<script>
$("#modalDetalleSol").on("show.bs.modal", function (e) {
    var b = $(e.relatedTarget);
    $("#solDetNegocio").text(b.data("negocio"));
    $("#solDetEmprendedor").text(b.data("emprendedor"));
    $("#solDetCorreo").text(b.data("correo"));
    $("#solDetTelefono").text(b.data("telefono"));
    $("#solDetRubro").text(b.data("rubro"));
    $("#solDetDistrito").text(b.data("distrito"));
    $("#solDetDescripcion").text(b.data("descripcion"));
});
$("#modalRechazarSol").on("show.bs.modal", function (e) {
    var b = $(e.relatedTarget);
    $("#solRejTiendaId").val(b.data("tienda-id"));
    $("#solRejNegocio").text(b.data("negocio"));
    $("#solMotivoRechazo").val("");
});
</script>';
panel_adminlte_footer($extra);
?>
