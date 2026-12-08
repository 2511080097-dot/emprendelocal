<?php
/**
 * emprendedor/solicitud.php
 * ------------------------------------------------------------------
 * Seguimiento de la solicitud de registro del emprendedor con
 * línea de tiempo vertical: Enviada -> En revisión -> Aprobada/Rechazada.
 * Si fue rechazada, permite corregir los datos y reenviarla.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['emprendedor']);

$usuario = usuario_actual();
$error = '';
$errores = [];
$tienda = null;
$solicitud = null;

$rubrosDisponibles = [];
$distritos = distritos_canete();

try {
    $pdo = getConexion();
    $tienda = tienda_de_usuario($pdo, (int) $usuario['id']);

    $rubrosDisponibles = $pdo->query('SELECT nombre FROM categorias ORDER BY nombre ASC')->fetchAll(PDO::FETCH_COLUMN);
    if (empty($rubrosDisponibles)) {
        $rubrosDisponibles = ['Ropa y moda', 'Belleza', 'Tecnología', 'Alimentos', 'Hogar', 'Librería'];
    }
    if (!in_array('Otros', $rubrosDisponibles, true)) {
        $rubrosDisponibles[] = 'Otros';
    }

    if (!$tienda) {
        $error = 'Tu cuenta no tiene una tienda asociada.';
    } else {
        $solicitud = solicitud_de_tienda($pdo, (int) $tienda['id']);

        // Si es una tienda anterior a migracion_v2 sin registro en solicitudes_tienda, creamos uno lógico en memoria.
        if (!$solicitud) {
            $estadoFallback = $tienda['estado'] === 'activa'
                ? 'aprobada'
                : ($tienda['estado'] === 'inactiva' ? 'rechazada' : 'enviada');
            $solicitud = [
                'id'             => 0,
                'tienda_id'      => (int) $tienda['id'],
                'estado'         => $estadoFallback,
                'motivo_rechazo' => null,
                'fecha_envio'    => $tienda['fecha_registro'],
                'fecha_revision' => null,
                'revisor_nombre' => null,
            ];
        }

        // Reenvío tras rechazo.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['accion'] ?? '') === 'reenviar') {
            verificar_csrf();

            if ($solicitud['estado'] !== 'rechazada') {
                $errores[] = 'Solo puedes reenviar la solicitud cuando fue rechazada.';
            } else {
                $nombreComercial = trim($_POST['nombre_comercial'] ?? '');
                $rubro           = trim($_POST['rubro'] ?? '');
                $distrito        = trim($_POST['distrito'] ?? '');
                $telefono        = trim($_POST['telefono'] ?? '');
                $descripcion     = trim($_POST['descripcion'] ?? '');

                if (mb_strlen($nombreComercial) < 3) {
                    $errores[] = 'El nombre comercial debe tener al menos 3 caracteres.';
                }
                if ($rubro === '') {
                    $errores[] = 'Selecciona el rubro de tu tienda.';
                }
                if ($distrito === '') {
                    $errores[] = 'Selecciona tu distrito.';
                }
                if (preg_match('/\A[0-9]{9}\z/', $telefono) !== 1) {
                    $errores[] = 'El teléfono debe tener exactamente 9 dígitos numéricos.';
                }

                if (empty($errores)) {
                    $pdo->beginTransaction();
                    try {
                        $stmt = $pdo->prepare(
                            "UPDATE tiendas
                             SET nombre_comercial = ?, rubro = ?, distrito = ?, telefono = ?, descripcion = ?, estado = 'pendiente'
                             WHERE id = ? AND usuario_id = ?"
                        );
                        $stmt->execute([
                            $nombreComercial,
                            $rubro,
                            $distrito,
                            $telefono,
                            $descripcion,
                            (int) $tienda['id'],
                            (int) $usuario['id'],
                        ]);

                        if ((int) $solicitud['id'] > 0) {
                            $stmt = $pdo->prepare(
                                "UPDATE solicitudes_tienda
                                 SET estado = 'enviada', motivo_rechazo = NULL, fecha_envio = NOW(),
                                     fecha_revision = NULL, revisado_por = NULL
                                 WHERE id = ?"
                            );
                            $stmt->execute([(int) $solicitud['id']]);
                        } else {
                            $stmt = $pdo->prepare(
                                "INSERT INTO solicitudes_tienda (tienda_id, estado) VALUES (?, 'enviada')"
                            );
                            $stmt->execute([(int) $tienda['id']]);
                        }

                        $pdo->commit();
                        $_SESSION['mensaje'] = 'Tu solicitud corregida fue reenviada para revisión.';
                        redirigir(BASE_URL . '/emprendedor/solicitud.php');
                    } catch (PDOException $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        $errores[] = 'No se pudo reenviar la solicitud. Intenta de nuevo.';
                    }
                }
            }
        }
    }
} catch (PDOException $e) {
    $error = 'No se pudo cargar el estado de tu solicitud. Revisa la conexión a la base de datos.';
}

require_once __DIR__ . '/../includes/adminlte_layout.php';
panel_adminlte_header('Seguimiento de solicitud', 'solicitud');

$estadoSol = $solicitud['estado'] ?? 'enviada';
$paso1Ok = true;
$paso2Ok = in_array($estadoSol, ['en_revision', 'aprobada', 'rechazada'], true);
$paso3Ok = in_array($estadoSol, ['aprobada', 'rechazada'], true);
?>

<style>
.timeline-vertical {
    position: relative;
    padding-left: 2.25rem;
}
.timeline-vertical::before {
    content: "";
    position: absolute;
    left: 15px;
    top: 8px;
    bottom: 8px;
    width: 3px;
    background: #E2E8F0;
    border-radius: 999px;
}
.timeline-paso {
    position: relative;
    padding-bottom: 1.75rem;
}
.timeline-paso:last-child {
    padding-bottom: 0;
}
.timeline-punto {
    position: absolute;
    left: -2.25rem;
    top: 0;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 0.85rem;
    z-index: 2;
    box-shadow: 0 4px 10px rgba(15, 23, 42, 0.12);
}
</style>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<?php if (!empty($errores)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0 pl-3">
            <?php foreach ($errores as $msg): ?>
                <li><?php echo e($msg); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($tienda && $solicitud): ?>
    <?php if ($estadoSol === 'aprobada' && $tienda['estado'] === 'activa'): ?>
        <div class="alert alert-success shadow-sm d-flex flex-wrap align-items-center justify-content-between">
            <div>
                <i class="fas fa-check-circle mr-2"></i>
                <strong>¡Tu tienda fue aprobada!</strong> Ya tienes acceso completo a tu panel de emprendedor.
            </div>
            <a href="<?php echo BASE_URL; ?>/emprendedor/dashboard.php" class="btn btn-light btn-sm btn-ir-panel-completo font-weight-bold mt-2 mt-sm-0">
                Ir a mi panel completo <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
    <?php elseif ($estadoSol === 'rechazada'): ?>
        <div class="alert alert-danger shadow-sm">
            <h5 class="alert-heading font-weight-bold mb-1">
                <i class="fas fa-times-circle mr-1"></i> Tu solicitud requiere correcciones
            </h5>
            <p class="mb-0">
                <strong>Motivo indicado por administración:</strong>
                <?php echo e($solicitud['motivo_rechazo'] ?: 'Por favor verifica los datos de tu emprendimiento y vuelve a enviarla.'); ?>
            </p>
        </div>
    <?php else: ?>
        <div class="alert alert-warning shadow-sm d-flex flex-wrap align-items-center justify-content-between">
            <div>
                <i class="fas fa-hourglass-half mr-2"></i>
                <strong>Solicitud <?php echo $estadoSol === 'en_revision' ? 'en revisión' : 'enviada'; ?>.</strong>
                Mientras nuestro equipo valida tu emprendimiento, puedes consultar esta pantalla y elegir o revisar tu plan.
            </div>
            <a href="<?php echo BASE_URL; ?>/emprendedor/plan.php" class="btn btn-dark btn-sm mt-2 mt-sm-0">
                <i class="fas fa-crown mr-1 text-warning"></i> Ver mi plan
            </a>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-stream mr-1 text-success"></i> Línea de tiempo de tu solicitud
                    </h3>
                    <div class="card-tools">
                        <span class="badge <?php echo panel_adminlte_estado_badge($estadoSol); ?>">
                            <?php echo e(ucfirst(str_replace('_', ' ', $estadoSol))); ?>
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="timeline-vertical">
                        <!-- Paso 1: Enviada -->
                        <div class="timeline-paso">
                            <span class="timeline-punto bg-success">
                                <i class="fas fa-paper-plane"></i>
                            </span>
                            <h5 class="h6 font-weight-bold mb-1">1. Solicitud enviada</h5>
                            <p class="small text-muted mb-1">
                                Registramos la información de <strong><?php echo e($tienda['nombre_comercial']); ?></strong>.
                            </p>
                            <span class="small text-muted">
                                <i class="far fa-clock mr-1"></i>
                                <?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_envio'])); ?>
                            </span>
                        </div>

                        <!-- Paso 2: En revisión -->
                        <div class="timeline-paso">
                            <span class="timeline-punto <?php echo $paso2Ok ? 'bg-info' : 'bg-secondary'; ?>">
                                <i class="fas fa-search"></i>
                            </span>
                            <h5 class="h6 font-weight-bold mb-1">2. En revisión por el equipo</h5>
                            <p class="small text-muted mb-0">
                                <?php if ($estadoSol === 'en_revision'): ?>
                                    Un administrador está verificando tus datos en este momento.
                                <?php elseif ($paso3Ok): ?>
                                    Revisión completada<?php echo !empty($solicitud['revisor_nombre']) ? ' por ' . e($solicitud['revisor_nombre']) : ''; ?>.
                                <?php else: ?>
                                    Tu solicitud está en cola y pronto será revisada por administración.
                                <?php endif; ?>
                            </p>
                        </div>

                        <!-- Paso 3: Resultado -->
                        <div class="timeline-paso">
                            <?php
                            $puntoPaso3 = 'bg-secondary';
                            $iconoPaso3 = 'fa-hourglass';
                            $tituloPaso3 = '3. Aprobación final';
                            if ($estadoSol === 'aprobada') {
                                $puntoPaso3 = 'bg-success';
                                $iconoPaso3 = 'fa-check';
                                $tituloPaso3 = '3. Solicitud aprobada';
                            } elseif ($estadoSol === 'rechazada') {
                                $puntoPaso3 = 'bg-danger';
                                $iconoPaso3 = 'fa-times';
                                $tituloPaso3 = '3. Solicitud rechazada';
                            }
                            ?>
                            <span class="timeline-punto <?php echo $puntoPaso3; ?>">
                                <i class="fas <?php echo $iconoPaso3; ?>"></i>
                            </span>
                            <h5 class="h6 font-weight-bold mb-1"><?php echo e($tituloPaso3); ?></h5>
                            <p class="small text-muted mb-1">
                                <?php if ($estadoSol === 'aprobada'): ?>
                                    Tu tienda ya es visible para toda la comunidad de Cañete.
                                <?php elseif ($estadoSol === 'rechazada'): ?>
                                    Corrige la información observada en el formulario de abajo y vuelve a enviar tu solicitud.
                                <?php else: ?>
                                    Cuando sea aprobada se habilitarán Productos, Pedidos y Mi tienda.
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($solicitud['fecha_revision'])): ?>
                                <span class="small text-muted">
                                    <i class="far fa-calendar-check mr-1"></i>
                                    <?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_revision'])); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($estadoSol === 'rechazada'): ?>
                <div class="card card-outline card-danger">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-edit mr-1"></i> Corregir y reenviar solicitud
                        </h3>
                    </div>
                    <div class="card-body">
                        <form method="post" action="<?php echo BASE_URL; ?>/emprendedor/solicitud.php">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                            <input type="hidden" name="accion" value="reenviar">

                            <div class="form-row">
                                <div class="col-md-6 form-group">
                                    <label for="nombre_comercial">Nombre comercial</label>
                                    <input type="text" class="form-control" id="nombre_comercial" name="nombre_comercial"
                                           value="<?php echo e($tienda['nombre_comercial']); ?>" required>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="telefono">Celular / WhatsApp</label>
                                    <input type="tel" class="form-control" id="telefono" name="telefono"
                                           value="<?php echo e($tienda['telefono'] ?? ''); ?>"
                                           pattern="[0-9]{9}" minlength="9" maxlength="9" required>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="col-md-6 form-group">
                                    <label for="rubro">Rubro / categoría</label>
                                    <select class="custom-select" id="rubro" name="rubro" required>
                                        <?php foreach ($rubrosDisponibles as $r): ?>
                                            <option value="<?php echo e($r); ?>"
                                                <?php echo ($tienda['rubro'] ?? '') === $r ? 'selected' : ''; ?>>
                                                <?php echo e($r); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="distrito">Distrito</label>
                                    <select class="custom-select" id="distrito" name="distrito" required>
                                        <?php foreach ($distritos as $d): ?>
                                            <option value="<?php echo e($d); ?>"
                                                <?php echo ($tienda['distrito'] ?? '') === $d ? 'selected' : ''; ?>>
                                                <?php echo e($d); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="descripcion">Descripción del negocio</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" rows="3"><?php echo e($tienda['descripcion'] ?? ''); ?></textarea>
                            </div>

                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-paper-plane mr-1"></i> Corregir y reenviar solicitud
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-store mr-1 text-primary"></i> Resumen de tu negocio
                    </h3>
                </div>
                <div class="card-body">
                    <h4 class="h5 font-weight-bold mb-1"><?php echo e($tienda['nombre_comercial']); ?></h4>
                    <p class="small text-muted mb-3">
                        <i class="fas fa-tag mr-1"></i> <?php echo e($tienda['rubro']); ?>
                        · <i class="fas fa-map-marker-alt ml-1 mr-1"></i> <?php echo e($tienda['distrito']); ?>
                    </p>

                    <dl class="row small mb-0">
                        <dt class="col-sm-4 text-muted">Estado tienda</dt>
                        <dd class="col-sm-8">
                            <span class="badge <?php echo panel_adminlte_estado_badge($tienda['estado']); ?>">
                                <?php echo e(ucfirst($tienda['estado'])); ?>
                            </span>
                        </dd>
                        <dt class="col-sm-4 text-muted">Titular</dt>
                        <dd class="col-sm-8"><?php echo e($usuario['nombre']); ?></dd>
                        <dt class="col-sm-4 text-muted">Teléfono</dt>
                        <dd class="col-sm-8"><?php echo e($tienda['telefono'] ?? 'No indicado'); ?></dd>
                        <dt class="col-sm-4 text-muted">Descripción</dt>
                        <dd class="col-sm-8 mb-0"><?php echo e($tienda['descripcion'] ?: 'Sin descripción'); ?></dd>
                    </dl>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <span class="small text-muted">¿Quieres potenciar tu tienda?</span>
                    <a href="<?php echo BASE_URL; ?>/emprendedor/plan.php" class="btn btn-outline-success btn-sm">
                        Ver planes
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php panel_adminlte_footer(); ?>
