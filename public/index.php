<?php
/**
 * Public Document Root Entry Point
 *
 * Forwards requests to the root front controller so both
 * `php -S localhost:8000 -t public` and `php -S localhost:8000 -t public index.php`
 * serve the application directly.
 */

declare(strict_types=1);

define('PUBLIC_ENTRYPOINT', true);
require dirname(__DIR__) . '/index.php';
