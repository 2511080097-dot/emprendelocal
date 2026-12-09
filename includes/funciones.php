<?php
/**
 * funciones.php
 * ------------------------------------------------------------------
 * Funciones de apoyo que se usan en muchas páginas:
 * escapar texto, redirigir, formatear precios, sesión y CSRF.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/session_pg.php';

/**
 * Escapa un texto antes de mostrarlo en HTML.
 * Evita ataques XSS (por ejemplo, si alguien escribe <script>).
 */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirige a otra página y detiene la ejecución del script.
 */
function redirigir(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Formatea un número como precio en soles: 1234.5 -> S/ 1,234.50
 */
function formatear_precio(float $monto): string
{
    return 'S/ ' . number_format($monto, 2, '.', ',');
}

/**
 * Devuelve la ruta de una imagen subida o una imagen por defecto
 * si el archivo no existe. Así nunca se ve una imagen "rota".
 */
function url_imagen(?string $archivo): string
{
    if (empty($archivo)) {
        return BASE_URL . '/assets/img/placeholder.svg';
    }
    if (str_starts_with($archivo, 'http://') || str_starts_with($archivo, 'https://')) {
        return $archivo;
    }
    if (is_file(RUTA_UPLOADS . '/' . $archivo)) {
        return URL_UPLOADS . '/' . rawurlencode($archivo);
    }
    if (defined('SUPABASE_URL') && SUPABASE_URL !== '') {
        return SUPABASE_URL . '/storage/v1/object/public/'
            . rawurlencode(SUPABASE_STORAGE_BUCKET) . '/' . rawurlencode($archivo);
    }
    return BASE_URL . '/assets/img/placeholder.svg';
}

/**
 * Genera el HTML de las estrellas de calificación (0 a 5).
 * Devuelve HTML listo para imprimir (no se debe escapar de nuevo).
 */
function estrellas(?float $promedio): string
{
    if ($promedio === null) {
        return '<span class="text-muted small">Sin calificaciones</span>';
    }

    $llenas = (int) round($promedio);
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        $html .= $i <= $llenas
            ? '<i class="bi bi-star-fill text-warning"></i>'
            : '<i class="bi bi-star text-warning"></i>';
    }
    $html .= ' <span class="small text-muted">' . number_format($promedio, 1) . '</span>';

    return $html;
}

/**
 * Genera hasta 2 iniciales a partir de un nombre completo (para avatares).
 */
function iniciales_nombre(?string $nombre): string
{
    $nombre = trim($nombre ?? '');
    if ($nombre === '') {
        return 'EL';
    }
    $partes = preg_split('/\s+/u', $nombre, -1, PREG_SPLIT_NO_EMPTY);
    if (!$partes) {
        return 'EL';
    }
    $primera = mb_substr($partes[0], 0, 1);
    $segunda = count($partes) > 1 ? mb_substr($partes[1], 0, 1) : '';
    return mb_strtoupper($primera . $segunda);
}

/**
 * Devuelve la lista oficial de distritos de la provincia de Cañete.
 */
function distritos_canete(): array
{
    return [
        'San Vicente de Cañete',
        'Imperial',
        'Nuevo Imperial',
        'Mala',
        'Asia',
        'Lunahuaná',
        'Quilmaná',
        'Cerro Azul',
        'San Luis',
        'Chilca',
        'San Antonio',
        'Calango',
        'Coayllo',
        'Pacarán',
        'Santa Cruz de Flores',
        'Zúñiga',
    ];
}

/**
 * Renderiza un estado vacío moderno con ilustración SVG simple.
 */
