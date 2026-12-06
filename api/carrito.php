<?php
/**
 * api/carrito.php
 * ------------------------------------------------------------------
 * API en formato JSON que usa fetch() desde el navegador para
 * manejar el carrito guardado en la sesión.
 *
 * Acciones (POST):
 *   agregar    -> producto_id, cantidad
 *   actualizar -> producto_id, cantidad (0 elimina)
 *   eliminar   -> producto_id
 *
 * El carrito guarda SOLO id de producto y cantidad. Los precios y el
 * stock se leen siempre de la base de datos.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';

header('Content-Type: application/json; charset=utf-8');

/**
 * Envía una respuesta JSON y termina el script.
 */
function responder(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Solo aceptamos POST.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    responder(['ok' => false, 'mensaje' => 'Método no permitido.'], 405);
}

// Validamos el token CSRF (en el API no usamos verificar_csrf porque
// esa función responde en texto plano, no en JSON).
$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    responder(['ok' => false, 'mensaje' => 'Solicitud no válida. Recarga la página.'], 403);
}

// Nos aseguramos de que el carrito sea un arreglo.
if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$accion = $_POST['accion'] ?? '';
$productoId = (int) ($_POST['producto_id'] ?? 0);
$mensaje = '';

if ($productoId <= 0) {
    responder(['ok' => false, 'mensaje' => 'El producto indicado no es válido.'], 400);
}

try {
    $pdo = getConexion();

    if ($accion === 'eliminar') {
        unset($_SESSION['carrito'][$productoId]);
        $mensaje = 'Producto eliminado del carrito.';
    } elseif ($accion === 'agregar' || $accion === 'actualizar') {
        // Validamos en servidor que la cantidad sea un entero positivo (>= 1).
        $cantidad = filter_var($_POST['cantidad'] ?? 1, FILTER_VALIDATE_INT);
        if ($cantidad === false || $cantidad < 1) {
            responder(['ok' => false, 'mensaje' => 'La cantidad debe ser un número entero mayor que 0.'], 400);
        }

        // Buscamos el producto y el estado de su tienda.
        $stmt = $pdo->prepare(
            'SELECT p.id, p.nombre, p.stock, p.activo, t.estado AS tienda_estado
             FROM productos p
             JOIN tiendas t ON t.id = p.tienda_id
             WHERE p.id = ? LIMIT 1'
        );
        $stmt->execute([$productoId]);
        $producto = $stmt->fetch();

        if (!$producto) {
            responder(['ok' => false, 'mensaje' => 'El producto no existe.'], 404);
        }
        if ((int) $producto['activo'] !== 1 || $producto['tienda_estado'] !== 'activa') {
            responder(['ok' => false, 'mensaje' => 'Ese producto ya no está disponible.'], 400);
        }

        $stock = (int) $producto['stock'];
        if ($stock <= 0) {
            responder(['ok' => false, 'mensaje' => 'Ese producto está agotado.'], 400);
        }

        if ($accion === 'agregar') {
            // Sumamos a lo que ya había en el carrito.
            $actual = (int) ($_SESSION['carrito'][$productoId] ?? 0);
            $nuevaCantidad = $actual + $cantidad;

            if ($nuevaCantidad > $stock) {
                responder([
                    'ok' => false,
                    'mensaje' => 'Solo quedan ' . $stock . ' unidades de "' . $producto['nombre'] . '".'
                ], 400);
            }

            $_SESSION['carrito'][$productoId] = $nuevaCantidad;
            $mensaje = 'Producto agregado al carrito.';
        } else {
            if ($cantidad > $stock) {
                responder([
                    'ok' => false,
                    'mensaje' => 'Solo quedan ' . $stock . ' unidades de "' . $producto['nombre'] . '".'
                ], 400);
            }
            $_SESSION['carrito'][$productoId] = $cantidad;
            $mensaje = 'Carrito actualizado.';
        }
    } else {
        responder(['ok' => false, 'mensaje' => 'Acción no válida.'], 400);
    }

    // Devolvemos el carrito recalculado desde la base de datos.
    $detalle = carrito_detallado($pdo);

    $items = [];
    foreach ($detalle['items'] as $it) {
        $items[] = [
            'id'            => (int) $it['id'],
            'nombre'        => $it['nombre'],
            'precio'        => (float) $it['precio'],
            'cantidad'      => (int) $it['cantidad'],
            'subtotal'      => (float) $it['subtotal'],
            'stock'         => (int) $it['stock'],
            'tienda_id'     => (int) $it['tienda_id'],
            'tienda_nombre' => $it['tienda_nombre'],
            'foto'          => url_imagen($it['foto']),
            'disponible'    => (bool) $it['disponible'],
        ];
    }

    responder([
        'ok'      => true,
        'mensaje' => $mensaje,
        'carrito' => [
            'items'    => $items,
            'total'    => (float) $detalle['total'],
            'cantidad' => (int) $detalle['cantidad'],
        ],
    ]);
} catch (PDOException $e) {
    responder(['ok' => false, 'mensaje' => 'Error de base de datos. Intenta de nuevo.'], 500);
} catch (Throwable $e) {
    responder(['ok' => false, 'mensaje' => 'Ocurrió un error inesperado al procesar el carrito.'], 500);
}
