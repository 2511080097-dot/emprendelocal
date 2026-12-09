<?php
/**
 * includes/nav_emprendedor.php
 * ------------------------------------------------------------------
 * Menú interno del panel del emprendedor. Resalta la página actual.
 * ------------------------------------------------------------------
 */

$paginaActual = basename($_SERVER['SCRIPT_NAME'] ?? '');
$enlacesPanel = [
    'dashboard.php' => ['Panel', 'bi-speedometer2'],
    'productos.php' => ['Productos', 'bi-box-seam'],
    'pedidos.php'   => ['Pedidos', 'bi-receipt'],
    'opiniones.php' => ['Opiniones', 'bi-star'],
    'tienda.php'    => ['Mi tienda', 'bi-shop'],
];
?>
<ul class="nav nav-pills gap-2 mb-4 flex-wrap">
    <?php foreach ($enlacesPanel as $archivo => $info): ?>
        <li class="nav-item">
            <a class="nav-link <?php echo $paginaActual === $archivo ? 'active bg-success' : 'link-dark'; ?>"
               href="<?php echo BASE_URL; ?>/emprendedor/<?php echo $archivo; ?>">
                <i class="bi <?php echo $info[1]; ?>"></i> <?php echo $info[0]; ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
