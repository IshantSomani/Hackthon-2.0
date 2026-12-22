<?php
/**
 * Optional router for PHP's built-in development server:
 *   php -S localhost:8000 router.php
 *
 * On Apache/Nginx servers, .htaccess / server config handles routing instead.
 */
if (!headers_sent()) {
    header_remove('X-Powered-By');
}
$uriPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$uriPath = '/' . ltrim($uriPath, '/');

// Block private backend directory and dotfiles
if (preg_match('#^/(?:(?:backend|database)(?:/|$)|\.|.*\.(?:sql|json)$)#i', $uriPath)) {
    http_response_code(403);
    echo '403 Forbidden';
    return true;
}

// Serve existing static files (assets, etc.) directly
$targetFile = __DIR__ . $uriPath;
if ($uriPath !== '/' && is_file($targetFile) && pathinfo($targetFile, PATHINFO_EXTENSION) !== 'php') {
    return false;
}

// API endpoints (/api/... or /backend/api/...)
if (preg_match('#^/(?:backend/)?api/([a-zA-Z0-9_-]+)(?:\.php)?$#', $uriPath, $m)) {
    $apiFile = __DIR__ . '/api/' . $m[1] . '.php';
    if (is_file($apiFile)) {
        require $apiFile;
        return true;
    }
}

// Redirect legacy .php public page URLs to clean extensionless URLs on GET
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $cleanRedirects = [
        '/index.php'    => '/',
        '/register.php' => '/register',
        '/confirm.php'  => '/confirm',
        '/ps.php'       => '/ps',
        '/tracks.php'   => '/ps',
        '/rules.php'    => '/rules',
        '/venue'        => '/contact',
        '/venue.php'    => '/contact',
        '/contact.php'  => '/contact',
        '/privacy.php'  => '/privacy',
    ];
    $cleanCheck = rtrim($uriPath, '/') ?: '/';
    if (isset($cleanRedirects[$cleanCheck])) {
        $qs = $_SERVER['QUERY_STRING'] ?? '';
        header('Location: ' . $cleanRedirects[$cleanCheck] . ($qs !== '' ? '?' . $qs : ''), true, 301);
        return true;
    }
}

// Page routes (supports both .php and clean URLs)
$routes = [
    '/'                  => __DIR__ . '/index.php',
    '/index.php'         => __DIR__ . '/index.php',
    '/register'          => __DIR__ . '/register.php',
    '/register.php'      => __DIR__ . '/register.php',
    '/confirm'           => __DIR__ . '/confirm.php',
    '/confirm.php'       => __DIR__ . '/confirm.php',
    '/ps'                => __DIR__ . '/ps.php',
    '/ps.php'            => __DIR__ . '/ps.php',
    '/tracks'            => __DIR__ . '/ps.php',
    '/tracks.php'        => __DIR__ . '/ps.php',
    '/rules'             => __DIR__ . '/rules.php',
    '/rules.php'         => __DIR__ . '/rules.php',
    '/contact'           => __DIR__ . '/contact.php',
    '/contact.php'       => __DIR__ . '/contact.php',
    '/privacy'           => __DIR__ . '/privacy.php',
    '/privacy.php'       => __DIR__ . '/privacy.php',
    '/admin/challenges'      => __DIR__ . '/admin/challenges.php',
    '/admin/challenges.php'  => __DIR__ . '/admin/challenges.php',
    '/admin/rate-limits'     => __DIR__ . '/admin/rate-limits.php',
    '/admin/rate-limits.php' => __DIR__ . '/admin/rate-limits.php',
    '/admin/messages'       => __DIR__ . '/admin/messages.php',
    '/admin/messages.php'   => __DIR__ . '/admin/messages.php',
    '/admin/results'        => __DIR__ . '/admin/results.php',
    '/admin/results.php'    => __DIR__ . '/admin/results.php',
    '/admin/judges'         => __DIR__ . '/admin/judges.php',
    '/admin/judges.php'     => __DIR__ . '/admin/judges.php',
    '/admin/tasks'          => __DIR__ . '/admin/tasks.php',
    '/admin/tasks.php'      => __DIR__ . '/admin/tasks.php',
    '/panel'                => __DIR__ . '/panel.php',
    '/panel.php'            => __DIR__ . '/panel.php',
    '/admin/dashboard'     => __DIR__ . '/admin/dashboard.php',
    '/admin/dashboard.php' => __DIR__ . '/admin/dashboard.php',
    '/admin'             => __DIR__ . '/admin.php',
    '/admin.php'         => __DIR__ . '/admin.php',
    '/hackathon/admin4u' => __DIR__ . '/admin.php',
];

foreach (['ranking', 'themes', 'problems', 'team'] as $page) {
    $routes['/admin/' . $page] = $routes['/admin/' . $page . '.php'] = __DIR__ . '/admin/' . $page . '.php';
}
$routes['/panel/score'] = $routes['/panel/score.php'] = __DIR__ . '/panel/score.php';

$normalized = rtrim($uriPath, '/') ?: '/';
if (isset($routes[$normalized]) && is_file($routes[$normalized])) {
    if (in_array($normalized, ['/admin', '/admin.php', '/hackathon/admin4u'], true)) {
        $_SERVER['SCRIPT_NAME'] = '/admin.php';
    } elseif (str_starts_with($normalized, '/panel/')) {
        $_SERVER['SCRIPT_NAME'] = '/panel/' . basename($routes[$normalized]);
    } elseif (str_starts_with($normalized, '/admin/')) {
        $_SERVER['SCRIPT_NAME'] = '/admin/' . basename($routes[$normalized]);
    } else {
        // Match Apache, so pages know which one they are (menu highlight, database use).
        $_SERVER['SCRIPT_NAME'] = '/' . basename($routes[$normalized]);
    }
    require $routes[$normalized];
    return true;
}

http_response_code(404);
echo '404 Not Found';
