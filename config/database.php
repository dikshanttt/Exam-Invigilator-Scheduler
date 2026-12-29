<?php
/**
 * PostgreSQL Database Connection Configuration (PDO)
 *
 * Reads connection settings from .env (via env_value) with editable placeholders.
 * Never exposes database credentials or internal error details to end users.
 */

declare(strict_types=1);

require_once __DIR__ . '/app.php';

/**
 * Editable placeholder defaults if .env is not configured.
 * Replace values in .env (recommended) or update the fallbacks below.
 */
define('DB_HOST', env_value('DB_HOST', '127.0.0.1'));
define('DB_PORT', env_value('DB_PORT', '5432'));
define('DB_NAME', env_value('DB_NAME', 'exam_invigilator_db'));
define('DB_USER', env_value('DB_USER', 'postgres'));
define('DB_PASS', env_value('DB_PASS', 'dikshant123'));
    
/**
 * Returns a shared PDO instance connected to PostgreSQL.
 *
 * @throws RuntimeException When the database connection fails.
 */
function get_db_connection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!extension_loaded('pdo_pgsql')) {
        error_log('Database error: PHP pdo_pgsql extension is not enabled.');
        throw new RuntimeException('Database driver (pdo_pgsql) is not enabled on this server.');
    }

    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;connect_timeout=3',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        return $pdo;
    } catch (PDOException $e) {
        // Log technical details internally; expose only a safe generic message.
        error_log('PostgreSQL connection failed: ' . $e->getMessage());
        throw new RuntimeException(
            'Unable to connect to the PostgreSQL database. Please verify your database server and .env configuration.'
        );
    }
}
