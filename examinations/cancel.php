<?php
/**
 * Cancel Examination Handler
 *
 * Marks an examination as Cancelled without deleting historical records.
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

if (!is_post()) {
    redirect('examinations/index');
}

require_valid_csrf('examinations/index');

$examId = (int) ($_POST['exam_id'] ?? 0);
if ($examId <= 0) {
    set_flash('error', 'Invalid examination selected.');
    redirect('examinations/index');
}

try {
    $pdo = get_db_connection();

    $stmt = $pdo->prepare('SELECT exam_id, subject, status FROM exam_schedule WHERE exam_id = :id LIMIT 1');
    $stmt->execute(['id' => $examId]);
    $exam = $stmt->fetch();

    if (!$exam) {
        set_flash('error', 'Examination record not found.');
        redirect('examinations/index');
    }

    if ($exam['status'] === 'Cancelled') {
        set_flash('info', 'This examination is already cancelled.');
        redirect('examinations/index');
    }

    $updateStmt = $pdo->prepare("UPDATE exam_schedule SET status = 'Cancelled' WHERE exam_id = :id");
    $updateStmt->execute(['id' => $examId]);

    set_flash('success', "Examination '{$exam['subject']}' has been cancelled.");
} catch (Throwable $e) {
    error_log('Cancel examination error: ' . $e->getMessage());
    set_flash('error', safe_db_error_message());
}

redirect('examinations/index');
