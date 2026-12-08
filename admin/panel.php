<?php
/**
 * admin/panel.php - Dashboard principal del administrador
 * ------------------------------------------------------------------
 * Enfocado en plataforma: emprendedores, clientes, tiendas activas,
 * solicitudes pendientes, suscripciones del mes y gráficos Chart.js.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['admin']);

$admin = usuario_actual();
$error = '';

$totales = [
    'emprendedores' => 0,
    'clientes' => 0,
    'tiendas_activas' => 0,
    'solicitudes_pendientes' => 0,
    'ingresos_mes' => 0.0,
];
$solicitudesPendientes = [];
$ultimosUsuarios = [];
$ultimosEmprendimientos = [];

$chartRegistros = ['labels' => [], 'clientes' => [], 'emprendedores' => []];
$chartPlanes = ['labels' => [], 'totales' => []];
$chartCategorias = ['labels' => [], 'totales' => []];
$chartDistritos = ['labels' => [], 'totales' => []];

try {
    $pdo = getConexion();
    verificar_vencimiento_planes($pdo);

    // Acciones rápidas sobre solicitudes pendientes desde el dashboard.
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        verificar_csrf();

        $tiendaId = (int) ($_POST['tienda_id'] ?? 0);
        $accion   = $_POST['accion'] ?? '';
        $motivo   = trim($_POST['motivo_rechazo'] ?? '');

        if ($tiendaId <= 0) {
            $_SESSION['error'] = 'Tienda no válida.';
        } elseif ($accion === 'aprobar') {
            resolver_solicitud_tienda($pdo, $tiendaId, 'aprobada', (int) $admin['id']);
            $_SESSION['mensaje'] = 'Solicitud aprobada. La tienda ya está activa en el portal.';
        } elseif ($accion === 'en_revision') {
            resolver_solicitud_tienda($pdo, $tiendaId, 'en_revision', (int) $admin['id']);
            $_SESSION['mensaje'] = 'Solicitud marcada como "En revisión".';
        } elseif ($accion === 'rechazar') {
            if ($motivo === '') {
                $_SESSION['error'] = 'Indica el motivo del rechazo para que el emprendedor pueda corregirlo.';
            } else {
                resolver_solicitud_tienda($pdo, $tiendaId, 'rechazada', (int) $admin['id'], $motivo);
                $_SESSION['mensaje'] = 'Solicitud rechazada con el motivo indicado.';
            }
        } else {
            $_SESSION['error'] = 'Acción no válida.';
        }

        redirigir(BASE_URL . '/admin/panel.php');
    }

    // KPIs principales.
    $totales['emprendedores'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM usuarios WHERE rol = 'emprendedor'"
    )->fetchColumn();
    $totales['clientes'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM usuarios WHERE rol = 'cliente'"
    )->fetchColumn();
    $totales['tiendas_activas'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM tiendas WHERE estado = 'activa'"
    )->fetchColumn();
    $totales['solicitudes_pendientes'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM tiendas WHERE estado = 'pendiente'"
    )->fetchColumn();
    $totales['ingresos_mes'] = (float) $pdo->query(
        "SELECT COALESCE(SUM(monto), 0)
         FROM suscripciones
         WHERE estado IN ('activa', 'vencida')
           AND EXTRACT(YEAR FROM fecha_inicio) = EXTRACT(YEAR FROM CURRENT_DATE)
           AND EXTRACT(MONTH FROM fecha_inicio) = EXTRACT(MONTH FROM CURRENT_DATE)"
    )->fetchColumn();

    // Solicitudes pendientes.
    $solicitudesPendientes = $pdo->query(
        "SELECT t.id AS tienda_id, t.nombre_comercial, t.rubro, t.distrito, t.telefono, t.descripcion,
                t.fecha_registro, u.nombre AS emprendedor, u.correo,
                COALESCE(pl.nombre, 'Gratis') AS plan_nombre,
                COALESCE(s.estado, 'enviada') AS estado_solicitud,
                COALESCE(s.fecha_envio, t.fecha_registro) AS fecha_envio
         FROM tiendas t
         JOIN usuarios u ON u.id = t.usuario_id
         LEFT JOIN planes pl ON pl.id = t.plan_id
         LEFT JOIN solicitudes_tienda s ON s.id = (
             SELECT s2.id FROM solicitudes_tienda s2
             WHERE s2.tienda_id = t.id ORDER BY s2.id DESC LIMIT 1
         )
         WHERE t.estado = 'pendiente'
         ORDER BY fecha_envio ASC"
    )->fetchAll();

    // Últimos usuarios registrados.
    $ultimosUsuarios = $pdo->query(
        'SELECT id, nombre, correo, rol, estado, fecha_registro
         FROM usuarios
         ORDER BY fecha_registro DESC, id DESC
         LIMIT 6'
    )->fetchAll();

    // Últimos emprendimientos.
    $ultimosEmprendimientos = $pdo->query(
        "SELECT t.id, t.nombre_comercial, t.rubro, t.distrito, t.estado, t.fecha_registro,
                COALESCE(pl.nombre, 'Gratis') AS plan_nombre,
                COALESCE(pl.codigo, 'gratis') AS plan_codigo
         FROM tiendas t
         LEFT JOIN planes pl ON pl.id = t.plan_id
         ORDER BY t.fecha_registro DESC, t.id DESC
         LIMIT 6"
    )->fetchAll();

    // Gráfico 1: Registros por mes (clientes vs emprendedores).
    $filasReg = $pdo->query(
        "SELECT to_char(fecha_registro, 'YYYY-MM') AS mes,
                SUM(CASE WHEN rol = 'cliente' THEN 1 ELSE 0 END) AS clientes,
                SUM(CASE WHEN rol = 'emprendedor' THEN 1 ELSE 0 END) AS emprendedores
         FROM usuarios
         WHERE rol IN ('cliente', 'emprendedor')
           AND fecha_registro >= (CURRENT_DATE - INTERVAL '6 months')
         GROUP BY to_char(fecha_registro, 'YYYY-MM')
         ORDER BY mes ASC"
    )->fetchAll();
    foreach ($filasReg as $fr) {
        $chartRegistros['labels'][] = $fr['mes'];
        $chartRegistros['clientes'][] = (int) $fr['clientes'];
        $chartRegistros['emprendedores'][] = (int) $fr['emprendedores'];
    }

    // Gráfico 2: Tiendas por plan (dona).
    $filasPlanes = $pdo->query(
        "SELECT COALESCE(pl.nombre, 'Gratis') AS plan_nombre, COUNT(*) AS total
         FROM tiendas t
         LEFT JOIN planes pl ON pl.id = t.plan_id
         GROUP BY COALESCE(pl.nombre, 'Gratis')
         ORDER BY total DESC"
    )->fetchAll();
    foreach ($filasPlanes as $fp) {
        $chartPlanes['labels'][] = $fp['plan_nombre'];
        $chartPlanes['totales'][] = (int) $fp['total'];
    }

    // Gráfico 3: Emprendimientos por categoría (rubro).
    $filasCat = $pdo->query(
        "SELECT COALESCE(NULLIF(rubro, ''), 'Sin rubro') AS rubro, COUNT(*) AS total
         FROM tiendas
         GROUP BY COALESCE(NULLIF(rubro, ''), 'Sin rubro')
         ORDER BY total DESC
         LIMIT 8"
    )->fetchAll();
    foreach ($filasCat as $fc) {
        $chartCategorias['labels'][] = $fc['rubro'];
        $chartCategorias['totales'][] = (int) $fc['total'];
    }

    // Gráfico 4: Emprendimientos por distrito.
    $filasDist = $pdo->query(
        "SELECT distrito, COUNT(*) AS total
         FROM tiendas
         GROUP BY distrito
         ORDER BY total DESC
         LIMIT 8"
    )->fetchAll();
    foreach ($filasDist as $fd) {
        $chartDistritos['labels'][] = $fd['distrito'];
        $chartDistritos['totales'][] = (int) $fd['total'];
    }
} catch (PDOException $e) {
    $error = 'No se pudo cargar el resumen. Revisa la conexión a la base de datos.';
}

require_once __DIR__ . '/../includes/adminlte_layout.php';
panel_adminlte_header('Resumen de plataforma', 'panel');
?>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<!-- Tarjetas KPI -->
<div class="row">
    <div class="col-xl col-md-4 col-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3><?php echo $totales['emprendedores']; ?></h3>
                <p>Emprendedores</p>
            </div>
            <div class="icon"><i class="fas fa-user-tie"></i></div>
            <a href="<?php echo BASE_URL; ?>/admin/usuarios.php?rol=emprendedor" class="small-box-footer">
                Ver listado <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>

    <div class="col-xl col-md-4 col-6">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3><?php echo $totales['clientes']; ?></h3>
                <p>Clientes registrados</p>
            </div>
            <div class="icon"><i class="fas fa-users"></i></div>
            <a href="<?php echo BASE_URL; ?>/admin/usuarios.php?rol=cliente" class="small-box-footer">
                Ver clientes <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>

    <div class="col-xl col-md-4 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3><?php echo $totales['tiendas_activas']; ?></h3>
                <p>Tiendas activas</p>
            </div>
            <div class="icon"><i class="fas fa-store"></i></div>
            <a href="<?php echo BASE_URL; ?>/admin/tiendas.php" class="small-box-footer">
                Gestionar tiendas <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>

    <div class="col-xl col-md-6 col-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3><?php echo $totales['solicitudes_pendientes']; ?></h3>
                <p>Solicitudes pendientes</p>
            </div>
            <div class="icon"><i class="fas fa-clipboard-check"></i></div>
            <a href="<?php echo BASE_URL; ?>/admin/solicitudes.php" class="small-box-footer">
                Revisar historial <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>

    <div class="col-xl col-md-6 col-12">
        <div class="small-box bg-secondary">
            <div class="inner">
                <h3 class="text-truncate"><?php echo formatear_precio($totales['ingresos_mes']); ?></h3>
                <p>Suscripciones del mes</p>
            </div>
            <div class="icon"><i class="fas fa-crown"></i></div>
            <a href="<?php echo BASE_URL; ?>/admin/tiendas.php" class="small-box-footer">
                Planes de tiendas <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
</div>

<!-- Gráficos Chart.js -->
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-chart-line mr-1 text-primary"></i> Registros por mes (clientes vs emprendedores)
                </h3>
            </div>
            <div class="card-body">
                <canvas id="chartRegistrosMes" height="125"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-chart-pie mr-1 text-warning"></i> Tiendas por plan
                </h3>
            </div>
            <div class="card-body">
                <canvas id="chartTiendasPlan" height="225"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-tags mr-1 text-success"></i> Emprendimientos por categoría
                </h3>
            </div>
            <div class="card-body">
                <canvas id="chartCategorias" height="165"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-map-marker-alt mr-1 text-danger"></i> Emprendimientos por distrito
                </h3>
            </div>
            <div class="card-body">
                <canvas id="chartDistritos" height="165"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Solicitudes pendientes -->
<div class="card card-outline card-warning">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-clipboard-check mr-1"></i> Solicitudes pendientes de aprobación
        </h3>
        <div class="card-tools">
            <a href="<?php echo BASE_URL; ?>/admin/solicitudes.php" class="btn btn-tool">
                Ver historial completo <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($solicitudesPendientes)): ?>
            <p class="text-muted text-center p-4 mb-0">
                No hay solicitudes pendientes en este momento.
            </p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Negocio</th>
                            <th>Emprendedor</th>
                            <th>Rubro / Distrito</th>
                            <th>Plan</th>
                            <th>Estado</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($solicitudesPendientes as $sol): ?>
                            <tr>
                                <td class="font-weight-bold"><?php echo e($sol['nombre_comercial']); ?></td>
                                <td>
                                    <?php echo e($sol['emprendedor']); ?>
                                    <div class="small text-muted"><?php echo e($sol['correo']); ?></div>
                                </td>
                                <td>
                                    <?php echo e($sol['rubro']); ?>
                                    <div class="small text-muted"><?php echo e($sol['distrito']); ?></div>
                                </td>
                                <td><span class="badge badge-light"><?php echo e($sol['plan_nombre']); ?></span></td>
                                <td>
                                    <span class="badge <?php echo panel_adminlte_estado_badge($sol['estado_solicitud']); ?>">
                                        <?php echo e(ucfirst(str_replace('_', ' ', $sol['estado_solicitud']))); ?>
                                    </span>
                                </td>
                                <td class="text-right">
                                    <button type="button" class="btn btn-outline-info btn-sm mb-1"
                                            data-toggle="modal" data-target="#modalDetalleSolicitud"
                                            data-negocio="<?php echo e($sol['nombre_comercial']); ?>"
                                            data-emprendedor="<?php echo e($sol['emprendedor']); ?>"
                                            data-correo="<?php echo e($sol['correo']); ?>"
                                            data-telefono="<?php echo e($sol['telefono'] ?: 'No indicado'); ?>"
                                            data-rubro="<?php echo e($sol['rubro']); ?>"
                                            data-distrito="<?php echo e($sol['distrito']); ?>"
                                            data-plan="<?php echo e($sol['plan_nombre']); ?>"
                                            data-descripcion="<?php echo e($sol['descripcion'] ?: 'Sin descripción'); ?>"
                                            data-fecha="<?php echo date('d/m/Y H:i', strtotime($sol['fecha_envio'])); ?>">
                                        <i class="fas fa-eye"></i> Detalle
                                    </button>

                                    <form method="post" action="<?php echo BASE_URL; ?>/admin/panel.php" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                        <input type="hidden" name="tienda_id" value="<?php echo (int) $sol['tienda_id']; ?>">
                                        <input type="hidden" name="accion" value="aprobar">
                                        <button class="btn btn-success btn-sm mb-1" type="submit">
                                            <i class="fas fa-check"></i> Aprobar
                                        </button>
                                    </form>

                                    <button type="button" class="btn btn-outline-danger btn-sm mb-1"
                                            data-toggle="modal" data-target="#modalRechazarSolicitud"
                                            data-tienda-id="<?php echo (int) $sol['tienda_id']; ?>"
                                            data-negocio="<?php echo e($sol['nombre_comercial']); ?>">
                                        <i class="fas fa-times"></i> Rechazar
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Últimos usuarios y últimos emprendimientos -->
<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-user-plus mr-1"></i> Últimos usuarios registrados</h3>
                <div class="card-tools">
                    <a href="<?php echo BASE_URL; ?>/admin/usuarios.php" class="btn btn-tool">Ver todos</a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Rol</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ultimosUsuarios)): ?>
                                <tr><td colspan="3" class="text-center text-muted p-4">Sin registros.</td></tr>
                            <?php else: ?>
                                <?php foreach ($ultimosUsuarios as $u): ?>
                                    <tr>
                                        <td>
                                            <div class="font-weight-bold"><?php echo e($u['nombre']); ?></div>
                                            <div class="small text-muted"><?php echo e($u['correo']); ?></div>
                                        </td>
                                        <td><span class="badge badge-light"><?php echo e(ucfirst($u['rol'])); ?></span></td>
                                        <td class="small"><?php echo date('d/m/Y', strtotime($u['fecha_registro'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-store mr-1"></i> Últimos emprendimientos</h3>
                <div class="card-tools">
                    <a href="<?php echo BASE_URL; ?>/admin/tiendas.php" class="btn btn-tool">Ver todas</a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Negocio</th>
                                <th>Plan</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ultimosEmprendimientos)): ?>
                                <tr><td colspan="3" class="text-center text-muted p-4">Sin tiendas.</td></tr>
                            <?php else: ?>
                                <?php foreach ($ultimosEmprendimientos as $emp): ?>
                                    <tr>
                                        <td>
                                            <div class="font-weight-bold"><?php echo e($emp['nombre_comercial']); ?></div>
                                            <div class="small text-muted">
                                                <?php echo e($emp['rubro']); ?> · <?php echo e($emp['distrito']); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-plan-<?php echo e($emp['plan_codigo']); ?>">
                                                <?php echo e($emp['plan_nombre']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo panel_adminlte_estado_badge($emp['estado']); ?>">
                                                <?php echo e(ucfirst($emp['estado'])); ?>
                                            </span>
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
</div>

<!-- Modal Detalle -->
<div class="modal fade" id="modalDetalleSolicitud" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-weight-bold" id="detNegocio">Detalle de solicitud</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body small">
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-muted">Emprendedor</dt>
                    <dd class="col-sm-8" id="detEmprendedor"></dd>
                    <dt class="col-sm-4 text-muted">Correo</dt>
                    <dd class="col-sm-8" id="detCorreo"></dd>
                    <dt class="col-sm-4 text-muted">Teléfono</dt>
                    <dd class="col-sm-8" id="detTelefono"></dd>
                    <dt class="col-sm-4 text-muted">Rubro</dt>
                    <dd class="col-sm-8" id="detRubro"></dd>
                    <dt class="col-sm-4 text-muted">Distrito</dt>
                    <dd class="col-sm-8" id="detDistrito"></dd>
                    <dt class="col-sm-4 text-muted">Plan inicial</dt>
                    <dd class="col-sm-8" id="detPlan"></dd>
                    <dt class="col-sm-4 text-muted">Fecha envío</dt>
                    <dd class="col-sm-8" id="detFecha"></dd>
                    <dt class="col-sm-4 text-muted">Descripción</dt>
                    <dd class="col-sm-8 mb-0" id="detDescripcion"></dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Rechazar -->
<div class="modal fade" id="modalRechazarSolicitud" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <form method="post" action="<?php echo BASE_URL; ?>/admin/panel.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="accion" value="rechazar">
                <input type="hidden" name="tienda_id" id="rejTiendaId" value="">

                <div class="modal-header bg-light">
                    <h5 class="modal-title font-weight-bold text-danger">
                        <i class="fas fa-times-circle mr-1"></i> Rechazar solicitud
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">
                        Indica el motivo del rechazo para <strong id="rejNegocio"></strong>. El emprendedor verá este mensaje y podrá corregir sus datos.
                    </p>
                    <div class="form-group mb-0">
                        <label for="motivo_rechazo" class="small font-weight-bold">Motivo de rechazo</label>
                        <textarea class="form-control" id="motivo_rechazo" name="motivo_rechazo" rows="3"
                                  placeholder="Ej. Completa una descripción más clara de tus productos o verifica el número telefónico."
                                  required></textarea>
                    </div>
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
$jsonReg = json_encode($chartRegistros, JSON_UNESCAPED_UNICODE);
$jsonPlanes = json_encode($chartPlanes, JSON_UNESCAPED_UNICODE);
$jsonCats = json_encode($chartCategorias, JSON_UNESCAPED_UNICODE);
$jsonDists = json_encode($chartDistritos, JSON_UNESCAPED_UNICODE);

$scriptsPanel = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
$("#modalDetalleSolicitud").on("show.bs.modal", function (e) {
    var b = $(e.relatedTarget);
    $("#detNegocio").text(b.data("negocio"));
    $("#detEmprendedor").text(b.data("emprendedor"));
    $("#detCorreo").text(b.data("correo"));
    $("#detTelefono").text(b.data("telefono"));
    $("#detRubro").text(b.data("rubro"));
    $("#detDistrito").text(b.data("distrito"));
    $("#detPlan").text(b.data("plan"));
    $("#detFecha").text(b.data("fecha"));
    $("#detDescripcion").text(b.data("descripcion"));
});
$("#modalRechazarSolicitud").on("show.bs.modal", function (e) {
    var b = $(e.relatedTarget);
    $("#rejTiendaId").val(b.data("tienda-id"));
    $("#rejNegocio").text(b.data("negocio"));
    $("#motivo_rechazo").val("");
});

(function () {
    var reg = ' . $jsonReg . ';
    var planes = ' . $jsonPlanes . ';
    var cats = ' . $jsonCats . ';
    var dists = ' . $jsonDists . ';

    var elReg = document.getElementById("chartRegistrosMes");
    if (elReg) {
        new Chart(elReg, {
            type: "bar",
            data: {
                labels: reg.labels,
                datasets: [
                    { label: "Clientes", data: reg.clientes, backgroundColor: "rgba(11, 37, 69, 0.8)", borderRadius: 6 },
                    { label: "Emprendedores", data: reg.emprendedores, backgroundColor: "rgba(22, 163, 74, 0.85)", borderRadius: 6 }
                ]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }

    var elPlanes = document.getElementById("chartTiendasPlan");
    if (elPlanes) {
        new Chart(elPlanes, {
            type: "doughnut",
            data: {
                labels: planes.labels,
                datasets: [{ data: planes.totales, backgroundColor: ["#CBD5E1", "#0B2545", "#F59E0B"] }]
            },
            options: { responsive: true }
        });
    }

    var elCats = document.getElementById("chartCategorias");
    if (elCats) {
        new Chart(elCats, {
            type: "bar",
            data: {
                labels: cats.labels,
                datasets: [{ label: "Tiendas", data: cats.totales, backgroundColor: "rgba(22, 163, 74, 0.8)", borderRadius: 6 }]
            },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }

    var elDists = document.getElementById("chartDistritos");
    if (elDists) {
        new Chart(elDists, {
            type: "bar",
            data: {
                labels: dists.labels,
                datasets: [{ label: "Tiendas", data: dists.totales, backgroundColor: "rgba(29, 78, 137, 0.85)", borderRadius: 6 }]
            },
            options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });
    }
})();
</script>';

panel_adminlte_footer($scriptsPanel);
?>
