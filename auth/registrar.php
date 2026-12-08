<?php
/**
 * auth/registrar.php
 * ------------------------------------------------------------------
 * Registro split-screen para clientes (?tipo=cliente) y
 * emprendedores (?tipo=emprendedor, con soporte ?plan=gratis|impulso|premium).
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';

if (usuario_actual()) {
    redirigir(url_panel(usuario_actual()['rol']));
}

$tipo = $_GET['tipo'] ?? 'cliente';
if (!in_array($tipo, ['cliente', 'emprendedor'], true)) {
    $tipo = 'cliente';
}
$esEmprendedor = ($tipo === 'emprendedor');

$planPreseleccionado = $_GET['plan'] ?? 'gratis';
if (!in_array($planPreseleccionado, ['gratis', 'impulso', 'premium'], true)) {
    $planPreseleccionado = 'gratis';
}

$rubrosDisponibles = [];
$planes = planes_catalogo_defecto();
try {
    $pdoInit = getConexion();
    $rubrosDisponibles = $pdoInit->query('SELECT nombre FROM categorias ORDER BY nombre ASC')->fetchAll(PDO::FETCH_COLUMN);
    $planes = obtener_planes($pdoInit);
} catch (PDOException $e) {
    // Respaldo si aún no hay conexión o tabla.
}
if (empty($rubrosDisponibles)) {
    $rubrosDisponibles = ['Ropa y moda', 'Belleza', 'Tecnología', 'Alimentos', 'Hogar', 'Librería'];
}
if (!in_array('Otros', $rubrosDisponibles, true)) {
    $rubrosDisponibles[] = 'Otros';
}

$distritos = distritos_canete();

$datos = [
    'nombre'           => '',
    'correo'           => '',
    'telefono'         => '',
    'nombre_comercial' => '',
    'descripcion'      => '',
    'rubro'            => '',
    'distrito'         => 'San Vicente de Cañete',
    'plan_codigo'      => $planPreseleccionado,
];

$errores = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    verificar_csrf();

    foreach ($datos as $campo => $valor) {
        $datos[$campo] = trim((string) ($_POST[$campo] ?? $valor));
    }
    if (!in_array($datos['plan_codigo'], ['gratis', 'impulso', 'premium'], true)) {
        $datos['plan_codigo'] = 'gratis';
    }

    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if (mb_strlen($datos['nombre']) < 3) {
        $errores[] = 'El nombre debe tener al menos 3 caracteres.';
    }
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El correo electrónico no es válido.';
    }
    if (mb_strlen($password) < 6) {
        $errores[] = 'La contraseña debe tener al menos 6 caracteres.';
    }
    if ($password !== $password2) {
        $errores[] = 'Las contraseñas no coinciden.';
    }

    if ($esEmprendedor) {
        if (preg_match('/\A[0-9]{9}\z/', $datos['telefono']) !== 1) {
            $errores[] = 'El celular/WhatsApp debe tener exactamente 9 dígitos numéricos.';
        }
        if (mb_strlen($datos['nombre_comercial']) < 3) {
            $errores[] = 'Escribe el nombre comercial de tu negocio (mínimo 3 caracteres).';
        }
        if ($datos['rubro'] === '') {
            $errores[] = 'Selecciona la categoría de tu emprendimiento.';
        }
        if ($datos['distrito'] === '') {
            $errores[] = 'Selecciona el distrito de tu negocio.';
        }
    }

    if (empty($errores)) {
        $pdo = null;
        try {
            $pdo = getConexion();

            $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE correo = ? LIMIT 1');
            $stmt->execute([$datos['correo']]);

            if ($stmt->fetch()) {
                $errores[] = 'Ese correo ya está registrado. Inicia sesión o usa otro correo.';
            } else {
                $pdo->beginTransaction();

                $hash = password_hash($password, PASSWORD_DEFAULT);
                $rol  = $esEmprendedor ? 'emprendedor' : 'cliente';

                $stmt = $pdo->prepare(
                    "INSERT INTO usuarios (nombre, correo, password_hash, rol, estado)
                     VALUES (?, ?, ?, ?, 'activo')"
                );
                $stmt->execute([$datos['nombre'], $datos['correo'], $hash, $rol]);
                $usuarioId = (int) $pdo->lastInsertId('usuarios_id_seq');

                if ($esEmprendedor) {
                    // Buscamos el plan elegido.
                    $planElegido = null;
                    foreach ($planes as $pl) {
                        if ($pl['codigo'] === $datos['plan_codigo']) {
                            $planElegido = $pl;
                            break;
                        }
                    }
                    $planId = $planElegido ? (int) $planElegido['id'] : 1;
                    $esPago = $planElegido && (float) $planElegido['precio'] > 0;
                    $planInicio = date('Y-m-d');
                    $planFin = $esPago ? date('Y-m-d', strtotime('+30 days')) : null;

                    $stmt = $pdo->prepare(
                        "INSERT INTO tiendas
                            (usuario_id, nombre_comercial, descripcion, rubro, distrito, telefono, plan_id, plan_inicio, plan_fin, estado)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')"
                    );
                    $stmt->execute([
                        $usuarioId,
                        $datos['nombre_comercial'],
                        $datos['descripcion'],
                        $datos['rubro'],
                        $datos['distrito'],
                        $datos['telefono'],
                        $planId,
                        $planInicio,
                        $planFin,
                    ]);
                    $tiendaId = (int) $pdo->lastInsertId('tiendas_id_seq');

                    // Creamos el registro de solicitud de aprobación.
                    $stmt = $pdo->prepare(
                        "INSERT INTO solicitudes_tienda (tienda_id, estado)
                         VALUES (?, 'enviada')"
                    );
                    $stmt->execute([$tiendaId]);

                    // Si eligió un plan de pago (simulado), registramos la suscripción inicial.
                    if ($esPago && $planFin !== null) {
                        $stmt = $pdo->prepare(
                            "INSERT INTO suscripciones (tienda_id, plan_id, monto, estado, fecha_inicio, fecha_fin, metodo)
                             VALUES (?, ?, ?, 'activa', ?, ?, 'simulado')"
                        );
                        $stmt->execute([
                            $tiendaId,
                            $planId,
                            (float) $planElegido['precio'],
                            $planInicio,
                            $planFin,
                        ]);
                    }
                }

                $pdo->commit();

                if ($esEmprendedor) {
                    // Inicia sesión automáticamente y redirige al seguimiento de solicitud.
                    session_regenerate_id(true);
                    $_SESSION['usuario'] = [
                        'id'     => $usuarioId,
                        'nombre' => $datos['nombre'],
                        'correo' => $datos['correo'],
                        'rol'    => 'emprendedor',
                    ];
                    $_SESSION['mensaje'] = '¡Solicitud enviada! Aquí puedes seguir el estado de tu registro.';
                    redirigir(BASE_URL . '/emprendedor/solicitud.php');
                }

                $_SESSION['mensaje'] = 'Cuenta creada con éxito. Ya puedes iniciar sesión.';
                redirigir(BASE_URL . '/auth/login.php?rol=cliente');
            }
        } catch (PDOException $e) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errores[] = 'No se pudo completar el registro. Intenta de nuevo.';
        }
    }
}

$tituloPagina = $esEmprendedor ? 'Registra tu emprendimiento' : 'Crear cuenta de cliente';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($tituloPagina); ?> | EmprendeLocal</title>

    <link rel="icon" type="image/svg+xml" href="<?php echo BASE_URL; ?>/assets/img/brand/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo BASE_URL; ?>/assets/img/brand/favicon.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script>
        (function () {
            try {
                var guardado = localStorage.getItem('emprendelocal_theme');
                var prefiereOscuro = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var tema = (guardado === 'dark' || guardado === 'light') ? guardado : (prefiereOscuro ? 'dark' : 'light');
                document.documentElement.setAttribute('data-bs-theme', tema);
            } catch (e) {}
        })();
    </script>
    <link href="<?php echo BASE_URL; ?>/assets/css/auth.css" rel="stylesheet">
</head>
<body class="auth-body">

<button type="button"
        class="btn auth-tema-toggle"
        data-tema-toggle
        aria-label="Cambiar a modo oscuro"
        aria-pressed="false"
        title="Cambiar entre modo claro y oscuro">
    <i class="bi bi-moon-stars-fill" aria-hidden="true" data-tema-icono></i>
</button>

<div class="auth-card auth-card--registro">
    <div class="row g-0">
        <!-- Panel izquierdo -->
        <div class="col-lg-5">
            <div class="auth-visual <?php echo $esEmprendedor ? 'auth-visual--registro' : 'auth-visual--cliente'; ?>">
                <img src="<?php echo BASE_URL; ?>/assets/img/comunidad/<?php echo $esEmprendedor ? 'canete-plaza.jpg' : 'login-cliente.jpg'; ?>"
                     alt="Comunidad EmprendeLocal Cañete" class="auth-visual-img">
                <div class="auth-visual-overlay"></div>

                <div class="auth-visual-contenido">
                    <a href="<?php echo BASE_URL; ?>/index.php" class="d-inline-block mb-4">
                        <img src="<?php echo BASE_URL; ?>/assets/img/brand/logo-blanco.svg"
                             alt="EmprendeLocal" class="auth-logo-img">
                    </a>

                    <?php if ($esEmprendedor): ?>
                        <span class="auth-badge-tema mb-3">
                            <i class="bi bi-rocket-takeoff-fill"></i> Emprendedores de Cañete
                        </span>
                        <h1 class="h2 fw-bold mb-3">¡Haz crecer tu emprendimiento!</h1>
                        <p class="small opacity-90 mb-4">
                            Registra tu negocio y forma parte de la comunidad emprendedora de Cañete.
                        </p>

                        <div class="d-grid gap-3 mb-4">
                            <div class="d-flex align-items-center gap-3">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white bg-opacity-15 flex-shrink-0"
                                      style="width: 42px; height: 42px;">
                                    <i class="bi bi-people-fill text-warning"></i>
                                </span>
                                <div>
                                    <div class="fw-bold small">Conecta con clientes</div>
                                    <div class="opacity-75" style="font-size: 0.78rem;">Recibe pedidos directos sin intermediarios.</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white bg-opacity-15 flex-shrink-0"
                                      style="width: 42px; height: 42px;">
                                    <i class="bi bi-graph-up-arrow text-info"></i>
                                </span>
                                <div>
                                    <div class="fw-bold small">Haz crecer tu negocio</div>
                                    <div class="opacity-75" style="font-size: 0.78rem;">Controla tu catálogo, stock y ventas fácilmente.</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white bg-opacity-15 flex-shrink-0"
                                      style="width: 42px; height: 42px;">
                                    <i class="bi bi-geo-alt-fill text-success"></i>
                                </span>
                                <div>
                                    <div class="fw-bold small">Promociona en tu distrito</div>
                                    <div class="opacity-75" style="font-size: 0.78rem;">Llega a vecinos de San Vicente, Imperial, Mala y más.</div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <span class="auth-badge-tema mb-3">
                            <i class="bi bi-bag-heart-fill"></i> Registro de Clientes
                        </span>
                        <h1 class="h2 fw-bold mb-3">Compra local, apoya lo nuestro</h1>
                        <p class="small opacity-90 mb-4">
                            Crea tu cuenta gratis en segundos para guardar tu historial de pedidos y calificar a tus tiendas favoritas de Cañete.
                        </p>
                    <?php endif; ?>
                </div>

                <?php if ($esEmprendedor): ?>
                    <div class="auth-visual-contenido mt-auto d-none d-lg-block">
                        <div class="rounded-4 overflow-hidden border border-white border-opacity-25 shadow-sm">
                            <img src="<?php echo BASE_URL; ?>/assets/img/comunidad/canete-plaza.jpg"
                                 alt="Cañete, Perú"
                                 style="width: 100%; height: 150px; object-fit: cover;">
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2 small opacity-75">
                            <span>Cañete, Perú · EmprendeLocal</span>
                            <a href="<?php echo BASE_URL; ?>/index.php" class="text-white text-decoration-none">Volver al inicio</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="auth-visual-contenido mt-auto d-none d-lg-flex justify-content-between small opacity-75 pt-3 border-top border-white border-opacity-25">
                        <span>Hecho en Cañete</span>
                        <a href="<?php echo BASE_URL; ?>/index.php" class="text-white text-decoration-none">Volver al inicio</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Panel derecho formulario -->
        <div class="col-lg-7">
            <div class="auth-form-panel">
                <div class="auth-tabs-rol mb-4">
                    <a href="<?php echo BASE_URL; ?>/auth/registrar.php?tipo=cliente"
                       class="auth-tab-rol <?php echo !$esEmprendedor ? 'active' : ''; ?>">
                        <i class="bi bi-person me-1"></i> Soy cliente
                    </a>
                    <a href="<?php echo BASE_URL; ?>/auth/registrar.php?tipo=emprendedor"
                       class="auth-tab-rol <?php echo $esEmprendedor ? 'active' : ''; ?>">
                        <i class="bi bi-shop me-1"></i> Quiero emprender
                    </a>
                </div>

                <h2 class="h4 fw-bold mb-1">
                    <?php echo $esEmprendedor ? 'Solicitud de registro de tienda' : 'Crea tu cuenta de cliente'; ?>
                </h2>
                <p class="small text-muted mb-4">
                    <?php echo $esEmprendedor
                        ? 'Completa los datos de tu negocio. Podrás hacer seguimiento en línea al instante.'
                        : 'Solo toma un minuto y podrás comprar en todas las tiendas locales.'; ?>
                </p>

                <?php if (!empty($errores)): ?>
                    <div class="alert alert-danger py-2 small rounded-3">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errores as $msg): ?>
                                <li><?php echo e($msg); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post"
                      action="<?php echo BASE_URL; ?>/auth/registrar.php?tipo=<?php echo e($tipo); ?>"
                      id="formRegistro" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

                    <?php if ($esEmprendedor): ?>
                        <div class="reg-seccion-titulo">1. Datos personales</div>
                    <?php endif; ?>

                    <div class="row g-3 mb-3">
                        <div class="col-md-<?php echo $esEmprendedor ? '6' : '12'; ?>">
                            <label for="nombre" class="form-label small fw-semibold">Nombre completo</label>
                            <div class="auth-input-icono">
                                <i class="bi bi-person icono-izq"></i>
                                <input type="text" class="form-control" id="nombre" name="nombre"
                                       value="<?php echo e($datos['nombre']); ?>"
                                       placeholder="Ej. María Quispe" minlength="3" required>
                            </div>
                        </div>

                        <?php if ($esEmprendedor): ?>
                            <div class="col-md-6">
                                <label for="telefono" class="form-label small fw-semibold">Celular / WhatsApp</label>
                                <div class="auth-input-icono">
                                    <i class="bi bi-whatsapp icono-izq"></i>
                                    <input type="tel" class="form-control" id="telefono" name="telefono"
                                           value="<?php echo e($datos['telefono']); ?>"
                                           placeholder="999888777" inputmode="numeric"
                                           pattern="[0-9]{9}" minlength="9" maxlength="9" required>
                                </div>
                                <div class="invalid-feedback">Ingresa 9 dígitos numéricos.</div>
                            </div>
                        <?php endif; ?>

                        <div class="col-12">
                            <label for="correo" class="form-label small fw-semibold">Correo electrónico</label>
                            <div class="auth-input-icono">
                                <i class="bi bi-envelope icono-izq"></i>
                                <input type="email" class="form-control" id="correo" name="correo"
                                       value="<?php echo e($datos['correo']); ?>"
                                       placeholder="tu@correo.com" required>
                            </div>
                        </div>
                    </div>

                    <?php if ($esEmprendedor): ?>
                        <div class="reg-seccion-titulo mt-4">2. Información del emprendimiento</div>

                        <div class="row g-3 mb-3">
                            <div class="col-12">
                                <label for="nombre_comercial" class="form-label small fw-semibold">Nombre del negocio</label>
                                <div class="auth-input-icono">
                                    <i class="bi bi-shop icono-izq"></i>
                                    <input type="text" class="form-control" id="nombre_comercial" name="nombre_comercial"
                                           value="<?php echo e($datos['nombre_comercial']); ?>"
                                           placeholder="Ej. Artesanías del Valle" minlength="3" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="rubro" class="form-label small fw-semibold">Categoría / rubro</label>
                                <div class="auth-input-icono">
                                    <i class="bi bi-tag icono-izq"></i>
                                    <select class="form-select" id="rubro" name="rubro" required>
                                        <option value="">Selecciona...</option>
                                        <?php foreach ($rubrosDisponibles as $r): ?>
                                            <option value="<?php echo e($r); ?>"
                                                <?php echo $datos['rubro'] === $r ? 'selected' : ''; ?>>
                                                <?php echo e($r); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="distrito" class="form-label small fw-semibold">Distrito de Cañete</label>
                                <div class="auth-input-icono">
                                    <i class="bi bi-geo-alt icono-izq"></i>
                                    <select class="form-select" id="distrito" name="distrito" required>
                                        <?php foreach ($distritos as $dist): ?>
                                            <option value="<?php echo e($dist); ?>"
                                                <?php echo $datos['distrito'] === $dist ? 'selected' : ''; ?>>
                                                <?php echo e($dist); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="descripcion" class="form-label small fw-semibold">Descripción del negocio</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" rows="2"
                                          placeholder="Cuéntanos qué ofreces y qué hace especial a tu emprendimiento"><?php echo e($datos['descripcion']); ?></textarea>
                            </div>
                        </div>

                        <div class="reg-seccion-titulo mt-4">3. Plan inicial</div>
                        <div class="row g-2 mb-4">
                            <?php foreach ($planes as $pl): ?>
                                <div class="col-md-4">
                                    <input type="radio" class="btn-check plan-selector-radio"
                                           name="plan_codigo"
                                           id="plan-<?php echo e($pl['codigo']); ?>"
                                           value="<?php echo e($pl['codigo']); ?>"
                                           <?php echo $datos['plan_codigo'] === $pl['codigo'] ? 'checked' : ''; ?>>
                                    <label class="plan-selector-card" for="plan-<?php echo e($pl['codigo']); ?>">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold small text-dark"><?php echo e($pl['nombre']); ?></span>
                                            <span class="badge rounded-pill <?php echo (float) $pl['precio'] > 0 ? 'bg-success-subtle text-success-emphasis' : 'bg-light text-dark border'; ?>">
                                                <?php echo (float) $pl['precio'] > 0 ? formatear_precio((float) $pl['precio']) . '/mes' : 'Gratis'; ?>
                                            </span>
                                        </div>
                                        <div class="text-muted" style="font-size: 0.74rem;">
                                            <?php echo $pl['max_productos'] === null ? 'Productos ilimitados' : 'Hasta ' . (int) $pl['max_productos'] . ' productos'; ?>
                                        </div>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="reg-seccion-titulo mt-4"><?php echo $esEmprendedor ? '4. Seguridad' : 'Seguridad de tu cuenta'; ?></div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="password" class="form-label small fw-semibold">Contraseña</label>
                            <div class="auth-input-icono">
                                <i class="bi bi-lock icono-izq"></i>
                                <input type="password" class="form-control con-ojo" id="password" name="password"
                                       placeholder="Mínimo 6 caracteres" minlength="6" required>
                                <button type="button" class="btn-ojo-pass" data-toggle-pass="#password"
                                        aria-label="Mostrar u ocultar contraseña">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="password2" class="form-label small fw-semibold">Confirmar contraseña</label>
                            <div class="auth-input-icono">
                                <i class="bi bi-lock-fill icono-izq"></i>
                                <input type="password" class="form-control con-ojo" id="password2" name="password2"
                                       placeholder="Repite tu contraseña" minlength="6" required>
                                <button type="button" class="btn-ojo-pass" data-toggle-pass="#password2"
                                        aria-label="Mostrar u ocultar contraseña">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div id="feedbackPass2" class="small text-danger mt-1 d-none">
                                Las contraseñas no coinciden.
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-auth-principal w-100">
                        <i class="bi bi-check2-circle me-1"></i>
                        <?php echo $esEmprendedor ? 'Enviar solicitud de registro' : 'Crear mi cuenta'; ?>
                    </button>
                </form>

                <?php if (!$esEmprendedor): ?>
                    <div class="d-flex align-items-center my-3">
                        <hr class="flex-grow-1">
                        <span class="px-3 text-muted small">o</span>
                        <hr class="flex-grow-1">
                    </div>

                    <a href="<?php echo BASE_URL; ?>/auth/google_login.php"
                       class="btn btn-google-auth w-100 d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-google text-danger"></i>
                        <span>Continuar con Google</span>
                    </a>
                <?php endif; ?>

                <p class="text-center small mt-4 mb-0 text-muted">
                    ¿Ya tienes una cuenta?
                    <a href="<?php echo BASE_URL; ?>/auth/login.php?rol=<?php echo $esEmprendedor ? 'emprendedor' : 'cliente'; ?>"
                       class="fw-bold text-success text-decoration-none">
                        Inicia sesión
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo BASE_URL; ?>/assets/js/tema.js"></script>
<script>
document.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const input = document.querySelector(btn.getAttribute('data-toggle-pass'));
        if (!input) return;
        const icono = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            if (icono) icono.className = 'bi bi-eye-slash';
        } else {
            input.type = 'password';
            if (icono) icono.className = 'bi bi-eye';
        }
    });
});

const telInput = document.getElementById('telefono');
if (telInput) {
    telInput.addEventListener('input', function () {
        telInput.value = telInput.value.replace(/[^0-9]/g, '').slice(0, 9);
    });
}

const formRegistro = document.getElementById('formRegistro');
const pass1 = document.getElementById('password');
const pass2 = document.getElementById('password2');
const feedbackPass2 = document.getElementById('feedbackPass2');

if (formRegistro) {
    formRegistro.addEventListener('submit', function (e) {
        let ok = formRegistro.checkValidity();
        if (pass1 && pass2 && pass1.value !== pass2.value) {
            ok = false;
            pass2.setCustomValidity('No coincide');
            if (feedbackPass2) feedbackPass2.classList.remove('d-none');
        } else if (pass2) {
            pass2.setCustomValidity('');
            if (feedbackPass2) feedbackPass2.classList.add('d-none');
        }
        if (!ok) {
            e.preventDefault();
            e.stopPropagation();
        }
        formRegistro.classList.add('was-validated');
    });
}
</script>
</body>
</html>
