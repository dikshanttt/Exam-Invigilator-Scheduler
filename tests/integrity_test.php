<?php
/**
 * Offline Route, Form Security & Page Rendering Integrity Tests
 *
 * Verifies routes, asset links, CSRF usage, filter forms, and full HTML page
 * rendering (using an offline stub for get_db_connection so PostgreSQL is never contacted).
 *
 * Run via CLI:
 *   php tests/integrity_test.php
 */

declare(strict_types=1);

$basePath = dirname(__DIR__);
define('APP_RUNNING', true);
define('BASE_PATH', $basePath);
define('CURRENT_ROUTE', 'dashboard');

require_once $basePath . '/config/app.php';
require_once $basePath . '/includes/functions.php';
require_once $basePath . '/includes/csrf.php';

// Offline stub so page templates can be rendered without touching PostgreSQL.
function get_db_connection(): PDO
{
    throw new RuntimeException('Simulated offline database error for template testing.');
}

$passed = 0;
$failed = 0;

function check(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        fwrite(STDERR, "[FAIL] {$label}\n");
    }
}

// 1. Parse registered routes from index.php
$indexSource = file_get_contents($basePath . '/index.php');
check($indexSource !== false, 'Read root index.php');

preg_match_all("/'([a-z0-9_\/]+)'\s*=>\s*BASE_PATH\s*\.\s*'([^']+)'/", (string) $indexSource, $routeMatches, PREG_SET_ORDER);
$registeredRoutes = [];
foreach ($routeMatches as $m) {
    $registeredRoutes[$m[1]] = $basePath . $m[2];
    check(is_file($basePath . $m[2]), "Route '{$m[1]}' target exists: {$m[2]}");
}
check(!empty($registeredRoutes), 'At least one route registered in index.php');
check(!isset($registeredRoutes['login']) && !isset($registeredRoutes['logout']), 'Login and logout routes removed');

// 2. Scan all PHP files for route references, asset references, and form safety
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($basePath));
foreach ($iterator as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }
    $path = $file->getPathname();
    if (str_contains($path, DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR)) {
        continue;
    }

    $content = (string) file_get_contents($path);
    $relPath = ltrim(str_replace($basePath, '', $path), '\\/');

    // Verify all route_url / redirect / require_valid_csrf targets are registered
    if (preg_match_all("/(?:route_url|redirect|require_valid_csrf)\(\s*'([^']+)'/", $content, $calls)) {
        foreach ($calls[1] as $targetRoute) {
            check(isset($registeredRoutes[$targetRoute]), "{$relPath} references registered route '{$targetRoute}'");
        }
    }

    // Verify all static asset references exist under public/assets/
    if (preg_match_all("/asset_url\(\s*'([^']+)'\s*\)/", $content, $assets)) {
        foreach ($assets[1] as $assetRel) {
            $assetFile = $basePath . '/public/assets/' . ltrim($assetRel, '/');
            check(is_file($assetFile), "{$relPath} asset exists: public/assets/{$assetRel}");
        }
    }

    // Verify GET filter forms have single route field
    $getFormCount = preg_match_all('/<form[^>]*method=["\']get["\']/i', $content);
    if ($getFormCount > 0) {
        $routeInputCount = preg_match_all('/name=["\']route["\']/', $content);
        check($routeInputCount === $getFormCount, "{$relPath} GET forms have exactly 1 route hidden input ({$routeInputCount}/{$getFormCount})");
    }

    // Verify POST forms include csrf_field()
    $postFormCount = preg_match_all('/<form[^>]*method=["\']post["\']/i', $content);
    if ($postFormCount > 0) {
        $csrfCallCount = preg_match_all('/csrf_field\(\)/', $content);
        check($csrfCallCount >= $postFormCount, "{$relPath} POST forms include csrf_field() ({$csrfCallCount}/{$postFormCount})");
    }
}

// 3. Render all GET page views offline and verify non-blank full HTML output
$_SESSION = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['DOCUMENT_ROOT'] = realpath($basePath . '/public') ?: '';

$_GET['id'] = 1;
$viewTemplates = [
    'admin/dashboard.php'            => 'Dashboard',
    'teachers/index.php'             => 'Manage Teachers',
    'teachers/add.php'               => 'Add New Teacher',
    'teachers/edit.php'              => 'Edit Teacher',
    'teachers/view.php'              => 'Teacher Details',
    'halls/index.php'                => 'Manage Examination Halls',
    'halls/add.php'                  => 'Add New Examination Hall',
    'halls/edit.php'                 => 'Edit Hall',
    'examinations/index.php'         => 'Examination Schedule',
    'examinations/add.php'           => 'Schedule New Examination',
    'examinations/edit.php'          => 'Edit Examination',
    'assignments/index.php'          => 'Invigilator Duty Assignments',
    'assignments/add.php'            => 'Assign Invigilator to Examination',
    'reports/examination_roster.php' => 'Examination-Wise Duty Roster',
    'reports/teacher_duties.php'     => 'Teacher-Wise Duty Report',
];

foreach ($viewTemplates as $template => $expectedHeading) {
    ob_start();
    include $basePath . '/' . $template;
    $html = (string) ob_get_clean();

    check(strlen(trim($html)) > 500, "{$template} renders non-blank HTML (" . strlen($html) . " bytes)");
    check(str_contains($html, '<!DOCTYPE html>') && str_contains($html, '</html>'), "{$template} includes full HTML document shell");
    check(str_contains($html, $expectedHeading), "{$template} contains expected heading '{$expectedHeading}'");

    if ($template === 'admin/dashboard.php') {
        check(str_contains($html, '<div class="stat-value">--</div>'), 'Dashboard displays -- for stats during DB error');
    }
}

// 4. Verify cli-server static check in index.php will NOT hijack /index.php?route=teachers/index
check(
    str_contains((string) $indexSource, "\$requestPath !== '/index.php'")
    && str_contains((string) $indexSource, "!defined('PUBLIC_ENTRYPOINT')"),
    'index.php prevents cli-server static file shortcut from hijacking /index.php routes'
);

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
