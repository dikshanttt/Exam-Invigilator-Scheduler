<?php
/**
 * Shared Page Header
 *
 * Expects $pageTitle (string) to be defined before inclusion.
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$pageTitle = $pageTitle ?? 'Dashboard';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="main-wrapper">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" id="menuToggle" aria-label="Toggle navigation menu" aria-expanded="false">
                    &#9776;
                </button>
                <div>
                    <h1 class="page-heading"><?= e($pageTitle) ?></h1>
                </div>
            </div>
            <div class="topbar-right">
                <span class="admin-pill">
                    <?= e(APP_NAME) ?>
                </span>
            </div>
        </header>

        <main class="page-content">
            <?php if ($flash !== null): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                    <span><?= e($flash['message']) ?></span>
                    <button type="button" class="alert-close" aria-label="Dismiss notification">&times;</button>
                </div>
            <?php endif; ?>
