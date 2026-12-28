<?php
/**
 * Router for PHP built-in server: php -S localhost:8000 router.php
 * Serves clean URLs without .php and shows the site 404 page.
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
$uri = '/' . trim(str_replace('\\', '/', $uri), '/');
if ($uri !== '/') {
    $uri = rtrim($uri, '/');
}

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$query  = (string) ($_SERVER['QUERY_STRING'] ?? '');

function ideal_redirect(string $path, string $query = ''): never
{
    $location = $path . ($query !== '' ? '?' . $query : '');
    header('Location: ' . $location, true, 301);
    exit;
}

function ideal_not_found(): never
{
    http_response_code(404);
    require __DIR__ . '/website/404.php';
    exit;
}

function ideal_serve(string $script, string $scriptName, ?string $pathInfo = null): never
{
    $_SERVER['SCRIPT_FILENAME'] = $script;
    $_SERVER['SCRIPT_NAME'] = $scriptName;
    $_SERVER['PHP_SELF'] = $pathInfo ? $scriptName . $pathInfo : $scriptName;
    if ($pathInfo !== null && $pathInfo !== '') {
        $_SERVER['PATH_INFO'] = $pathInfo;
    }
    require $script;
    exit;
}

$relative = ltrim($uri, '/');
$fullPath = $relative === '' ? '' : __DIR__ . '/' . $relative;

// Serve real static files (css, js, images, uploads). PHP pages are routed below.
if ($relative !== '' && is_file($fullPath) && !preg_match('/\.php$/i', $relative)) {
    return false;
}

if (in_array($method, ['GET', 'HEAD'], true)) {
    if ($uri === '/index.php' || $uri === '/website' || $uri === '/website/index' || $uri === '/website/index.php') {
        ideal_redirect('/', $query);
    }
    if ($uri === '/admin/index' || $uri === '/admin/index.php') {
        ideal_redirect('/admin', $query);
    }
    if (preg_match('#^(.+)\.php(/.*)?$#i', $uri, $match)) {
        $clean = $match[1] . ($match[2] ?? '');
        if ($clean === '/admin/index') {
            $clean = '/admin';
        }
        if ($clean === '/website/index' || $clean === '') {
            $clean = '/';
        }
        ideal_redirect($clean, $query);
    }
}

// Keep old POST targets working without dropping form data.
if (preg_match('#^(.+)\.php(/.*)?$#i', $uri, $match)) {
    $uri = $match[1] . ($match[2] ?? '');
    if ($uri === '/admin/index') {
        $uri = '/admin';
    }
}

if ($uri === '/') {
    ideal_serve(__DIR__ . '/index.php', '/index.php');
}

if (preg_match('#^/website/about(?:/(.*))?$#i', $uri, $match)) {
    $pathInfo = isset($match[1]) && $match[1] !== '' ? '/' . $match[1] : null;
    ideal_serve(__DIR__ . '/website/about.php', '/website/about.php', $pathInfo);
}

if ($uri === '/admin') {
    ideal_serve(__DIR__ . '/admin/index.php', '/admin/index.php');
}

if (preg_match('#^/(admin|website)/([a-z0-9_-]+)$#i', $uri, $match)) {
    $folder = strtolower($match[1]);
    $page   = $match[2];
    $script = __DIR__ . '/' . $folder . '/' . $page . '.php';
    if (is_file($script)) {
        ideal_serve($script, '/' . $folder . '/' . $page . '.php');
    }
}

ideal_not_found();
