<?php
/**
 * Toggle Examination Hall Status (Active / Inactive)
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

if (!is_post()) {
    redirect('halls/index');
}

require_valid_csrf('halls/index');

$hallId = (int) ($_POST['hall_id'] ?? 0);
if ($hallId <= 0) {
    set_flash('error', 'Invalid examination hall selected.');
    redirect('halls/index');
}

try {
    $pdo = get_db_connection();

    $stmt = $pdo->prepare('SELECT hall_id, hall_name, status FROM exam_halls WHERE hall_id = :id LIMIT 1');
    $stmt->execute(['id' => $hallId]);
    $hall = $stmt->fetch();

    if (!$hall) {
        set_flash('error', 'Examination hall not found.');
        redirect('halls/index');
    }

    $newStatus = $hall['status'] === 'Active' ? 'Inactive' : 'Active';

    $updateStmt = $pdo->prepare('UPDATE exam_halls SET status = :status WHERE hall_id = :id');
    $updateStmt->execute([
        'status' => $newStatus,
        'id'     => $hallId,
    ]);

    $actionWord = $newStatus === 'Inactive' ? 'deactivated' : 'activated';
    set_flash('success', "Examination hall '{$hall['hall_name']}' has been {$actionWord}.");
} catch (Throwable $e) {
    error_log('Toggle hall status error: ' . $e->getMessage());
    set_flash('error', safe_db_error_message());
}

redirect('halls/index');
