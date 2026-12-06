<?php
/**
 * admin/pedidos.php
 * ------------------------------------------------------------------
 * Los pedidos se gestionan exclusivamente desde el panel de cada
 * emprendedor. Si alguien accede a esta ruta se redirige al panel.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_rol(['admin']);

$_SESSION['error'] = 'La gestión de pedidos corresponde exclusivamente al panel de cada emprendedor.';
redirigir(BASE_URL . '/admin/panel.php');
