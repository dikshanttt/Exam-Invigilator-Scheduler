<?php
/**
 * Cancel Invigilator Assignment Handler
 *
 * Updates duty_assignments.status to 'Cancelled' while preserving historical records.
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

if (!is_post()) {
    redirect('assignments/index');
}

require_valid_csrf('assignments/index');

$assignmentId = (int) ($_POST['assignment_id'] ?? 0);
if ($assignmentId <= 0) {
    set_flash('error', 'Invalid assignment selected.');
    redirect('assignments/index');
}

try {
    $pdo = get_db_connection();

    $stmt = $pdo->prepare(
        'SELECT assignment_id, status FROM duty_assignments WHERE assignment_id = :id LIMIT 1'
    );
    $stmt->execute(['id' => $assignmentId]);
    $assignment = $stmt->fetch();

    if (!$assignment) {
        set_flash('error', 'Duty assignment record not found.');
        redirect('assignments/index');
    }

    if ($assignment['status'] === 'Cancelled') {
        set_flash('info', 'This duty assignment is already cancelled.');
        redirect('assignments/index');
    }

    $updateStmt = $pdo->prepare(
        "UPDATE duty_assignments SET status = 'Cancelled' WHERE assignment_id = :id"
    );
    $updateStmt->execute(['id' => $assignmentId]);

    set_flash('success', 'Duty assignment cancelled. Historical record has been preserved.');
} catch (Throwable $e) {
    error_log('Cancel assignment error: ' . $e->getMessage());
    set_flash('error', safe_db_error_message());
}

redirect('assignments/index');
