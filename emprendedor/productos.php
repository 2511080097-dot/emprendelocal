<?php
/**
 * emprendedor/productos.php
 * ------------------------------------------------------------------
 * Lista los productos de MI tienda. Permite:
 *   - ir a crear/editar un producto
 *   - activar o desactivar un producto
 *   - corregir el stock rápidamente (nunca menor que 0)
 *   - eliminar un producto (solo si no tiene pedidos)
 *
 * Todas las acciones verifican que el producto sea de mi tienda.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['emprendedor']);

$usuario = usuario_actual();
$error = '';

$tienda = null;
$productos = [];
$planActual = planes_catalogo_defecto()[0];
$limiteAlcanzado = false;

try {
    $pdo = getConexion();
    verificar_vencimiento_planes($pdo);
    $tienda = tienda_de_usuario($pdo, (int) $usuario['id']);

    if (!$tienda) {
        $error = 'Tu cuenta no tiene una tienda asociada.';
    } else {
        $tiendaId = (int) $tienda['id'];
        $planActual = plan_de_tienda($pdo, $tienda);

        // --- Acciones del formulario (activar, desactivar, stock, eliminar) ---
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            verificar_csrf();

            $accion = $_POST['accion'] ?? '';
            $productoId = (int) ($_POST['producto_id'] ?? 0);

            // Comprobamos que el producto exista y sea de mi tienda.
            $stmt = $pdo->prepare('SELECT id FROM productos WHERE id = ? AND tienda_id = ? LIMIT 1');
            $stmt->execute([$productoId, $tiendaId]);

            if (!$stmt->fetch()) {
                $error = 'El producto indicado no existe en tu tienda.';
            } elseif ($accion === 'activar' || $accion === 'desactivar') {
                $activo = ($accion === 'activar') ? 1 : 0;
                $stmt = $pdo->prepare(
                    'UPDATE productos SET activo = ? WHERE id = ? AND tienda_id = ?'
                );
                $stmt->execute([$activo, $productoId, $tiendaId]);

                $_SESSION['mensaje'] = $activo ? 'Producto activado.' : 'Producto desactivado.';
                redirigir(BASE_URL . '/emprendedor/productos.php');
            } elseif ($accion === 'stock') {
                // FILTER_VALIDATE_INT devuelve false si no es un entero válido.
                $nuevoStock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT);

                if ($nuevoStock === false || $nuevoStock < 0) {
                    $error = 'El stock debe ser un número entero mayor o igual a 0.';
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE productos SET stock = ? WHERE id = ? AND tienda_id = ?'
                    );
                    $stmt->execute([$nuevoStock, $productoId, $tiendaId]);

                    $_SESSION['mensaje'] = 'Stock actualizado.';
                    redirigir(BASE_URL . '/emprendedor/productos.php');
                }
            } elseif ($accion === 'eliminar') {
                try {
                    $stmt = $pdo->prepare('DELETE FROM productos WHERE id = ? AND tienda_id = ?');
                    $stmt->execute([$productoId, $tiendaId]);
                    $_SESSION['mensaje'] = 'Producto eliminado.';
                } catch (PDOException $e) {
                    // La llave foránea impide borrar productos con pedidos.
                    $_SESSION['error'] = 'No se puede eliminar: el producto tiene pedidos asociados. Desactívalo en su lugar.';
                }
                redirigir(BASE_URL . '/emprendedor/productos.php');
            } else {
                $error = 'Acción no válida.';
            }
        }

        // Lista de productos de mi tienda con el nombre de su categoría.
        $stmt = $pdo->prepare(
            'SELECT p.*, c.nombre AS categoria
             FROM productos p
             JOIN categorias c ON c.id = p.categoria_id
             WHERE p.tienda_id = ?
             ORDER BY p.nombre ASC'
        );
        $stmt->execute([$tiendaId]);
        $productos = $stmt->fetchAll();

        if ($planActual['max_productos'] !== null && count($productos) >= (int) $planActual['max_productos']) {
            $limiteAlcanzado = true;
        }
    }
} catch (PDOException $e) {
    $error = 'No se pudieron cargar los productos. Revisa la conexión a la base de datos.';
}

require_once __DIR__ . '/../includes/adminlte_layout.php';
panel_adminlte_header('Mis productos', 'productos');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h2 class="h4 mb-1">Productos de mi tienda</h2>
        <?php if ($tienda): ?>
            <span class="small text-muted">
                Plan <strong><?php echo e($planActual['nombre']); ?></strong>:
                <?php echo count($productos); ?>
                <?php echo $planActual['max_productos'] === null ? 'productos (ilimitados)' : '/ ' . (int) $planActual['max_productos'] . ' permitidos'; ?>
            </span>
        <?php endif; ?>
    </div>
    <div class="mb-2">
        <?php if ($limiteAlcanzado): ?>
            <a class="btn btn-warning btn-sm font-weight-bold" href="<?php echo BASE_URL; ?>/emprendedor/plan.php">
                <i class="fas fa-crown mr-1"></i> Mejorar mi plan
            </a>
        <?php else: ?>
            <a class="btn btn-success btn-sm" href="<?php echo BASE_URL; ?>/emprendedor/producto_form.php">
                <i class="fas fa-plus mr-1"></i> Nuevo producto
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<?php if ($tienda && $tienda['estado'] !== 'activa'): ?>
    <div class="alert alert-warning">
        <i class="fas fa-info-circle mr-1"></i>
        Tu tienda está <?php echo e($tienda['estado']); ?>; tus productos no se verán
        en el portal hasta que el administrador la active.
    </div>
<?php endif; ?>

<?php if ($tienda): ?>
    <?php if (empty($productos)): ?>
        <div class="alert alert-light border">
            Todavía no tienes productos. Usa "Nuevo producto" para crear el primero.
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Precio</th>
                                <th>Stock</th>
                                <th>Estado</th>
                                <th class="text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($productos as $p): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo e(url_imagen($p['foto'])); ?>"
                                                 width="48" height="48" class="rounded mr-2"
                                                 style="object-fit: cover;"
                                                 alt="<?php echo e($p['nombre']); ?>">
                                            <div>
                                                <div class="font-weight-bold"><?php echo e($p['nombre']); ?></div>
                                                <div class="small text-muted"><?php echo e($p['categoria']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
                                        $descuentoLista = (float) ($p['descuento'] ?? 0);
                                        $precioLista = (float) $p['precio'];
                                        ?>
                                        <?php if ($descuentoLista > 0): ?>
                                            <span class="font-weight-bold text-success">
                                                <?php echo formatear_precio($precioLista * (1 - $descuentoLista / 100)); ?>
                                            </span>
                                            <span class="badge badge-success ml-1">-<?php echo (int) round($descuentoLista); ?>%</span>
                                            <div class="small text-muted text-decoration-line-through">
                                                <?php echo formatear_precio($precioLista); ?>
                                            </div>
                                        <?php else: ?>
                                            <?php echo formatear_precio($precioLista); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="post"
                                              action="<?php echo BASE_URL; ?>/emprendedor/productos.php"
                                              class="form-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                            <input type="hidden" name="accion" value="stock">
                                            <input type="hidden" name="producto_id" value="<?php echo (int) $p['id']; ?>">
                                            <input type="number" name="stock" min="0" step="1"
                                                   value="<?php echo (int) $p['stock']; ?>"
                                                   class="form-control form-control-sm mr-1"
                                                   style="width: 84px;" aria-label="Stock">
                                            <button class="btn btn-sm btn-outline-secondary" type="submit"
                                                    title="Guardar stock">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                        <?php if ((int) $p['stock'] <= 5): ?>
                                            <span class="badge badge-danger mt-1">Stock bajo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ((int) $p['activo'] === 1): ?>
                                            <span class="badge badge-success">Activo</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right">
                                        <div class="d-inline-flex flex-wrap justify-content-end">
                                            <a class="btn btn-sm btn-outline-secondary mr-1 mb-1"
                                               href="<?php echo BASE_URL; ?>/emprendedor/producto_form.php?id=<?php echo (int) $p['id']; ?>">
                                                <i class="fas fa-pencil-alt"></i> Editar
                                            </a>

                                            <form method="post"
                                                  action="<?php echo BASE_URL; ?>/emprendedor/productos.php"
                                                  class="mr-1 mb-1">
                                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                                <input type="hidden" name="producto_id" value="<?php echo (int) $p['id']; ?>">
                                                <input type="hidden" name="accion"
                                                       value="<?php echo (int) $p['activo'] === 1 ? 'desactivar' : 'activar'; ?>">
                                                <button class="btn btn-sm btn-outline-secondary" type="submit">
                                                    <?php echo (int) $p['activo'] === 1 ? 'Desactivar' : 'Activar'; ?>
                                                </button>
                                            </form>

                                            <form method="post"
                                                  action="<?php echo BASE_URL; ?>/emprendedor/productos.php"
                                                  onsubmit="return confirm('¿Eliminar este producto? Esta acción no se puede deshacer.');"
                                                  class="mb-1">
                                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                                <input type="hidden" name="producto_id" value="<?php echo (int) $p['id']; ?>">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <button class="btn btn-sm btn-outline-danger" type="submit"
                                                        aria-label="Eliminar producto">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php panel_adminlte_footer(); ?>
