<?php
/**
 * api/index.php
 * ------------------------------------------------------------------
 * Punto de entrada serverless para Vercel (vercel-php).
 * Despacha cada solicitud HTTP hacia el archivo PHP correspondiente
 * manteniendo intactas las rutas relativas, $_SERVER['SCRIPT_NAME']
 * y los require_once existentes del proyecto.
 * ------------------------------------------------------------------
 */

$root = realpath(__DIR__ . '/..');
if ($root === false) {
    http_response_code(500);
    exit('Error interno de configuración.');
}

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!is_string($uriPath) || $uriPath === '') {
    $uriPath = '/';
}

$relPath = ltrim($uriPath, '/');
if ($relPath === '') {
    $relPath = 'index.php';
}

// Evitar traversal o rutas hacia carpetas privadas.
$carpetasBloqueadas = ['config/', 'includes/', 'docs/', '.git/', 'vendor/'];
$bloqueado = str_contains($relPath, '..') || str_contains($relPath, "\0") || $relPath === 'api/index.php';
if (!$bloqueado) {
    foreach ($carpetasBloqueadas as $prefijo) {
        if (str_starts_with($relPath, $prefijo)) {
            $bloqueado = true;
            break;
        }
    }
}

if ($bloqueado) {
    http_response_code(403);
    exit('Acceso denegado.');
}

// Si termina en '/', intentar index.php dentro de la carpeta.
if (str_ends_with($relPath, '/')) {
    $relPath .= 'index.php';
}

// Si no tiene extensión .php, comprobar si existe el archivo .php equivalente.
if (!str_ends_with(strtolower($relPath), '.php') && is_file($root . '/' . $relPath . '.php')) {
    $relPath .= '.php';
}

$targetFile = realpath($root . '/' . $relPath);
if (
    $targetFile !== false
    && str_starts_with($targetFile, $root . DIRECTORY_SEPARATOR)
    && is_file($targetFile)
    && strtolower(pathinfo($targetFile, PATHINFO_EXTENSION)) === 'php'
) {
    $scriptName = '/' . ltrim(str_replace('\\', '/', $relPath), '/');
    $_SERVER['SCRIPT_FILENAME'] = $targetFile;
    $_SERVER['SCRIPT_NAME'] = $scriptName;
    $_SERVER['PHP_SELF'] = $scriptName;

    chdir(dirname($targetFile));
    require $targetFile;
    return;
}

http_response_code(404);
$archivo404 = $root . '/404.php';
if (is_file($archivo404)) {
    $_SERVER['SCRIPT_FILENAME'] = $archivo404;
    $_SERVER['SCRIPT_NAME'] = '/404.php';
    $_SERVER['PHP_SELF'] = '/404.php';
    chdir($root);
    require $archivo404;
    return;
}
exit('Página no encontrada.');
