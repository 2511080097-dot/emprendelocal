<?php
require_once __DIR__ . '/config/bootstrap.php';

$t0 = microtime(true);
$pdo = new PDO(
    'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';sslmode=' . DB_SSLMODE,
    DB_USER, DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$conectar = microtime(true) - $t0;

$t1 = microtime(true);
for ($i = 0; $i < 10; $i++) {
    $pdo->query('SELECT 1')->fetchColumn();
}
$diezConsultas = microtime(true) - $t1;

echo '<pre>';
echo 'Conectar:            ' . round($conectar * 1000) . " ms\n";
echo '10 consultas SELECT 1: ' . round($diezConsultas * 1000) . " ms\n";
echo 'Por consulta:        ' . round($diezConsultas * 100) . " ms\n";
echo '</pre>';