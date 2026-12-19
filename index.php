<?php
/**
 * Public Front Controller & Router
 *
 * All web requests enter through the root index.php so configuration,
 * helpers, and module files remain outside the public document root.
 */

declare(strict_types=1);

// Allow PHP's built-in server to serve existing non-PHP static assets directly when used as a router script.
if (PHP_SAPI === 'cli-server' && !defined('PUBLIC_ENTRYPOINT')) {
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($requestPath !== '/' && $requestPath !== '/index.php' && !str_ends_with($requestPath, '.php')) {
        $staticFile = str_starts_with($requestPath, '/public/assets/')
            ? __DIR__ . $requestPath
            : __DIR__ . '/public' . $requestPath;
        if (is_file($staticFile)) {
            return false;
        }
    }
}

define('APP_RUNNING', true);
define('BASE_PATH', __DIR__);

require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/csrf.php';

if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
    session_start();
}

$routes = [
    'dashboard'                  => BASE_PATH . '/admin/dashboard.php',
    'teachers'                   => BASE_PATH . '/teachers/index.php',
    'teachers/index'             => BASE_PATH . '/teachers/index.php',
    'teachers/add'               => BASE_PATH . '/teachers/add.php',
    'teachers/edit'              => BASE_PATH . '/teachers/edit.php',
    'teachers/view'              => BASE_PATH . '/teachers/view.php',
    'teachers/delete'            => BASE_PATH . '/teachers/delete.php',
    'halls'                      => BASE_PATH . '/halls/index.php',
    'halls/index'                => BASE_PATH . '/halls/index.php',
    'halls/add'                  => BASE_PATH . '/halls/add.php',
    'halls/edit'                 => BASE_PATH . '/halls/edit.php',
    'halls/status'               => BASE_PATH . '/halls/status.php',
    'examinations'               => BASE_PATH . '/examinations/index.php',
    'examinations/index'         => BASE_PATH . '/examinations/index.php',
    'examinations/add'           => BASE_PATH . '/examinations/add.php',
    'examinations/edit'          => BASE_PATH . '/examinations/edit.php',
    'examinations/cancel'        => BASE_PATH . '/examinations/cancel.php',
    'assignments'                => BASE_PATH . '/assignments/index.php',
    'assignments/index'          => BASE_PATH . '/assignments/index.php',
    'assignments/add'            => BASE_PATH . '/assignments/add.php',
    'assignments/cancel'         => BASE_PATH . '/assignments/cancel.php',
    'reports'                    => BASE_PATH . '/reports/examination_roster.php',
    'reports/examination_roster' => BASE_PATH . '/reports/examination_roster.php',
    'reports/teacher_duties'     => BASE_PATH . '/reports/teacher_duties.php',
];

$route = trim((string) ($_GET['route'] ?? ''), '/');

if ($route === '') {
    $uriPath = trim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: ''), '/');
    if ($uriPath !== '' && $uriPath !== 'index.php') {
        $route = $uriPath;
    } else {
        $route = 'dashboard';
    }
}

if (!array_key_exists($route, $routes)) {
    http_response_code(404);
    define('CURRENT_ROUTE', '404');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Page Not Found — <?= e(APP_NAME) ?></title>
        <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
    </head>
    <body class="login-body">
        <div class="login-card">
            <div class="login-header">
                <h1 class="login-title">404 — Page Not Found</h1>
                <p class="login-subtitle">The requested page could not be located.</p>
            </div>
            <a href="<?= e(route_url('dashboard')) ?>" class="btn btn-primary login-submit">
                Return to Dashboard
            </a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

define('CURRENT_ROUTE', $route);
require $routes[$route];
