<?php
/**
 * Teacher Deactivation / Reactivation Handler
 *
 * Preserves historical duty_assignments records by toggling teacher status
 * between Active and Inactive instead of hard-deleting rows.
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

if (!is_post()) {
    redirect('teachers/index');
}

require_valid_csrf('teachers/index');

$teacherId = (int) ($_POST['teacher_id'] ?? 0);
if ($teacherId <= 0) {
    set_flash('error', 'Invalid teacher selected.');
    redirect('teachers/index');
}

try {
    $pdo = get_db_connection();

    $stmt = $pdo->prepare('SELECT teacher_id, name, status FROM teachers WHERE teacher_id = :id LIMIT 1');
    $stmt->execute(['id' => $teacherId]);
    $teacher = $stmt->fetch();

    if (!$teacher) {
        set_flash('error', 'Teacher record not found.');
        redirect('teachers/index');
    }

    $newStatus = $teacher['status'] === 'Active' ? 'Inactive' : 'Active';

    $updateStmt = $pdo->prepare('UPDATE teachers SET status = :status WHERE teacher_id = :id');
    $updateStmt->execute([
        'status' => $newStatus,
        'id'     => $teacherId,
    ]);

    $actionWord = $newStatus === 'Inactive' ? 'deactivated' : 'activated';
    set_flash('success', "Teacher '{$teacher['name']}' has been {$actionWord}.");
} catch (Throwable $e) {
    error_log('Toggle teacher status error: ' . $e->getMessage());
    set_flash('error', safe_db_error_message());
}

redirect('teachers/index');
