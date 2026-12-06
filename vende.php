<?php
/**
 * vende.php - Página de registro de tiendas
 * ------------------------------------------------------------------
 * Beneficios, pasos, planes para emprendedores, preguntas frecuentes y CTA.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/includes/funciones.php';

$planes = planes_catalogo_defecto();
try {
    $pdo = getConexion();
    $planes = obtener_planes($pdo);
} catch (PDOException $e) {
    // Usamos el catálogo de respaldo si la BD no está disponible.
}

$titulo_pagina = 'Registra tu tienda';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section class="hero-principal">
    <svg class="hero-decoracion-svg" viewBox="0 0 1440 520" preserveAspectRatio="none" aria-hidden="true">
        <circle cx="1220" cy="110" r="220" fill="#22C55E" fill-opacity="0.32"/>
        <path d="M0 440 C 380 370, 740 500, 1440 390 L 1440 520 L 0 520 Z" fill="#FFFFFF" fill-opacity="0.14"/>
    </svg>

    <div class="container position-relative">
        <div class="row align-items-center gy-4">
            <div class="col-lg-8">
                <span class="hero-chip">
                    <i class="bi bi-rocket-takeoff-fill"></i> Impulsa tu negocio en Cañete
                </span>
                <h1 class="mb-3">Registra tu tienda</h1>
                <p class="hero-subtitulo mb-4">
                    Lleva tu emprendimiento al mundo digital sin complicaciones. Publica tus productos,
                    controla tu stock en tiempo real y recibe pedidos de clientes de toda la provincia.
                </p>
                <div class="d-flex flex-wrap gap-3 align-items-center">
                    <a class="btn btn-verde btn-lg px-4"
                       href="<?php echo BASE_URL; ?>/auth/registrar.php?tipo=emprendedor">
                        <i class="bi bi-shop me-1"></i> Registrar mi tienda
                    </a>
                    <a class="btn btn-outline-light btn-lg px-4"
                       href="<?php echo BASE_URL; ?>/auth/login.php?rol=emprendedor">
                        Ya tengo tienda · Iniciar sesión
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Beneficios: ¿Por qué unirte? -->
<section class="container my-5">
    <div class="text-center mb-4">
        <h2 class="h3 seccion-titulo mb-2">¿Por qué unirte a EmprendeLocal?</h2>
        <p class="seccion-subtitulo mb-0">Todo lo que necesitas para empezar a vender en tu distrito.</p>
    </div>

    <div class="row g-4">
        <div class="col-md-4 reveal">
            <div class="categoria-card p-4">
                <span class="categoria-icono"><i class="bi bi-megaphone"></i></span>
                <h3 class="h5 fw-bold mb-2">Más visibilidad local</h3>
                <p class="small text-muted mb-0">
                    Tu tienda aparece en el catálogo junto a emprendedores verificados de Cañete.
                </p>
            </div>
        </div>
        <div class="col-md-4 reveal">
            <div class="categoria-card p-4">
                <span class="categoria-icono"><i class="bi bi-box-seam"></i></span>
                <h3 class="h5 fw-bold mb-2">Controla tu stock</h3>
                <p class="small text-muted mb-0">
                    Administra precios, fotos y stock automático con alertas cuando queden pocas unidades.
                </p>
            </div>
        </div>
        <div class="col-md-4 reveal">
            <div class="categoria-card p-4">
                <span class="categoria-icono"><i class="bi bi-graph-up-arrow"></i></span>
                <h3 class="h5 fw-bold mb-2">Revisa tus ventas</h3>
                <p class="small text-muted mb-0">
                    Gestiona tus pedidos paso a paso y visualiza tus productos más vendidos en tu panel.
                </p>
            </div>
        </div>
    </div>

    <div class="card card-moderna mt-5 reveal">
        <div class="card-body p-4 p-md-5">
            <h2 class="h4 seccion-titulo mb-3">¿Cómo empezar?</h2>
            <div class="row g-3 small">
                <div class="col-md-3">
                    <div class="p-3 rounded-4 bg-light h-100">
                        <span class="badge text-bg-success rounded-pill mb-2">Paso 1</span>
                        <div class="fw-bold mb-1">Envía tu solicitud</div>
                        <p class="text-muted mb-0">Completa el registro con tus datos personales y los de tu tienda.</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 rounded-4 bg-light h-100">
                        <span class="badge text-bg-success rounded-pill mb-2">Paso 2</span>
                        <div class="fw-bold mb-1">Aprobación rápida</div>
                        <p class="text-muted mb-0">Sigue en línea tu línea de tiempo mientras el equipo revisa tu negocio.</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 rounded-4 bg-light h-100">
                        <span class="badge text-bg-success rounded-pill mb-2">Paso 3</span>
                        <div class="fw-bold mb-1">Publica tu catálogo</div>
                        <p class="text-muted mb-0">Sube fotos, precios y stock desde tu panel privado de emprendedor.</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 rounded-4 bg-light h-100">
                        <span class="badge text-bg-success rounded-pill mb-2">Paso 4</span>
                        <div class="fw-bold mb-1">Recibe pedidos</div>
                        <p class="text-muted mb-0">Coordina el recojo o delivery directo con clientes de Cañete.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <p class="text-center small mt-4 mb-0">
        ¿Ya tienes una tienda registrada?
        <a href="<?php echo BASE_URL; ?>/auth/login.php?rol=emprendedor" class="fw-bold text-success text-decoration-none">
            Inicia sesión aquí →
        </a>
    </p>
</section>

<!-- Planes para emprendedores -->
<section class="container my-5 py-3" id="planes">
    <div class="text-center mb-5">
        <span class="badge rounded-pill bg-success-subtle text-success-emphasis px-3 py-2 mb-2">
            Planes flexibles
        </span>
        <h2 class="h3 seccion-titulo mb-2">Planes para emprendedores</h2>
        <p class="seccion-subtitulo mb-0">Empieza gratis y escala cuando tu tienda necesite mayor alcance.</p>
    </div>

    <div class="row g-4 align-items-stretch">
        <?php foreach ($planes as $pl): ?>
            <?php
            $codigo = $pl['codigo'];
            $esImpulso = ($codigo === 'impulso');
            $esPremium = ($codigo === 'premium');
            $beneficios = [];
            if ($codigo === 'gratis') {
                $beneficios = [
                    'Hasta 10 productos activos',
                    'Presencia en el directorio de tiendas',
                    'Gestión de pedidos y stock',
                    'Calificaciones de clientes',
                ];
            } elseif ($codigo === 'impulso') {
                $beneficios = [
                    'Hasta 30 productos activos',
                    'Aparece en sección "Destacados"',
                    'Prioridad en listados y búsquedas',
                    'Insignia visible "Destacado"',
                ];
            } else {
                $beneficios = [
                    'Productos ilimitados',
                    'Máxima prioridad y banner en portada',
                    'Insignia exclusiva "Premium"',
                    'Estadísticas y gráficos de ventas/visitas',
                    'Soporte y ayuda prioritaria',
                ];
            }
            ?>
            <div class="col-md-4 reveal">
                <div class="plan-card h-100 p-4 d-flex flex-column <?php echo $esImpulso ? 'plan-card--destacado' : ''; ?>">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h3 class="h5 fw-bold mb-0"><?php echo e($pl['nombre']); ?></h3>
                        <?php if ($esImpulso): ?>
                            <span class="badge rounded-pill text-bg-success">Recomendado</span>
                        <?php elseif ($esPremium): ?>
                            <span class="badge-plan-premium">Pro</span>
                        <?php endif; ?>
                    </div>

                    <p class="small text-muted mb-3"><?php echo e($pl['descripcion']); ?></p>

                    <div class="mb-4 pb-3 border-bottom">
                        <span class="display-6 fw-bold text-dark">
                            <?php echo (float) $pl['precio'] > 0 ? formatear_precio((float) $pl['precio']) : 'S/ 0'; ?>
                        </span>
                        <span class="small text-muted"><?php echo (float) $pl['precio'] > 0 ? '/ mes' : 'para siempre'; ?></span>
                    </div>

                    <ul class="list-unstyled small d-grid gap-2 mb-4">
                        <?php foreach ($beneficios as $ben): ?>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check-circle-fill text-success mt-1"></i>
                                <span><?php echo e($ben); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <a href="<?php echo BASE_URL; ?>/auth/registrar.php?tipo=emprendedor&plan=<?php echo e($codigo); ?>"
                       class="btn <?php echo $esImpulso ? 'btn-verde' : ($esPremium ? 'btn-azul' : 'btn-outline-marca'); ?> w-100 mt-auto py-2">
                        Elegir plan <?php echo e($pl['nombre']); ?>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Preguntas frecuentes -->
<section class="container my-5 reveal">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <h2 class="h4 seccion-titulo text-center mb-4">Preguntas frecuentes</h2>

            <div class="accordion shadow-sm rounded-4 overflow-hidden" id="faqEmprendedores">
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button fw-semibold" type="button" data-bs-toggle="collapse"
                                data-bs-target="#faq1" aria-expanded="true" aria-controls="faq1">
                            ¿Cuánto cuesta registrar mi tienda en EmprendeLocal?
                        </button>
                    </h3>
                    <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqEmprendedores">
                        <div class="accordion-body small text-muted">
                            Puedes empezar completamente gratis con nuestro Plan Gratis (hasta 10 productos).
                            Si más adelante deseas destacar tu tienda o subir más productos, puedes pasar a Impulso o Premium.
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse"
                                data-bs-target="#faq2" aria-expanded="false" aria-controls="faq2">
                            ¿Cuánto demora la aprobación de mi solicitud?
                        </button>
                    </h3>
                    <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqEmprendedores">
                        <div class="accordion-body small text-muted">
                            Al enviar tu registro accedes de inmediato a tu pantalla de seguimiento para ver el progreso
                            en tiempo real. El equipo administrativo revisa los datos para garantizar la confianza de los compradores.
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse"
                                data-bs-target="#faq3" aria-expanded="false" aria-controls="faq3">
                            ¿Cómo se realizan los pagos y entregas con los clientes?
                        </button>
                    </h3>
                    <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqEmprendedores">
                        <div class="accordion-body small text-muted">
                            Los clientes eligen recojo en tienda o delivery en su distrito, y dejan su número de contacto.
                            El pedido se coordina directamente contigo sin comisiones por transacción.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA final -->
<section class="container my-5 reveal">
    <div class="cta-canete p-4 p-md-5 text-center">
        <h2 class="h3 fw-bold mb-2">¿Listo para vender en toda la provincia de Cañete?</h2>
        <p class="text-light opacity-75 mb-4 mx-auto" style="max-width: 560px;">
            Únete hoy a EmprendeLocal, publica tus primeros productos y conecta con nuevos clientes en tu distrito.
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a class="btn btn-verde btn-lg px-4"
               href="<?php echo BASE_URL; ?>/auth/registrar.php?tipo=emprendedor">
                <i class="bi bi-rocket-takeoff me-1"></i> Crear mi tienda ahora
            </a>
            <a class="btn btn-outline-light btn-lg px-4"
               href="<?php echo BASE_URL; ?>/auth/login.php?rol=emprendedor">
                Ingresar a mi panel
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
