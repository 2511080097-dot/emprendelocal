<?php
/**
 * cliente/checkout.php
 * ------------------------------------------------------------------
 * Confirmación del pedido. Requiere iniciar sesión como cliente.
 *
 * Reglas importantes:
 *   - Si el carrito tiene productos de varias tiendas, se crea UN
 *     PEDIDO POR TIENDA.
 *   - Todo se hace dentro de una transacción PDO: si algo falla, se
 *     deshace todo con rollBack().
 *   - El precio y el stock se vuelven a leer de la base de datos
 *     (nunca se confía en lo que muestra el navegador).
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['cliente']);

$usuario = usuario_actual();
$error = '';

// Datos del formulario (se conservan si hay un error).
$tipoEntrega = 'recojo';
$direccion = '';
$telefono = '';
$notas = '';

$detalle = ['items' => [], 'total' => 0.0, 'cantidad' => 0];
$grupos = [];

try {
    $pdo = getConexion();
    $detalle = carrito_detallado($pdo);

    // Agrupamos por tienda: cada grupo será un pedido.
    foreach ($detalle['items'] as $item) {
        $grupos[(int) $item['tienda_id']][] = $item;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        verificar_csrf();

        $tipoEntrega = is_string($_POST['tipo_entrega'] ?? null)
            ? $_POST['tipo_entrega']
            : '';
        $direccion = is_string($_POST['direccion'] ?? null)
            ? trim($_POST['direccion'])
            : '';
        $telefono = is_string($_POST['telefono'] ?? null)
            ? trim($_POST['telefono'])
            : '';
        $notas = is_string($_POST['notas'] ?? null)
            ? trim($_POST['notas'])
            : '';

        // --- Validaciones ---
        if (!in_array($tipoEntrega, ['delivery', 'recojo'], true)) {
            $error = 'Selecciona un tipo de entrega válido.';
        } elseif ($telefono === '') {
            $error = 'Ingresa un teléfono de contacto.';
        } elseif (preg_match('/\A[0-9]{9}\z/', $telefono) !== 1) {
            $error = 'El teléfono debe tener exactamente 9 dígitos numéricos.';
        } elseif ($tipoEntrega === 'delivery' && $direccion === '') {
            $error = 'Ingresa la dirección para el delivery.';
        } elseif (empty($detalle['items'])) {
            $error = 'Tu carrito está vacío.';
        } else {
            // Revisamos que todo esté disponible antes de abrir la transacción.
            foreach ($detalle['items'] as $item) {
                if (!$item['disponible']) {
                    $error = 'El producto "' . $item['nombre'] . '" no está disponible con la cantidad pedida.';
                    break;
                }
            }
        }

        // --- Crear los pedidos ---
        if ($error === '') {
            try {
                $pdo->beginTransaction();

                foreach ($grupos as $tiendaId => $items) {
                    $totalPedido = 0.0;
                    $lineas = [];

                    foreach ($items as $item) {
                        // FOR UPDATE bloquea la fila mientras dura la transacción,
                        // así nadie más puede descontar el mismo stock a la vez.
                        $stmt = $pdo->prepare(
                            'SELECT p.id, p.nombre, p.precio, p.descuento, p.stock, p.activo,
                                    t.estado AS tienda_estado
                             FROM productos p
                             JOIN tiendas t ON t.id = p.tienda_id
                             WHERE p.id = ? FOR UPDATE OF p'
                        );
                        $stmt->execute([(int) $item['id']]);
                        $producto = $stmt->fetch();

                        $cantidad = (int) $item['cantidad'];

                        if (!$producto || (int) $producto['activo'] !== 1
                            || $producto['tienda_estado'] !== 'activa') {
                            throw new RuntimeException(
                                'El producto "' . $item['nombre'] . '" ya no está disponible.'
                            );
                        }
                        if ($cantidad < 1) {
                            throw new RuntimeException('La cantidad de un producto no es válida.');
                        }
                        if ((int) $producto['stock'] < $cantidad) {
                            throw new RuntimeException(
                                'No hay stock suficiente de "' . $item['nombre'] . '".'
                            );
                        }

                        $descuento = (float) ($producto['descuento'] ?? 0);
                        $precio = $descuento > 0
                            ? (float) $producto['precio'] * (1 - $descuento / 100)
                            : (float) $producto['precio'];
                        $subtotal = $precio * $cantidad;
                        $totalPedido += $subtotal;

                        $lineas[] = [
                            'producto_id' => (int) $producto['id'],
                            'nombre'      => $producto['nombre'],
                            'cantidad'    => $cantidad,
                            'precio'      => $precio,
                            'subtotal'    => $subtotal,
                        ];
                    }

                    // 1) Cabecera del pedido (estado pendiente de coordinación).
                    $stmt = $pdo->prepare(
                        "INSERT INTO pedidos
                            (cliente_id, tienda_id, estado, total, tipo_entrega, direccion, telefono, notas)
                         VALUES (?, ?, 'pendiente', ?, ?, ?, ?, ?)
                         RETURNING id"
                    );
                    $stmt->execute([
                        (int) $usuario['id'],
                        $tiendaId,
                        $totalPedido,
                        $tipoEntrega,
                        $tipoEntrega === 'delivery' ? $direccion : null,
                        $telefono,
                        $notas,
                    ]);
                    $pedidoId = (int) $stmt->fetchColumn();
                    if ($pedidoId <= 0) {
                        throw new RuntimeException('No se pudo obtener el identificador del pedido.');
                    }

                    // 2) Detalle y descuento de stock.
                    foreach ($lineas as $linea) {
                        $stmt = $pdo->prepare(
                            'INSERT INTO detalle_pedido
                                (pedido_id, producto_id, cantidad, precio_unitario, subtotal)
                             VALUES (?, ?, ?, ?, ?)'
                        );
                        $stmt->execute([
                            $pedidoId,
                            $linea['producto_id'],
                            $linea['cantidad'],
                            $linea['precio'],
                            $linea['subtotal'],
                        ]);

                        // El "AND stock >= ?" impide que el stock quede negativo.
                        $stmt = $pdo->prepare(
                            'UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?'
                        );
                        $stmt->execute([
                            $linea['cantidad'],
                            $linea['producto_id'],
                            $linea['cantidad'],
                        ]);

                        if ($stmt->rowCount() === 0) {
                            throw new RuntimeException(
                                'No se pudo descontar el stock de "' . $linea['nombre'] . '".'
                            );
                        }
                    }
                }

                // Si llegamos aquí, todo salió bien.
                $pdo->commit();
                unset($_SESSION['carrito']);

                $_SESSION['mensaje'] = '¡Pedido confirmado! Coordina la entrega con cada tienda.';
                redirigir(BASE_URL . '/cliente/mis_pedidos.php');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($e instanceof PDOException) {
                    error_log('Error al confirmar pedido: ' . $e->getMessage());
                    $error = 'No se pudo confirmar el pedido. Intenta de nuevo.';
                } elseif ($e instanceof RuntimeException) {
                    $error = $e->getMessage();
                } else {
                    error_log('Error al confirmar pedido: ' . $e->getMessage());
                    $error = 'No se pudo confirmar el pedido. Intenta de nuevo.';
                }
            }
        }
    }
} catch (PDOException $e) {
    error_log('Error al cargar checkout: ' . $e->getMessage());
    $error = 'No se pudo cargar el carrito. Revisa la conexión a la base de datos.';
}

$titulo_pagina = 'Confirmar pedido';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container my-4">
    <h1 class="h3 seccion-titulo mb-3">Confirmar pedido</h1>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?php echo e($error); ?></div>
    <?php endif; ?>

    <?php if (empty($detalle['items'])): ?>
        <div class="alert alert-light border">
            Tu carrito está vacío.
            <a href="<?php echo BASE_URL; ?>/tiendas.php">Explora las tiendas</a>.
        </div>
    <?php else: ?>
        <div class="row g-4">
            <!-- Resumen de lo que se va a pedir -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <h2 class="h6 seccion-titulo">Productos</h2>

                        <?php foreach ($grupos as $tiendaId => $items): ?>
                            <?php
                            $subtotalTienda = 0;
                            foreach ($items as $it) {
                                $subtotalTienda += (float) $it['subtotal'];
                            }
                            ?>
                            <div class="border rounded p-3 mb-3">
                                <div class="fw-semibold mb-2">
                                    <i class="bi bi-shop"></i>
                                    <?php echo e($items[0]['tienda_nombre']); ?>
                                </div>
                                <ul class="list-unstyled small mb-2">
                                    <?php foreach ($items as $it): ?>
                                        <li class="d-flex justify-content-between">
                                            <span>
                                                <?php echo e($it['nombre']); ?>
                                                <span class="text-muted">× <?php echo (int) $it['cantidad']; ?></span>
                                            </span>
                                            <span><?php echo formatear_precio((float) $it['subtotal']); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <div class="text-end small">
                                    Subtotal: <strong><?php echo formatear_precio($subtotalTienda); ?></strong>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="d-flex justify-content-between">
                            <span class="fw-semibold">Total general</span>
                            <span class="h5 mb-0"><?php echo formatear_precio((float) $detalle['total']); ?></span>
                        </div>

                        <p class="small text-muted mt-2 mb-0">
                            Se crearán <strong><?php echo count($grupos); ?></strong>
                            pedido(s): uno por cada tienda.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Datos de entrega -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h6 seccion-titulo">Datos de entrega</h2>

                        <form method="post" action="<?php echo BASE_URL; ?>/cliente/checkout.php">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

                            <div class="mb-3">
                                <label class="form-label d-block">Tipo de entrega</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tipo_entrega"
                                           id="tipo-recojo" value="recojo"
                                           <?php echo $tipoEntrega === 'recojo' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="tipo-recojo">Recojo en tienda</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tipo_entrega"
                                           id="tipo-delivery" value="delivery"
                                           <?php echo $tipoEntrega === 'delivery' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="tipo-delivery">Delivery</label>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="direccion" class="form-label">Dirección</label>
                                <input type="text" class="form-control" id="direccion" name="direccion"
                                       value="<?php echo e($direccion); ?>"
                                       <?php echo $tipoEntrega === 'delivery' ? 'required' : ''; ?>>
                                <small class="form-text text-muted">
                                    Obligatoria si eliges delivery; no se necesita para recojo en tienda.
                                </small>
                            </div>

                            <div class="mb-3">
                                <label for="telefono" class="form-label">Teléfono de contacto</label>
                                <input type="tel" class="form-control" id="telefono" name="telefono"
                                       value="<?php echo e($telefono); ?>" inputmode="numeric"
                                       pattern="[0-9]{9}" minlength="9" maxlength="9"
                                       title="Ingresa exactamente 9 dígitos numéricos."
                                       autocomplete="tel-national" required>
                                <small class="form-text text-muted">Ingresa 9 números, sin espacios ni guiones.</small>
                            </div>

                            <div class="mb-3">
                                <label for="notas" class="form-label">Notas para la tienda (opcional)</label>
                                <textarea class="form-control" id="notas" name="notas"
                                          rows="2"><?php echo e($notas); ?></textarea>
                            </div>

                            <button type="submit" class="btn btn-verde w-100">
                                <i class="bi bi-bag-check"></i> Confirmar pedido
                            </button>
                            <a class="btn btn-link w-100 mt-1"
                               href="<?php echo BASE_URL; ?>/carrito.php">Volver al carrito</a>

                            <p class="small text-muted mb-0 mt-2">
                                El pedido quedará como <strong>pendiente de coordinación</strong>.
                                El pago se acuerda directamente con la tienda.
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    const tipoEntregaInputs = document.querySelectorAll('input[name="tipo_entrega"]');
    const campoDireccion = document.getElementById('direccion');
    const campoTelefono = document.getElementById('telefono');

    function actualizarDireccionObligatoria() {
        const esDelivery = document.getElementById('tipo-delivery').checked;
        campoDireccion.required = esDelivery;
    }

    tipoEntregaInputs.forEach((input) => {
        input.addEventListener('change', actualizarDireccionObligatoria);
    });
    campoTelefono.addEventListener('input', () => {
        campoTelefono.value = campoTelefono.value.replace(/[^0-9]/g, '').slice(0, 9);
    });
    actualizarDireccionObligatoria();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
