<?php
/**
 * emprendedor/tienda.php
 * ------------------------------------------------------------------
 * Ver y completar los datos de MI tienda: nombre comercial,
 * descripción, rubro, distrito y logo.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['emprendedor']);

$usuario = usuario_actual();
$error = '';
$errores = [];

$tienda = null;

try {
    $pdo = getConexion();
    $tienda = tienda_de_usuario($pdo, (int) $usuario['id']);

    if (!$tienda) {
        $error = 'Tu cuenta no tiene una tienda asociada.';
    } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        verificar_csrf();

        $nombreComercial = trim($_POST['nombre_comercial'] ?? '');
        $descripcion     = trim($_POST['descripcion'] ?? '');
        $rubro           = trim($_POST['rubro'] ?? '');
        $distrito        = trim($_POST['distrito'] ?? '');

        if (mb_strlen($nombreComercial) < 3) {
            $errores[] = 'El nombre comercial debe tener al menos 3 caracteres.';
        }
        if ($rubro === '') {
            $errores[] = 'Selecciona el rubro de tu tienda.';
        }
        if ($distrito === '') {
            $errores[] = 'Indica el distrito o zona.';
        }

        if (empty($errores)) {
            try {
                // Si subieron un logo nuevo, lo guardamos; si no, conservamos el anterior.
                $nuevoLogo = subir_imagen($_FILES['logo'] ?? [], 'tienda');
                $logoFinal = $nuevoLogo ?? $tienda['logo'];

                $stmt = $pdo->prepare(
                    'UPDATE tiendas
                     SET nombre_comercial = ?, descripcion = ?, rubro = ?, distrito = ?, logo = ?
                     WHERE id = ? AND usuario_id = ?'
                );
                $stmt->execute([
                    $nombreComercial,
                    $descripcion,
                    $rubro,
                    $distrito,
                    $logoFinal,
                    (int) $tienda['id'],
                    (int) $usuario['id'],
                ]);

                $_SESSION['mensaje'] = 'Datos de la tienda actualizados.';
                redirigir(BASE_URL . '/emprendedor/tienda.php');
            } catch (RuntimeException $e) {
                $errores[] = $e->getMessage();
            } catch (PDOException $e) {
                $errores[] = 'No se pudieron guardar los datos. Intenta de nuevo.';
            }
        }
    }
} catch (PDOException $e) {
    $error = 'No se pudo cargar la tienda. Revisa la conexión a la base de datos.';
}

require_once __DIR__ . '/../includes/adminlte_layout.php';
panel_adminlte_header('Mi tienda', 'tienda');
?>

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

<?php if ($tienda): ?>
    <div class="d-flex flex-wrap align-items-center mb-3">
        <span class="badge <?php echo panel_adminlte_estado_badge($tienda['estado']); ?> mr-3 mb-2">
            <?php echo e(ucfirst($tienda['estado'])); ?>
        </span>
        <?php if ($tienda['estado'] === 'activa'): ?>
            <a class="small mb-2" target="_blank"
               href="<?php echo BASE_URL; ?>/tienda.php?id=<?php echo (int) $tienda['id']; ?>">
                Ver mi tienda en el portal <i class="fas fa-external-link-alt"></i>
            </a>
        <?php endif; ?>
    </div>

    <?php if ($tienda['estado'] === 'pendiente'): ?>
        <div class="alert alert-warning">
            <i class="fas fa-hourglass-half mr-1"></i>
            Tu tienda está pendiente de aprobación. Completa tus datos mientras esperas.
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Datos de la tienda</h3>
        </div>
        <div class="card-body">
            <form method="post" enctype="multipart/form-data"
                  action="<?php echo BASE_URL; ?>/emprendedor/tienda.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

                <div class="row">
                    <div class="col-md-8 form-group">
                        <label for="nombre_comercial">Nombre comercial</label>
                        <input type="text" class="form-control" id="nombre_comercial"
                               name="nombre_comercial"
                               value="<?php echo e($tienda['nombre_comercial']); ?>" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="rubro">Rubro</label>
                        <select class="custom-select" id="rubro" name="rubro" required>
                            <?php
                            $rubros = ['Ropa y moda', 'Belleza', 'Tecnología', 'Alimentos',
                                       'Hogar', 'Librería', 'Otros'];
                            foreach ($rubros as $r):
                            ?>
                                <option value="<?php echo e($r); ?>"
                                    <?php echo $tienda['rubro'] === $r ? 'selected' : ''; ?>>
                                    <?php echo e($r); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea class="form-control" id="descripcion" name="descripcion"
                              rows="3"><?php echo e($tienda['descripcion']); ?></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="distrito">Distrito / zona</label>
                        <input type="text" class="form-control" id="distrito" name="distrito"
                               value="<?php echo e($tienda['distrito']); ?>" required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="logo">Logo (JPG, PNG o WEBP, máximo 2 MB)</label>
                        <input type="file" class="form-control" id="logo" name="logo"
                               accept=".jpg,.jpeg,.png,.webp">
                    </div>
                </div>

                <div class="form-group">
                    <img src="<?php echo e(url_imagen($tienda['logo'])); ?>"
                         width="90" height="90" class="rounded-circle"
                         style="object-fit: cover;" alt="Logo actual">
                    <span class="small text-muted ml-2">Logo actual</span>
                </div>

                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save mr-1"></i> Guardar cambios
                </button>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php panel_adminlte_footer(); ?>
