<?php
/**
 * emprendedor/producto_form.php
 * ------------------------------------------------------------------
 * Crear o editar un producto de MI tienda.
 *   - Sin ?id  -> crear
 *   - Con ?id  -> editar (se verifica que el producto sea mío)
 *
 * Valida nombre, precio, stock y categoría, y permite subir una foto.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['emprendedor']);

$usuario = usuario_actual();
$error = '';
$errores = [];

$id = (int) ($_GET['id'] ?? 0);
$esEdicion = ($id > 0);

// Valores por defecto del formulario.
$datos = [
    'nombre'       => '',
    'descripcion'  => '',
    'precio'       => '',
    'stock'        => '0',
    'categoria_id' => '',
    'activo'       => 1,
    'descuento'    => 0,
    'foto'         => null,
];

$tienda = null;
$categorias = [];
$planActual = planes_catalogo_defecto()[0];
$totalProductos = 0;
$limiteAlcanzado = false;

try {
    $pdo = getConexion();
    $pdo->exec('ALTER TABLE productos ADD COLUMN IF NOT EXISTS descuento NUMERIC(5,2) NOT NULL DEFAULT 0');
    verificar_vencimiento_planes($pdo);
    $tienda = tienda_de_usuario($pdo, (int) $usuario['id']);

    if (!$tienda) {
        $error = 'Tu cuenta no tiene una tienda asociada.';
    } else {
        $tiendaId = (int) $tienda['id'];
        $planActual = plan_de_tienda($pdo, $tienda);

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM productos WHERE tienda_id = ?');
        $stmt->execute([$tiendaId]);
        $totalProductos = (int) $stmt->fetchColumn();

        if (!$esEdicion && $planActual['max_productos'] !== null && $totalProductos >= (int) $planActual['max_productos']) {
            $limiteAlcanzado = true;
        }

        // Categorías para el <select>.
        $categorias = $pdo->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();

        // Si es edición, cargamos el producto verificando que sea de mi tienda.
        if ($esEdicion) {
            $stmt = $pdo->prepare(
                'SELECT * FROM productos WHERE id = ? AND tienda_id = ? LIMIT 1'
            );
            $stmt->execute([$id, $tiendaId]);
            $producto = $stmt->fetch();

            if (!$producto) {
                $_SESSION['error'] = 'El producto no existe o no pertenece a tu tienda.';
                redirigir(BASE_URL . '/emprendedor/productos.php');
            }

            $datos = [
                'nombre'       => $producto['nombre'],
                'descripcion'  => $producto['descripcion'],
                'precio'       => $producto['precio'],
                'stock'        => $producto['stock'],
                'categoria_id' => $producto['categoria_id'],
                'activo'       => (int) $producto['activo'],
                'descuento'    => (float) ($producto['descuento'] ?? 0),
                'foto'         => $producto['foto'],
            ];
        }

        // --- Guardar (crear o actualizar) ---
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            verificar_csrf();

            if ($limiteAlcanzado) {
                $errores[] = 'Has alcanzado el límite de productos de tu plan ' . $planActual['nombre'] . '. Mejora tu plan para publicar más.';
            }

            // Recogemos los datos escritos.
            $datos['nombre']      = trim($_POST['nombre'] ?? '');
            $datos['descripcion'] = trim($_POST['descripcion'] ?? '');
            $datos['precio']      = trim($_POST['precio'] ?? '');
            $datos['stock']       = trim($_POST['stock'] ?? '');
            $datos['categoria_id'] = (int) ($_POST['categoria_id'] ?? 0);
            $datos['activo']      = isset($_POST['activo']) ? 1 : 0;
            $datos['descuento']   = isset($_POST['descuento_activo'])
                ? str_replace(',', '.', trim($_POST['descuento'] ?? ''))
                : '0';

            // Validaciones.
            if (mb_strlen($datos['nombre']) < 3) {
                $errores[] = 'El nombre debe tener al menos 3 caracteres.';
            }

            // Aceptamos coma o punto como separador decimal.
            $precioTexto = str_replace(',', '.', $datos['precio']);
            $precio = filter_var($precioTexto, FILTER_VALIDATE_FLOAT);
            if ($precio === false || $precio <= 0) {
                $errores[] = 'El precio debe ser un número mayor que 0.';
            }

            $stock = filter_var($datos['stock'], FILTER_VALIDATE_INT);
            if ($stock === false || $stock < 0) {
                $errores[] = 'El stock debe ser un número entero mayor o igual a 0.';
            }

            // ¿La categoría elegida existe?
            if ($datos['categoria_id'] <= 0) {
                $errores[] = 'Selecciona una categoría.';
            } else {
                $stmt = $pdo->prepare('SELECT id FROM categorias WHERE id = ? LIMIT 1');
                $stmt->execute([$datos['categoria_id']]);
                if (!$stmt->fetch()) {
                    $errores[] = 'La categoría seleccionada no es válida.';
                }
            }

            $descuento = filter_var($datos['descuento'], FILTER_VALIDATE_FLOAT);
            if (isset($_POST['descuento_activo'])) {
                if ($descuento === false || $descuento < 1 || $descuento > 100) {
                    $errores[] = 'El descuento debe estar entre 1% y 100%.';
                }
            } else {
                $descuento = 0;
            }

            if (empty($errores)) {
                try {
                    // Si enviaron una foto nueva, la guardamos.
                    $nuevaFoto = subir_imagen($_FILES['foto'] ?? [], 'prod');

                    if ($esEdicion) {
                        $fotoFinal = $nuevaFoto ?? $datos['foto'];

                        $stmt = $pdo->prepare(
                            'UPDATE productos
                             SET nombre = ?, descripcion = ?, precio = ?, categoria_id = ?,
                                 stock = ?, activo = ?, descuento = ?, foto = ?
                             WHERE id = ? AND tienda_id = ?'
                        );
                        $stmt->execute([
                            $datos['nombre'],
                            $datos['descripcion'],
                            $precio,
                            $datos['categoria_id'],
                            $stock,
                            $datos['activo'],
                            $descuento,
                            $fotoFinal,
                            $id,
                            $tiendaId,
                        ]);

                        $_SESSION['mensaje'] = 'Producto actualizado.';
                    } else {
                        $stmt = $pdo->prepare(
                            'INSERT INTO productos
                                (tienda_id, categoria_id, nombre, descripcion, precio, foto, stock, activo, descuento)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                        );
                        $stmt->execute([
                            $tiendaId,
                            $datos['categoria_id'],
                            $datos['nombre'],
                            $datos['descripcion'],
                            $precio,
                            $nuevaFoto,
                            $stock,
                            $datos['activo'],
                            $descuento,
                        ]);

                        $_SESSION['mensaje'] = 'Producto creado.';
                    }

                    redirigir(BASE_URL . '/emprendedor/productos.php');
                } catch (RuntimeException $e) {
                    // Errores de la subida de imagen (tamaño, formato, etc.).
                    $errores[] = $e->getMessage();
                } catch (PDOException $e) {
                    $errores[] = 'No se pudo guardar el producto. Intenta de nuevo.';
                }
            }
        }
    }
} catch (PDOException $e) {
    $error = 'No se pudo cargar el formulario. Revisa la conexión a la base de datos.';
}

$titulo_pagina = $esEdicion ? 'Editar producto' : 'Nuevo producto';
require_once __DIR__ . '/../includes/adminlte_layout.php';
panel_adminlte_header($titulo_pagina, 'productos');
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

<?php if ($tienda && $limiteAlcanzado): ?>
    <div class="alert alert-warning shadow-sm d-flex flex-wrap align-items-center justify-content-between">
        <div>
            <i class="fas fa-crown mr-1 text-warning"></i>
            <strong>Límite alcanzado (<?php echo $totalProductos; ?>/<?php echo (int) $planActual['max_productos']; ?>):</strong>
            Tu plan <strong><?php echo e($planActual['nombre']); ?></strong> permite hasta
            <?php echo (int) $planActual['max_productos']; ?> productos.
        </div>
        <a class="btn btn-success btn-sm mt-2 mt-sm-0" href="<?php echo BASE_URL; ?>/emprendedor/plan.php">
            <i class="fas fa-arrow-up mr-1"></i> Mejorar mi plan
        </a>
    </div>
<?php elseif ($tienda): ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><?php echo $esEdicion ? 'Editar producto' : 'Datos del producto'; ?></h3>
        </div>
        <div class="card-body">
            <form method="post" enctype="multipart/form-data"
                  action="<?php echo BASE_URL; ?>/emprendedor/producto_form.php<?php echo $esEdicion ? '?id=' . $id : ''; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

                <div class="form-group">
                    <label for="nombre">Nombre del producto</label>
                    <input type="text" class="form-control" id="nombre" name="nombre"
                           value="<?php echo e($datos['nombre']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea class="form-control" id="descripcion" name="descripcion"
                              rows="3"><?php echo e($datos['descripcion']); ?></textarea>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="precio">Precio (S/)</label>
                        <input type="number" step="0.01" min="0.01" class="form-control"
                               id="precio" name="precio"
                               value="<?php echo e((string) $datos['precio']); ?>" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="stock">Stock</label>
                        <input type="number" min="0" step="1" class="form-control"
                               id="stock" name="stock"
                               value="<?php echo e((string) $datos['stock']); ?>" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="categoria_id">Categoría</label>
                        <select class="custom-select" id="categoria_id" name="categoria_id" required>
                            <option value="">Selecciona...</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo (int) $cat['id']; ?>"
                                    <?php echo (int) $datos['categoria_id'] === (int) $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($cat['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="foto">Foto (JPG, PNG o WEBP, máximo 2 MB)</label>
                    <input type="file" class="form-control" id="foto" name="foto"
                           accept=".jpg,.jpeg,.png,.webp">
                    <?php if (!empty($datos['foto'])): ?>
                        <div class="mt-2">
                            <img src="<?php echo e(url_imagen($datos['foto'])); ?>"
                                 width="90" height="90" class="rounded"
                                 style="object-fit: cover;" alt="Foto actual">
                            <span class="small text-muted ml-2">Foto actual</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="custom-control custom-checkbox mb-4">
                    <input class="custom-control-input" type="checkbox" id="activo" name="activo"
                           value="1" <?php echo $datos['activo'] ? 'checked' : ''; ?>>
                    <label class="custom-control-label" for="activo">
                        Producto activo (visible en el portal)
                    </label>
                </div>

                <div class="custom-control custom-checkbox mb-2">
                    <input class="custom-control-input" type="checkbox" id="descuento_activo"
                           name="descuento_activo" value="1"
                           <?php echo (float) $datos['descuento'] > 0 ? 'checked' : ''; ?>>
                    <label class="custom-control-label" for="descuento_activo">
                        Este producto tiene descuento
                    </label>
                </div>
                <div class="form-group" id="campo-descuento"
                     <?php echo (float) $datos['descuento'] > 0 ? '' : 'style="display:none;"'; ?>>
                    <label for="descuento">Porcentaje de descuento</label>
                    <div class="input-group" style="max-width: 220px;">
                        <input type="number" class="form-control" id="descuento" name="descuento"
                               min="1" max="100" step="0.01"
                               value="<?php echo e((float) $datos['descuento'] > 0 ? (string) $datos['descuento'] : ''); ?>"
                               placeholder="Ej. 15">
                        <div class="input-group-append">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        var activo = document.getElementById('descuento_activo');
                        var campo = document.getElementById('campo-descuento');
                        var porcentaje = document.getElementById('descuento');
                        function actualizarDescuento() {
                            campo.style.display = activo.checked ? '' : 'none';
                            porcentaje.required = activo.checked;
                        }
                        activo.addEventListener('change', actualizarDescuento);
                        actualizarDescuento();
                    });
                </script>

                <button type="submit" class="btn btn-success mr-1">
                    <i class="fas fa-save mr-1"></i> Guardar
                </button>
                <a class="btn btn-outline-secondary"
                   href="<?php echo BASE_URL; ?>/emprendedor/productos.php">Cancelar</a>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php panel_adminlte_footer(); ?>
