<?php
/**
 * footer.php
 * ------------------------------------------------------------------
 * Pie de página de 4 columnas y scripts globales de Bootstrap y app.js.
 * ------------------------------------------------------------------
 */
?>
</main>

<footer class="pie-pagina mt-5">
    <div class="container py-5">
        <div class="row gy-4">
            <div class="col-lg-4 col-md-6">
                <a href="<?php echo BASE_URL; ?>/index.php" class="d-inline-block mb-3">
                    <img src="<?php echo BASE_URL; ?>/assets/img/brand/logo-blanco.svg"
                         alt="EmprendeLocal" style="height: 36px; width: auto;">
                </a>
                <p class="small mb-3" style="max-width: 320px; color: #94A3B8;">
                    El marketplace digital de los emprendedores de la provincia de Cañete.
                    Compra local, apoya a negocios de tu distrito y fortalece nuestra comunidad.
                </p>
                <div class="d-flex gap-2">
                    <a class="pie-social-btn" href="<?php echo BASE_URL; ?>/tiendas.php" aria-label="Tiendas locales" title="Tiendas">
                        <i class="bi bi-shop"></i>
                    </a>
                    <a class="pie-social-btn" href="<?php echo BASE_URL; ?>/catalogo.php?descuento=1" aria-label="Productos con descuento" title="Descuentos">
                        <i class="bi bi-tags"></i>
                    </a>
                    <a class="pie-social-btn" href="<?php echo BASE_URL; ?>/vende.php" aria-label="Registra tu tienda" title="Registra tu tienda">
                        <i class="bi bi-rocket-takeoff"></i>
                    </a>
                </div>
            </div>

            <div class="col-6 col-lg-2 col-md-3">
                <h6 class="text-uppercase small fw-bold text-white mb-3">Explorar</h6>
                <ul class="list-unstyled small d-grid gap-2 mb-0">
                    <li><a href="<?php echo BASE_URL; ?>/index.php">Inicio</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/tiendas.php">Tiendas</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/categorias.php">Categorías</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/catalogo.php?descuento=1">Descuentos</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/sobre_nosotros.php">Sobre nosotros</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-3 col-md-3">
                <h6 class="text-uppercase small fw-bold text-white mb-3">Emprendedores</h6>
                <ul class="list-unstyled small d-grid gap-2 mb-0">
                    <li><a href="<?php echo BASE_URL; ?>/vende.php">Registra tu tienda</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/auth/registrar.php?tipo=emprendedor">Empieza tu registro</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/auth/login.php?rol=emprendedor">Acceso emprendedor</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/auth/login.php?rol=cliente">Acceso clientes</a></li>
                </ul>
            </div>

            <div class="col-lg-3 col-md-12">
                <h6 class="text-uppercase small fw-bold text-white mb-3">Cañete, Perú</h6>
                <p class="small mb-2" style="color: #94A3B8;">
                    <i class="bi bi-geo-alt text-success me-1"></i>
                    San Vicente, Imperial, Nuevo Imperial, Mala, Lunahuaná y más distritos.
                </p>
                <span class="badge rounded-pill bg-success bg-opacity-25 text-light border border-success border-opacity-50 px-3 py-2">
                    <i class="bi bi-heart-fill text-success me-1"></i> Hecho en Cañete
                </span>
            </div>
        </div>

        <hr class="my-4" style="border-color: rgba(255, 255, 255, 0.12);">

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small" style="color: #94A3B8;">
            <p class="mb-0">
                &copy; <?php echo date('Y'); ?> EmprendeLocal · Hecho en Cañete · Universidad Nacional de Cañete
            </p>
            <a href="<?php echo BASE_URL; ?>/auth/login.php?rol=admin" class="opacity-75">
                <i class="bi bi-shield-lock me-1"></i>Acceso administración
            </a>
        </div>
    </div>
</footer>

<!-- Bootstrap 5.3 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Gestión de tema claro/oscuro y JavaScript propio del proyecto -->
<script src="<?php echo BASE_URL; ?>/assets/js/tema.js"></script>
<script src="<?php echo BASE_URL; ?>/assets/js/app.js"></script>
</body>
</html>