function render_estado_vacio(
    string $titulo,
    string $mensaje,
    ?string $textoBoton = null,
    ?string $urlBoton = null
): string {
    $html = '<div class="estado-vacio text-center p-4 p-md-5">';
    $html .= '<div class="estado-vacio-ilustracion mx-auto mb-3">';
    $html .= '<svg viewBox="0 0 120 96" width="110" height="88" aria-hidden="true">'
        . '<circle cx="60" cy="48" r="40" fill="#ECFDF5"/>'
        . '<rect x="30" y="34" width="60" height="42" rx="10" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="2.5"/>'
        . '<path d="M26 36l6-12h56l6 12a6 6 0 0 1-11.5 2 6 6 0 0 1-11 0 6 6 0 0 1-11.5 0 6 6 0 0 1-11 0 6 6 0 0 1-11.5 0A6 6 0 0 1 26 36z" fill="#16A34A" fill-opacity="0.18" stroke="#16A34A" stroke-width="2"/>'
        . '<circle cx="60" cy="56" r="8" fill="#E2E8F0"/>'
        . '<path d="M56 56l3 3 5-6" fill="none" stroke="#16A34A" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>'
        . '</svg>';
    $html .= '</div>';
    $html .= '<h3 class="h5 fw-bold mb-1">' . e($titulo) . '</h3>';
    $html .= '<p class="text-muted small mb-0 mx-auto" style="max-width: 420px;">' . e($mensaje) . '</p>';
    if ($textoBoton && $urlBoton) {
        $html .= '<a class="btn btn-verde btn-sm mt-3 px-4" href="' . e($urlBoton) . '">'
            . e($textoBoton) . '</a>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * Devuelve la tienda del emprendedor logueado junto con su plan (o null si no tiene).
 */
function tienda_de_usuario(PDO $pdo, int $usuarioId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM tiendas WHERE usuario_id = ? LIMIT 1');
    $stmt->execute([$usuarioId]);
    $tienda = $stmt->fetch();

    return $tienda ?: null;
}

/**
 * Devuelve la última solicitud de aprobación de una tienda.
 */
function solicitud_de_tienda(PDO $pdo, int $tiendaId): ?array
{
    try {
        $stmt = $pdo->prepare(
            'SELECT s.*, u.nombre AS revisor_nombre
             FROM solicitudes_tienda s
             LEFT JOIN usuarios u ON u.id = s.revisado_por
             WHERE s.tienda_id = ?
             ORDER BY s.id DESC
             LIMIT 1'
        );
        $stmt->execute([$tiendaId]);
        $sol = $stmt->fetch();
        return $sol ?: null;
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * Catálogo de respaldo de planes (por si la tabla aún no se consultó).
 */
function planes_catalogo_defecto(): array
{
    return [
        [
            'id' => 1,
            'codigo' => 'gratis',
            'nombre' => 'Gratis',
            'precio' => 0.00,
            'max_productos' => 10,
            'prioridad' => 0,
            'destacado' => 0,
            'estadisticas' => 0,
            'descripcion' => 'Ideal para comenzar en EmprendeLocal. Hasta 10 productos y presencia en el directorio.',
        ],
        [
            'id' => 2,
            'codigo' => 'impulso',
            'nombre' => 'Impulso',
            'precio' => 10.00,
            'max_productos' => 30,
            'prioridad' => 1,
            'destacado' => 1,
            'estadisticas' => 0,
            'descripcion' => 'Hasta 30 productos, aparece en Destacados, prioridad en listados e insignia visible.',
        ],
        [
            'id' => 3,
            'codigo' => 'premium',
            'nombre' => 'Premium',
            'precio' => 25.00,
            'max_productos' => null,
            'prioridad' => 2,
            'destacado' => 1,
            'estadisticas' => 1,
            'descripcion' => 'Productos ilimitados, banner en portada, insignia Premium, estadísticas y soporte prioritario.',
        ],
    ];
}

/**
 * Obtiene los planes disponibles desde MySQL (con respaldo seguro).
 */
function obtener_planes(PDO $pdo): array
{
    try {
        $filas = $pdo->query(
            'SELECT id, codigo, nombre, precio, max_productos, prioridad, destacado, estadisticas, descripcion
             FROM planes ORDER BY precio ASC, id ASC'
        )->fetchAll();
        return !empty($filas) ? $filas : planes_catalogo_defecto();
    } catch (PDOException $e) {
        return planes_catalogo_defecto();
    }
}

/**
 * Revisa los planes vencidos al cargar la página y devuelve a Gratis
 * aquellas tiendas cuya fecha de vencimiento ya pasó.
 */
function verificar_vencimiento_planes(PDO $pdo): void
{
    static $verificado = false;
    if ($verificado) {
        return;
    }
    $verificado = true;

    try {
        $pdo->exec(
            "UPDATE suscripciones
             SET estado = 'vencida'
             WHERE estado = 'activa' AND fecha_fin < CURRENT_DATE"
        );
        $pdo->exec(
            "UPDATE tiendas
             SET plan_id = 1, plan_inicio = NULL, plan_fin = NULL
             WHERE plan_id <> 1 AND plan_fin IS NOT NULL AND plan_fin < CURRENT_DATE"
        );
    } catch (PDOException $e) {
        // Silencioso si las tablas de planes aún no existen.
    }
}

/**
 * Devuelve el plan vigente de una tienda (o el plan Gratis si venció).
 */
function plan_de_tienda(PDO $pdo, array $tienda): array
{
    verificar_vencimiento_planes($pdo);

    $defecto = planes_catalogo_defecto()[0];
    $planId = (int) ($tienda['plan_id'] ?? 1);
    $planFin = $tienda['plan_fin'] ?? null;

    if ($planId !== 1 && !empty($planFin) && $planFin < date('Y-m-d')) {
        return $defecto;
    }

    try {
        $stmt = $pdo->prepare('SELECT * FROM planes WHERE id = ? LIMIT 1');
        $stmt->execute([$planId]);
        $plan = $stmt->fetch();
        return $plan ?: $defecto;
    } catch (PDOException $e) {
        return $defecto;
    }
}

/**
 * Expresión SQL para obtener la prioridad vigente del plan de una tienda.
 */
function sql_prioridad_plan(string $aliasTienda = 't', string $aliasPlan = 'pl'): string
{
    return "CASE
                WHEN {$aliasPlan}.codigo IS NULL OR {$aliasPlan}.codigo = 'gratis' THEN 0
                WHEN {$aliasTienda}.plan_fin IS NULL OR {$aliasTienda}.plan_fin >= CURRENT_DATE THEN {$aliasPlan}.prioridad
                ELSE 0
            END";
}

/**
 * Expresión SQL para obtener el código de plan vigente de una tienda.
 */
function sql_codigo_plan(string $aliasTienda = 't', string $aliasPlan = 'pl'): string
{
    return "CASE
                WHEN {$aliasPlan}.codigo IS NULL OR {$aliasPlan}.codigo = 'gratis' THEN 'gratis'
                WHEN {$aliasTienda}.plan_fin IS NULL OR {$aliasTienda}.plan_fin >= CURRENT_DATE THEN {$aliasPlan}.codigo
                ELSE 'gratis'
            END";
}

/**
 * Suma una visita a la tienda (una vez por sesión para evitar inflado por recargas).
 */
function registrar_visita_tienda(PDO $pdo, int $tiendaId): void
{
    if ($tiendaId <= 0) {
        return;
    }
    iniciar_sesion_segura();
    if (!isset($_SESSION['tiendas_visitadas']) || !is_array($_SESSION['tiendas_visitadas'])) {
        $_SESSION['tiendas_visitadas'] = [];
    }
    if (!empty($_SESSION['tiendas_visitadas'][$tiendaId])) {
        return;
    }
    try {
        $stmt = $pdo->prepare('UPDATE tiendas SET visitas = visitas + 1 WHERE id = ?');
        $stmt->execute([$tiendaId]);
        $_SESSION['tiendas_visitadas'][$tiendaId] = true;
    } catch (PDOException $e) {
        // Ignorar si la columna aún no existe.
    }
}

/**
 * Actualiza el estado de una solicitud de tienda y sincroniza tiendas.estado.
 */
function resolver_solicitud_tienda(
    PDO $pdo,
    int $tiendaId,
    string $nuevoEstadoSolicitud,
    int $adminId,
    ?string $motivoRechazo = null
): void {
    $estadosPermitidos = ['en_revision', 'aprobada', 'rechazada'];
    if (!in_array($nuevoEstadoSolicitud, $estadosPermitidos, true)) {
        throw new InvalidArgumentException('Estado de solicitud no válido.');
    }

    $pdo->beginTransaction();
    try {
        // Estado equivalente en la tabla tiendas.
        $estadoTienda = $nuevoEstadoSolicitud === 'aprobada'
            ? 'activa'
            : ($nuevoEstadoSolicitud === 'rechazada' ? 'inactiva' : 'pendiente');

        $stmt = $pdo->prepare('UPDATE tiendas SET estado = ? WHERE id = ?');
        $stmt->execute([$estadoTienda, $tiendaId]);

        // Verificamos si ya existe una fila en solicitudes_tienda.
        $stmt = $pdo->prepare('SELECT id FROM solicitudes_tienda WHERE tienda_id = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$tiendaId]);
        $solId = $stmt->fetchColumn();

        $motivoFinal = ($nuevoEstadoSolicitud === 'rechazada') ? trim((string) $motivoRechazo) : null;

        if ($solId) {
            $stmt = $pdo->prepare(
                'UPDATE solicitudes_tienda
                 SET estado = ?, motivo_rechazo = ?, fecha_revision = NOW(), revisado_por = ?
                 WHERE id = ?'
            );
            $stmt->execute([$nuevoEstadoSolicitud, $motivoFinal, $adminId, (int) $solId]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO solicitudes_tienda (tienda_id, estado, motivo_rechazo, fecha_revision, revisado_por)
                 VALUES (?, ?, ?, NOW(), ?)'
            );
            $stmt->execute([$tiendaId, $nuevoEstadoSolicitud, $motivoFinal, $adminId]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Envía cabeceras para evitar que el navegador muestre stock o carrito en caché.
 */
function evitar_cache_navegador(): void
{
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }
}

/**
 * Cambia el estado de un pedido dentro de una transacción PDO.
 * Si pasa a 'cancelado', devuelve el stock de sus productos una sola vez
 * (controlado con stock_devuelto = 0 -> 1 y bloqueo FOR UPDATE).
 */
function cambiar_estado_pedido(
    PDO $pdo,
    int $pedidoId,
    string $nuevoEstado,
    ?int $tiendaIdPropietaria = null,
    ?int $clienteIdPropietario = null
): bool {
    $estados = estados_pedido();
    if (!isset($estados[$nuevoEstado])) {
        throw new RuntimeException('El estado seleccionado no es válido.');
    }

    $iniciaTransaccion = !$pdo->inTransaction();
    if ($iniciaTransaccion) {
        $pdo->beginTransaction();
    }

    try {
        $sql = 'SELECT id, tienda_id, cliente_id, estado, stock_devuelto
                FROM pedidos WHERE id = ?';
        $params = [$pedidoId];
        if ($tiendaIdPropietaria !== null) {
            $sql .= ' AND tienda_id = ?';
            $params[] = $tiendaIdPropietaria;
        }
        if ($clienteIdPropietario !== null) {
            $sql .= ' AND cliente_id = ?';
            $params[] = $clienteIdPropietario;
        }
        $sql .= ' FOR UPDATE';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $pedido = $stmt->fetch();

        if (!$pedido) {
            throw new RuntimeException('El pedido no existe o no tienes permiso para modificarlo.');
        }

        $estadoActual = $pedido['estado'];
        $stockYaDevuelto = ((int) ($pedido['stock_devuelto'] ?? 0) === 1);

        if ($clienteIdPropietario !== null && $nuevoEstado === 'cancelado'
            && $estadoActual !== 'pendiente' && $estadoActual !== 'cancelado') {
            throw new RuntimeException('Solo puedes cancelar pedidos que aún estén pendientes.');
        }

        if ($estadoActual === 'cancelado' && $nuevoEstado !== 'cancelado') {
            throw new RuntimeException('Un pedido cancelado no puede reactivarse porque su stock ya fue devuelto.');
        }

        if ($estadoActual === $nuevoEstado
            && ($nuevoEstado !== 'cancelado' || $stockYaDevuelto)) {
            if ($iniciaTransaccion) {
                $pdo->commit();
            }
            return false;
        }

        if ($nuevoEstado === 'cancelado' && !$stockYaDevuelto) {
            $stmtDet = $pdo->prepare('SELECT producto_id, cantidad FROM detalle_pedido WHERE pedido_id = ?');
            $stmtDet->execute([$pedidoId]);
            $detalles = $stmtDet->fetchAll();
            if (!$detalles) {
                throw new RuntimeException('No se puede cancelar el pedido porque no tiene productos asociados.');
            }

            $stmtUpdStock = $pdo->prepare('UPDATE productos SET stock = stock + ? WHERE id = ?');
            foreach ($detalles as $det) {
                $stmtUpdStock->bindValue(1, (int) $det['cantidad'], PDO::PARAM_INT);
                $stmtUpdStock->bindValue(2, (int) $det['producto_id'], PDO::PARAM_INT);
                $stmtUpdStock->execute();
                if ($stmtUpdStock->rowCount() !== 1) {
                    throw new RuntimeException('No se pudo devolver el stock de uno de los productos del pedido.');
                }
            }

            $stmtUpd = $pdo->prepare(
                "UPDATE pedidos SET estado = 'cancelado', stock_devuelto = 1
                 WHERE id = ? AND stock_devuelto = 0"
            );
            $stmtUpd->execute([$pedidoId]);
            if ($stmtUpd->rowCount() !== 1) {
                throw new RuntimeException('No se pudo registrar la devolución de stock del pedido.');
            }
        } else {
            $stmtUpd = $pdo->prepare('UPDATE pedidos SET estado = ? WHERE id = ?');
            $stmtUpd->execute([$nuevoEstado, $pedidoId]);
        }

        if ($iniciaTransaccion) {
            $pdo->commit();
        }
        return true;
    } catch (Throwable $e) {
        if ($iniciaTransaccion && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Lista de estados posibles de un pedido con su texto para mostrar.
 */
function estados_pedido(): array
{
    return [
        'pendiente'      => 'Pendiente',
        'confirmado'     => 'Confirmado',
        'en_preparacion' => 'En preparación',
        'enviado'        => 'Enviado',
        'entregado'      => 'Entregado',
        'cancelado'      => 'Cancelado',
    ];
}

/**
 * Clase de color de Bootstrap según el estado del pedido.
 */
function clase_estado_pedido(string $estado): string
{
    switch ($estado) {
        case 'pendiente':      return 'text-bg-warning';
        case 'confirmado':     return 'text-bg-info';
        case 'en_preparacion': return 'text-bg-primary';
        case 'enviado':        return 'text-bg-primary';
        case 'entregado':      return 'text-bg-success';
        case 'cancelado':      return 'text-bg-danger';
        default:               return 'text-bg-secondary';
    }
}

/**
 * Guarda una imagen subida por el usuario y devuelve su nuevo nombre.
 * Devuelve null si no se envió ningún archivo.
 * Lanza RuntimeException con un mensaje amigable si algo está mal.
 *
 * Solo acepta jpg, png y webp de hasta 2 MB. El nombre se genera al azar
 * para no confiar en el nombre original del archivo.
 */
function subir_imagen(array $archivo, string $prefijo = 'img'): ?string
{
    // ¿El usuario envió un archivo?
    if (!isset($archivo['error']) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Ocurrió un error al subir la imagen.');
    }
    // Límite de tamaño: 2 MB.
    if ($archivo['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('La imagen no debe superar los 2 MB.');
    }

    // getimagesize() confirma que realmente sea una imagen.
    $info = @getimagesize($archivo['tmp_name']);
    $permitidos = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    if ($info === false || !isset($permitidos[$info[2]])) {
        throw new RuntimeException('Formato no permitido. Usa JPG, PNG o WEBP.');
    }

    $extension = $permitidos[$info[2]];
    $mimes = [
        'jpg'  => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];
    // Nombre único: prefijo + fecha + valor aleatorio.
    $nuevoNombre = $prefijo . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;

    // En Vercel (sistema de archivos de solo lectura) o cuando Supabase Storage está configurado:
    if (defined('SUPABASE_URL') && SUPABASE_URL !== ''
        && defined('SUPABASE_SERVICE_ROLE_KEY') && SUPABASE_SERVICE_ROLE_KEY !== '') {
        $contenido = file_get_contents($archivo['tmp_name']);
        if ($contenido === false) {
            throw new RuntimeException('No se pudo leer el archivo temporal de la imagen.');
        }

        $urlObjeto = SUPABASE_URL . '/storage/v1/object/'
            . rawurlencode(SUPABASE_STORAGE_BUCKET) . '/' . rawurlencode($nuevoNombre);

        $ch = curl_init($urlObjeto);
        if ($ch === false) {
            throw new RuntimeException('No se pudo iniciar la subida de la imagen.');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $contenido,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . SUPABASE_SERVICE_ROLE_KEY,
                'apikey: ' . SUPABASE_SERVICE_ROLE_KEY,
                'Content-Type: ' . $mimes[$extension],
                'x-upsert: true',
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 25,
        ]);

        $respuesta = curl_exec($ch);
        $codigoHttp = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($respuesta === false || $codigoHttp < 200 || $codigoHttp >= 300) {
            throw new RuntimeException('No se pudo guardar la imagen en Supabase Storage.');
        }

        return $nuevoNombre;
    }

    if (function_exists('env_valor') && (env_valor('VERCEL') !== '' || env_valor('VERCEL_ENV') !== '')) {
        throw new RuntimeException(
            'La subida de imágenes en producción requiere configurar SUPABASE_URL y SUPABASE_SERVICE_ROLE_KEY.'
        );
    }

    // Creamos la carpeta de subidas si no existe (entorno local).
    if (!is_dir(RUTA_UPLOADS)) {
        mkdir(RUTA_UPLOADS, 0775, true);
    }

    $destino = RUTA_UPLOADS . '/' . $nuevoNombre;
    if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
        throw new RuntimeException('No se pudo guardar la imagen en el servidor.');
    }

    return $nuevoNombre;
}

/**
 * Lee el carrito guardado en la sesión y lo cruza con la base de datos.
 * Nunca usamos precios guardados en la sesión: siempre se leen de MySQL.
 *
 * Devuelve:
 *   ['items' => [...], 'total' => float, 'cantidad' => int]
 *
 * Cada item incluye: id, nombre, precio, foto, stock, activo,
 * tienda_id, tienda_nombre, tienda_estado, categoria, cantidad,
 * subtotal y "disponible" (se puede comprar hoy).
 */
function carrito_detallado(PDO $pdo): array
{
    iniciar_sesion_segura();

    $carrito = $_SESSION['carrito'] ?? [];
    if (!is_array($carrito)) {
        $carrito = [];
    }

    $resultado = ['items' => [], 'total' => 0.0, 'cantidad' => 0];

    // Nos quedamos solo con ids válidos.
    $ids = [];
    foreach ($carrito as $id => $cantidad) {
        $id = (int) $id;
        if ($id > 0 && (int) $cantidad > 0) {
            $ids[] = $id;
        }
    }
    if (empty($ids)) {
        return $resultado;
    }

    // Un marcador "?" por cada id para la consulta preparada.
    $marcadores = implode(',', array_fill(0, count($ids), '?'));

    $sql = "SELECT p.id, p.nombre, p.precio, p.descuento, p.foto, p.stock, p.activo, p.tienda_id,
                   t.nombre_comercial AS tienda_nombre, t.estado AS tienda_estado,
                   c.nombre AS categoria
            FROM productos p
            JOIN tiendas t ON t.id = p.tienda_id
            JOIN categorias c ON c.id = p.categoria_id
            WHERE p.id IN ($marcadores)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($ids);

    foreach ($stmt->fetchAll() as $p) {
        $id = (int) $p['id'];
        $cantidad = (int) ($carrito[$id] ?? 0);
        if ($cantidad <= 0) {
            continue;
        }

        $descuento = (float) ($p['descuento'] ?? 0);
        $precio = $descuento > 0
            ? (float) $p['precio'] * (1 - $descuento / 100)
            : (float) $p['precio'];
        $subtotal = $precio * $cantidad;

        $p['cantidad'] = $cantidad;
        $p['subtotal'] = $subtotal;
        $p['disponible'] = (
            (int) $p['activo'] === 1
            && $p['tienda_estado'] === 'activa'
            && (int) $p['stock'] >= $cantidad
        );

        $resultado['items'][] = $p;
        $resultado['total'] += $subtotal;
        $resultado['cantidad'] += $cantidad;
    }

    return $resultado;
}

/**
 * Genera (o reutiliza) un token CSRF para proteger formularios.
 * El token se guarda en la sesión y se envía en un campo oculto.
 */
function csrf_token(): string
{
    iniciar_sesion_segura();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Comprueba que el token CSRF enviado en un formulario sea válido.
 * Si no coincide, detiene la ejecución con un mensaje amigable.
 */
function verificar_csrf(): void
{
    $enviado = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $enviado)) {
        http_response_code(403);
        exit('Solicitud no válida. Recarga la página e intenta de nuevo.');
    }
}

/**
 * Manejador global para excepciones no capturadas en páginas web.
 * Evita mostrar trazas técnicas al usuario y presenta error.php.
 */
if (PHP_SAPI !== 'cli') {
    set_exception_handler(function (Throwable $e): void {
        static $enError = false;
        if ($enError) {
            http_response_code(500);
            exit('Ocurrió un problema inesperado.');
        }
        $enError = true;

        if (!headers_sent()) {
            http_response_code(500);
            $rutaError = __DIR__ . '/../error.php';
            if (file_exists($rutaError)) {
                require $rutaError;
                exit;
            }
        }
        exit('Ocurrió un problema inesperado. Por favor vuelve al inicio.');
    });
}
