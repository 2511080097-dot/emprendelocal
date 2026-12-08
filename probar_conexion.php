<?php
/**
 * probar_conexion.php
 * ------------------------------------------------------------------
 * Página de diagnóstico: intenta conectarse a Supabase (PostgreSQL) con PDO y muestra
 * "Conexión exitosa" o el error. Sirve para comprobar que config.php
 * y la base de datos están bien antes de seguir.
 *
 * Ábrela en: http://localhost/emprendelocal/probar_conexion.php
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/config/bootstrap.php';

$ok = false;
$mensaje = '';
$detalle = '';

try {
    // Construimos la misma cadena de conexión que usa conexion.php.
    $dsn = 'pgsql:host=' . DB_HOST
         . ';port=' . DB_PORT
         . ';dbname=' . DB_NAME
         . ';sslmode=' . DB_SSLMODE;

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    // Consulta sencilla para leer la versión del servidor.
    $version = $pdo->query('SELECT version()')->fetchColumn();

    // Contamos las tablas para confirmar que el SQL fue importado.
    $tablas = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public'")->fetchAll(PDO::FETCH_COLUMN);

    $ok = true;
    $mensaje = 'Conexión exitosa';
    $detalle = 'Servidor ' . $version . ' · Base de datos "' . DB_NAME . '" · '
             . count($tablas) . ' tablas encontradas.';
} catch (PDOException $e) {
    $mensaje = 'No se pudo conectar a la base de datos';
    $detalle = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Probar conexión | EmprendeLocal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5" style="max-width: 720px;">
        <h1 class="h4 mb-4">
            <i class="bi bi-database-check"></i> Prueba de conexión PDO
        </h1>

        <?php if ($ok): ?>
            <div class="alert alert-success">
                <h2 class="h5 alert-heading">
                    <i class="bi bi-check-circle-fill"></i> <?php echo htmlspecialchars($mensaje); ?>
                </h2>
                <p class="mb-0 small"><?php echo htmlspecialchars($detalle); ?></p>
            </div>
        <?php else: ?>
            <div class="alert alert-danger">
                <h2 class="h5 alert-heading">
                    <i class="bi bi-x-circle-fill"></i> <?php echo htmlspecialchars($mensaje); ?>
                </h2>
                <p class="mb-0 small"><code><?php echo htmlspecialchars($detalle); ?></code></p>
            </div>
            <div class="alert alert-warning small">
                Revisa que Apache y MySQL estén iniciados en Laragon, que la base
                <strong>emprendelocal</strong> esté importada y que los datos de
                <code>config/config.php</code> sean correctos.
            </div>
        <?php endif; ?>

        <a class="btn btn-outline-secondary" href="<?php echo BASE_URL; ?>/index.php">
            <i class="bi bi-arrow-left"></i> Volver al inicio
        </a>
    </div>
</body>
</html>
