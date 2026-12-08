<?php
/**
 * Consulta y filtrado de las cuentas registradas.
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['admin']);

$error = '';
$usuarios = [];
$busqueda = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$filtroRol = is_string($_GET['rol'] ?? null) ? $_GET['rol'] : '';
$filtroEstado = is_string($_GET['estado'] ?? null) ? $_GET['estado'] : '';

if (!in_array($filtroRol, ['', 'cliente', 'emprendedor', 'admin'], true)) {
    $filtroRol = '';
}
if (!in_array($filtroEstado, ['', 'activo', 'inactivo'], true)) {
    $filtroEstado = '';
}

try {
    $pdo = getConexion();
    $sql = 'SELECT id, nombre, correo, rol, estado, fecha_registro FROM usuarios WHERE 1 = 1';
    $parametros = [];

    if ($busqueda !== '') {
        $sql .= ' AND (nombre ILIKE ? OR correo ILIKE ?)';
        $parametros[] = '%' . $busqueda . '%';
        $parametros[] = '%' . $busqueda . '%';
    }
    if ($filtroRol !== '') {
        $sql .= ' AND rol = ?';
        $parametros[] = $filtroRol;
    }
    if ($filtroEstado !== '') {
        $sql .= ' AND estado = ?';
        $parametros[] = $filtroEstado;
    }

    $sql .= ' ORDER BY fecha_registro DESC LIMIT 200';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    $usuarios = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'No se pudieron cargar los usuarios. Revisa la conexión a la base de datos.';
}

require_once __DIR__ . '/../includes/adminlte_layout.php';
panel_adminlte_header('Usuarios registrados', 'usuarios');
?>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-filter mr-1"></i> Buscar cuentas</h3>
    </div>
    <div class="card-body">
        <form method="get" action="<?php echo BASE_URL; ?>/admin/usuarios.php">
            <div class="form-row align-items-end">
                <div class="col-md-5 form-group">
                    <label for="q">Nombre o correo</label>
                    <input type="search" class="form-control" id="q" name="q"
                           value="<?php echo e($busqueda); ?>" placeholder="Buscar usuario...">
                </div>
                <div class="col-md-3 form-group">
                    <label for="rol">Rol</label>
                    <select class="custom-select" id="rol" name="rol">
                        <option value="">Todos los roles</option>
                        <option value="cliente" <?php echo $filtroRol === 'cliente' ? 'selected' : ''; ?>>Cliente</option>
                        <option value="emprendedor" <?php echo $filtroRol === 'emprendedor' ? 'selected' : ''; ?>>Emprendedor</option>
                        <option value="admin" <?php echo $filtroRol === 'admin' ? 'selected' : ''; ?>>Administrador</option>
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <label for="estado">Estado</label>
                    <select class="custom-select" id="estado" name="estado">
                        <option value="">Todos</option>
                        <option value="activo" <?php echo $filtroEstado === 'activo' ? 'selected' : ''; ?>>Activo</option>
                        <option value="inactivo" <?php echo $filtroEstado === 'inactivo' ? 'selected' : ''; ?>>Inactivo</option>
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <button class="btn btn-primary btn-block" type="submit">
                        <i class="fas fa-search mr-1"></i> Buscar
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Cuentas encontradas</h3>
        <div class="card-tools">
            <span class="badge badge-info"><?php echo count($usuarios); ?> mostradas</span>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Registro</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($usuarios)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted p-4">
                                No se encontraron cuentas con esos filtros.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($usuarios as $usuario): ?>
                            <tr>
                                <td class="font-weight-bold"><?php echo e($usuario['nombre']); ?></td>
                                <td><?php echo e($usuario['correo']); ?></td>
                                <td>
                                    <span class="badge badge-light"><?php echo e(ucfirst($usuario['rol'])); ?></span>
                                </td>
                                <td>
                                    <span class="badge <?php echo panel_adminlte_estado_badge($usuario['estado']); ?>">
                                        <?php echo e(ucfirst($usuario['estado'])); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($usuario['fecha_registro'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer text-muted small">
        Por rendimiento, se muestran como máximo 200 cuentas.
    </div>
</div>

<?php panel_adminlte_footer(); ?>
