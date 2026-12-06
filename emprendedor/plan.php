<?php
/**
 * emprendedor/plan.php
 * ------------------------------------------------------------------
 * Gestión de plan del emprendedor: plan actual, fecha de vencimiento,
 * comparativa de planes y cambio mediante pago simulado.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['emprendedor']);

$usuario = usuario_actual();
$error = '';
$tienda = null;
$planActual = planes_catalogo_defecto()[0];
$planes = planes_catalogo_defecto();
$numProductos = 0;
$historialSuscripciones = [];

try {
    $pdo = getConexion();
    verificar_vencimiento_planes($pdo);
    $tienda = tienda_de_usuario($pdo, (int) $usuario['id']);

    if (!$tienda) {
        $error = 'Tu cuenta no tiene una tienda asociada.';
    } else {
        $tiendaId = (int) $tienda['id'];
        $planes = obtener_planes($pdo);
        $planActual = plan_de_tienda($pdo, $tienda);

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM productos WHERE tienda_id = ?');
        $stmt->execute([$tiendaId]);
        $numProductos = (int) $stmt->fetchColumn();

        // Procesar cambio de plan (pago simulado).
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            verificar_csrf();

            $nuevoPlanId = (int) ($_POST['plan_id'] ?? 0);
            $metodoPago  = trim($_POST['metodo_simulado'] ?? 'Yape / Plin simulado');

            $planDestino = null;
            foreach ($planes as $pl) {
                if ((int) $pl['id'] === $nuevoPlanId) {
                    $planDestino = $pl;
                    break;
                }
            }

            if (!$planDestino) {
                $_SESSION['error'] = 'El plan seleccionado no es válido.';
                redirigir(BASE_URL . '/emprendedor/plan.php');
            } elseif ((int) $planDestino['id'] === (int) $planActual['id']) {
                $_SESSION['error'] = 'Ya te encuentras en el plan ' . $planDestino['nombre'] . '.';
                redirigir(BASE_URL . '/emprendedor/plan.php');
            } else {
                $pdo->beginTransaction();
                try {
                    $esGratis = ((float) $planDestino['precio'] <= 0);
                    $fechaInicio = date('Y-m-d');
                    $fechaFin = $esGratis ? null : date('Y-m-d', strtotime('+30 days'));

                    // Cerramos suscripciones activas previas.
                    $stmt = $pdo->prepare(
                        "UPDATE suscripciones SET estado = 'cancelada'
                         WHERE tienda_id = ? AND estado = 'activa'"
                    );
                    $stmt->execute([$tiendaId]);

                    // Actualizamos el plan en la tienda.
                    $stmt = $pdo->prepare(
                        'UPDATE tiendas SET plan_id = ?, plan_inicio = ?, plan_fin = ?
                         WHERE id = ?'
                    );
                    $stmt->execute([
                        (int) $planDestino['id'],
                        $esGratis ? null : $fechaInicio,
                        $fechaFin,
                        $tiendaId,
                    ]);

                    // Si el plan es de pago (o también registramos el movimiento simulado), guardamos en suscripciones.
                    if (!$esGratis) {
                        $stmt = $pdo->prepare(
                            "INSERT INTO suscripciones
                                (tienda_id, plan_id, monto, estado, fecha_inicio, fecha_fin, metodo)
                             VALUES (?, ?, ?, 'activa', ?, ?, 'simulado')"
                        );
                        $stmt->execute([
                            $tiendaId,
                            (int) $planDestino['id'],
                            (float) $planDestino['precio'],
                            $fechaInicio,
                            $fechaFin,
                        ]);
                    }

                    $pdo->commit();
                    $_SESSION['mensaje'] = $esGratis
                        ? 'Has cambiado tu plan a Gratis.'
                        : '¡Pago simulado exitoso! Tu tienda ahora cuenta con el Plan ' . $planDestino['nombre'] . ' por 30 días.';
                    redirigir(BASE_URL . '/emprendedor/plan.php');
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error = 'No se pudo actualizar tu plan. Intenta de nuevo.';
                }
            }
        }

        // Historial de suscripciones.
        $stmt = $pdo->prepare(
            'SELECT s.*, p.nombre AS plan_nombre
             FROM suscripciones s
             JOIN planes p ON p.id = s.plan_id
             WHERE s.tienda_id = ?
             ORDER BY s.id DESC
             LIMIT 15'
        );
        $stmt->execute([$tiendaId]);
        $historialSuscripciones = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $error = 'No se pudo cargar la información de planes. Revisa la base de datos.';
}

require_once __DIR__ . '/../includes/adminlte_layout.php';
panel_adminlte_header('Mi plan y suscripción', 'plan');
?>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<?php if ($tienda): ?>
    <?php
    $limiteTxt = $planActual['max_productos'] === null
        ? 'Ilimitados'
        : $numProductos . ' / ' . (int) $planActual['max_productos'] . ' productos';
    ?>
    <div class="card card-outline card-success mb-4">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge badge-plan-<?php echo e($planActual['codigo']); ?> mr-2">
                            Plan <?php echo e($planActual['nombre']); ?>
                        </span>
                        <span class="small text-muted">
                            <?php if (!empty($tienda['plan_fin']) && $planActual['codigo'] !== 'gratis'): ?>
                                Vigente hasta el <strong><?php echo date('d/m/Y', strtotime($tienda['plan_fin'])); ?></strong>
                            <?php else: ?>
                                Sin fecha de vencimiento
                            <?php endif; ?>
                        </span>
                    </div>
                    <h2 class="h4 font-weight-bold mb-1"><?php echo e($tienda['nombre_comercial']); ?></h2>
                    <p class="small text-muted mb-0">
                        Uso de catálogo: <strong><?php echo e($limiteTxt); ?></strong> ·
                        <?php echo e($planActual['descripcion']); ?>
                    </p>
                </div>
                <div class="col-md-4 text-md-right mt-3 mt-md-0">
                    <div class="h3 font-weight-bold text-success mb-0">
                        <?php echo (float) $planActual['precio'] > 0 ? formatear_precio((float) $planActual['precio']) . '/mes' : 'Gratis'; ?>
                    </div>
                    <small class="text-muted">Suscripción mensual (prototipo)</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <?php foreach ($planes as $pl): ?>
            <?php
            $esActual = ((int) $pl['id'] === (int) $planActual['id']);
            $codigo = $pl['codigo'];
            $beneficios = [];
            if ($codigo === 'gratis') {
                $beneficios = [
                    'Máximo 10 productos activos',
                    'Listado estándar en el portal',
                    'Gestión de pedidos y stock',
                ];
            } elseif ($codigo === 'impulso') {
                $beneficios = [
                    'Máximo 30 productos activos',
                    'Apareces en "Destacados"',
                    'Prioridad sobre el plan Gratis',
                    'Insignia "Destacado" en tarjetas',
                ];
            } else {
                $beneficios = [
                    'Productos ilimitados',
                    'Banner destacado en portada',
                    'Insignia exclusiva "Premium"',
                    'Estadísticas y gráficos Chart.js',
                    'Soporte prioritario',
                ];
            }
            ?>
            <div class="col-md-4 mb-4">
                <div class="card h-100 <?php echo $esActual ? 'border border-success shadow' : ''; ?>">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title font-weight-bold"><?php echo e($pl['nombre']); ?></h3>
                        <?php if ($esActual): ?>
                            <span class="badge badge-success ml-auto">Actual</span>
                        <?php elseif ($codigo === 'premium'): ?>
                            <span class="badge badge-plan-premium ml-auto">Más completo</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <div class="mb-3">
                            <span class="h2 font-weight-bold">
                                <?php echo (float) $pl['precio'] > 0 ? formatear_precio((float) $pl['precio']) : 'S/ 0.00'; ?>
                            </span>
                            <span class="text-muted small">/ mes</span>
                        </div>
                        <p class="small text-muted"><?php echo e($pl['descripcion']); ?></p>
                        <ul class="list-unstyled small mb-4">
                            <?php foreach ($beneficios as $ben): ?>
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success mr-1"></i> <?php echo e($ben); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <div class="mt-auto">
                            <?php if ($esActual): ?>
                                <button type="button" class="btn btn-outline-secondary btn-block" disabled>
                                    Plan vigente
                                </button>
                            <?php else: ?>
                                <button type="button"
                                        class="btn <?php echo $codigo === 'gratis' ? 'btn-outline-secondary' : 'btn-success'; ?> btn-block"
                                        data-toggle="modal"
                                        data-target="#modalPagoSimulado"
                                        data-plan-id="<?php echo (int) $pl['id']; ?>"
                                        data-plan-nombre="<?php echo e($pl['nombre']); ?>"
                                        data-plan-precio="<?php echo e(formatear_precio((float) $pl['precio'])); ?>"
                                        data-plan-gratis="<?php echo (float) $pl['precio'] <= 0 ? '1' : '0'; ?>">
                                    <?php echo (float) $pl['precio'] <= 0 ? 'Volver a Gratis' : 'Elegir ' . e($pl['nombre']); ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-history mr-1"></i> Historial de suscripciones</h3>
        </div>
        <div class="card-body p-0">
            <?php if (empty($historialSuscripciones)): ?>
                <p class="text-muted p-4 mb-0 text-center">
                    Aún no registras suscripciones de pago.
                </p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Plan</th>
                                <th>Monto</th>
                                <th>Vigencia</th>
                                <th>Método</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historialSuscripciones as $s): ?>
                                <tr>
                                    <td class="font-weight-bold"><?php echo e($s['plan_nombre']); ?></td>
                                    <td><?php echo formatear_precio((float) $s['monto']); ?></td>
                                    <td>
                                        <?php echo date('d/m/Y', strtotime($s['fecha_inicio'])); ?>
                                        al <?php echo date('d/m/Y', strtotime($s['fecha_fin'])); ?>
                                    </td>
                                    <td>
                                        <?php echo $s['metodo'] === 'manual_admin' ? 'Asignado por admin' : 'Pago simulado'; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo panel_adminlte_estado_badge($s['estado']); ?>">
                                            <?php echo e(ucfirst($s['estado'])); ?>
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

    <!-- Modal Pago Simulado -->
    <div class="modal fade" id="modalPagoSimulado" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="border-radius: 16px; overflow: hidden;">
                <form method="post" action="<?php echo BASE_URL; ?>/emprendedor/plan.php">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="plan_id" id="modalPlanId" value="">

                    <div class="modal-header bg-light">
                        <h5 class="modal-title font-weight-bold">
                            <i class="fas fa-credit-card text-success mr-1"></i> Pago simulado (prototipo)
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            Estás a punto de cambiar al plan <strong id="modalPlanNombre"></strong>
                            (<strong id="modalPlanPrecio"></strong>).
                        </p>

                        <div id="bloqueMetodoSimulado">
                            <div class="form-group">
                                <label for="metodo_simulado" class="small font-weight-bold">Método demostrativo</label>
                                <select class="custom-select" id="metodo_simulado" name="metodo_simulado">
                                    <option value="Yape / Plin simulado">Yape / Plin (simulado)</option>
                                    <option value="Tarjeta débito/crédito simulada">Tarjeta Visa / Mastercard (simulada)</option>
                                </select>
                            </div>
                            <div class="alert alert-info small mb-0">
                                <i class="fas fa-info-circle mr-1"></i>
                                Prototipo académico: no se realiza ningún cobro real. El plan quedará activo por 30 días.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success btn-sm px-4">
                            <i class="fas fa-check mr-1"></i> Confirmar cambio de plan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
$scriptModal = <<<'HTML'
<script>
$('#modalPagoSimulado').on('show.bs.modal', function (event) {
    var boton = $(event.relatedTarget);
    var id = boton.data('plan-id');
    var nombre = boton.data('plan-nombre');
    var precio = boton.data('plan-precio');
    var esGratis = String(boton.data('plan-gratis')) === '1';

    $('#modalPlanId').val(id);
    $('#modalPlanNombre').text(nombre);
    $('#modalPlanPrecio').text(esGratis ? 'S/ 0.00' : precio + '/mes');
    $('#bloqueMetodoSimulado').toggle(!esGratis);
});
</script>
HTML;
panel_adminlte_footer($scriptModal);
?>
