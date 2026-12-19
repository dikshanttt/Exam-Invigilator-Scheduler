<?php
/**
 * Edit Examination Schedule
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$examId = (int) ($_GET['id'] ?? $_POST['exam_id'] ?? 0);
if ($examId <= 0) {
    set_flash('error', 'Invalid examination selected.');
    redirect('examinations/index');
}

$errors = [];
$activeHalls = [];
$form = [
    'subject'    => '',
    'exam_date'  => '',
    'start_time' => '',
    'end_time'   => '',
    'hall_id'    => '',
    'status'     => 'Scheduled',
];

try {
    $pdo = get_db_connection();

    $stmt = $pdo->prepare(
        'SELECT exam_id, subject, exam_date, start_time, end_time, hall_id, status
         FROM exam_schedule WHERE exam_id = :id LIMIT 1'
    );
    $stmt->execute(['id' => $examId]);
    $existing = $stmt->fetch();

    if (!$existing) {
        set_flash('error', 'Examination record not found.');
        redirect('examinations/index');
    }

    $hallStmt = $pdo->query(
        "SELECT hall_id, hall_name, capacity, status
         FROM exam_halls
         WHERE status = 'Active'
         ORDER BY hall_name ASC"
    );
    $activeHalls = $hallStmt->fetchAll();

    $form = [
        'subject'    => (string) $existing['subject'],
        'exam_date'  => (string) $existing['exam_date'],
        'start_time' => substr((string) $existing['start_time'], 0, 5),
        'end_time'   => substr((string) $existing['end_time'], 0, 5),
        'hall_id'    => (string) $existing['hall_id'],
        'status'     => (string) $existing['status'],
    ];

    if (is_post()) {
        require_valid_csrf('examinations/index');

        $form['subject'] = trim((string) ($_POST['subject'] ?? ''));
        $form['exam_date'] = trim((string) ($_POST['exam_date'] ?? ''));
        $form['start_time'] = trim((string) ($_POST['start_time'] ?? ''));
        $form['end_time'] = trim((string) ($_POST['end_time'] ?? ''));
        $form['hall_id'] = trim((string) ($_POST['hall_id'] ?? ''));
        $form['status'] = trim((string) ($_POST['status'] ?? 'Scheduled'));

        if ($form['subject'] === '') {
            $errors[] = 'Subject is required.';
        } elseif (mb_strlen($form['subject']) > 100) {
            $errors[] = 'Subject must not exceed 100 characters.';
        }

        if (!is_valid_date($form['exam_date'])) {
            $errors[] = 'Please provide a valid examination date.';
        }

        $normStart = normalize_time($form['start_time']);
        $normEnd = normalize_time($form['end_time']);
        if ($normStart === null || $normEnd === null) {
            $errors[] = 'Please provide valid start and end times.';
        } elseif ($normStart >= $normEnd) {
            $errors[] = 'End time must be later than start time.';
        }

        $hallIdInt = filter_var($form['hall_id'], FILTER_VALIDATE_INT);
        if ($hallIdInt === false || $hallIdInt <= 0) {
            $errors[] = 'Please select an active examination hall.';
        } else {
            $hallCheck = $pdo->prepare('SELECT hall_id, status FROM exam_halls WHERE hall_id = :hall_id LIMIT 1');
            $hallCheck->execute(['hall_id' => $hallIdInt]);
            $selectedHall = $hallCheck->fetch();
            if (!$selectedHall || $selectedHall['status'] !== 'Active') {
                $errors[] = 'The selected examination hall must be active.';
            }
        }

        if (!in_array($form['status'], ['Scheduled', 'Cancelled'], true)) {
            $errors[] = 'Invalid examination status selected.';
        }

        if (empty($errors) && $form['status'] === 'Scheduled') {
            // Check 1: Hall overlap excluding current exam.
            $overlapStmt = $pdo->prepare(
                "SELECT exam_id, subject, start_time, end_time
                 FROM exam_schedule
                 WHERE hall_id = :hall_id
                   AND exam_date = :exam_date
                   AND status = 'Scheduled'
                   AND exam_id <> :exam_id
                   AND start_time < :new_end
                   AND :new_start < end_time
                 LIMIT 1"
            );
            $overlapStmt->execute([
                'hall_id'   => $hallIdInt,
                'exam_date' => $form['exam_date'],
                'exam_id'   => $examId,
                'new_start' => $normStart,
                'new_end'   => $normEnd,
            ]);
            $hallConflict = $overlapStmt->fetch();

            if ($hallConflict) {
                $errors[] = sprintf(
                    'Hall scheduling conflict: "%s" is already scheduled in this hall from %s to %s on %s.',
                    $hallConflict['subject'],
                    format_time($hallConflict['start_time']),
                    format_time($hallConflict['end_time']),
                    format_date($form['exam_date'])
                );
            }

            // Check 2: Ensure already-assigned teachers do not violate own-subject or time overlap rules.
            $assignedStmt = $pdo->prepare(
                "SELECT t.teacher_id, t.name, t.subject
                 FROM duty_assignments da
                 JOIN teachers t ON t.teacher_id = da.teacher_id
                 WHERE da.exam_id = :exam_id AND da.status = 'Assigned'"
            );
            $assignedStmt->execute(['exam_id' => $examId]);
            $assignedTeachers = $assignedStmt->fetchAll();

            foreach ($assignedTeachers as $teacher) {
                if (subjects_match((string) $teacher['subject'], $form['subject'])) {
                    $errors[] = sprintf(
                        'Cannot change subject to "%s" because %s (teaches %s) is currently assigned to this examination.',
                        $form['subject'],
                        $teacher['name'],
                        $teacher['subject']
                    );
                }

                $teacherConflictStmt = $pdo->prepare(
                    "SELECT es.subject, es.start_time, es.end_time
                     FROM duty_assignments da
                     JOIN exam_schedule es ON es.exam_id = da.exam_id
                     WHERE da.teacher_id = :teacher_id
                       AND da.status = 'Assigned'
                       AND es.status = 'Scheduled'
                       AND es.exam_id <> :exam_id
                       AND es.exam_date = :exam_date
                       AND es.start_time < :new_end
                       AND :new_start < es.end_time
                     LIMIT 1"
                );
                $teacherConflictStmt->execute([
                    'teacher_id' => $teacher['teacher_id'],
                    'exam_id'    => $examId,
                    'exam_date'  => $form['exam_date'],
                    'new_start'  => $normStart,
                    'new_end'    => $normEnd,
                ]);
                $teacherConflict = $teacherConflictStmt->fetch();

                if ($teacherConflict) {
                    $errors[] = sprintf(
                        'Teacher time conflict: Assigned invigilator %s has another duty ("%s", %s - %s) on %s.',
                        $teacher['name'],
                        $teacherConflict['subject'],
                        format_time($teacherConflict['start_time']),
                        format_time($teacherConflict['end_time']),
                        format_date($form['exam_date'])
                    );
                }
            }
        }

        if (empty($errors)) {
            $updateStmt = $pdo->prepare(
                'UPDATE exam_schedule
                 SET subject = :subject,
                     exam_date = :exam_date,
                     start_time = :start_time,
                     end_time = :end_time,
                     hall_id = :hall_id,
                     status = :status
                 WHERE exam_id = :id'
            );
            $updateStmt->execute([
                'subject'    => $form['subject'],
                'exam_date'  => $form['exam_date'],
                'start_time' => $normStart,
                'end_time'   => $normEnd,
                'hall_id'    => $hallIdInt,
                'status'     => $form['status'],
                'id'         => $examId,
            ]);

            set_flash('success', 'Examination schedule updated successfully.');
            redirect('examinations/index');
        }
    }
} catch (Throwable $e) {
    error_log('Edit examination error: ' . $e->getMessage());
    $errors[] = safe_db_error_message();
}

$pageTitle = 'Edit Examination';
require BASE_PATH . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Edit Examination #<?= e((string) $examId) ?></h2>
        <a href="<?= e(route_url('examinations/index')) ?>" class="btn btn-secondary">Back to Schedule</a>
    </div>

    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <div>
                    <strong>Unable to update examination:</strong>
                    <ul class="error-list">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(route_url('examinations/edit', ['id' => $examId])) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="exam_id" value="<?= e((string) $examId) ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label for="subject" class="form-label">Subject <span class="required-star">*</span></label>
                    <input type="text" id="subject" name="subject" class="form-control" maxlength="100" value="<?= e($form['subject']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="exam_date" class="form-label">Examination Date <span class="required-star">*</span></label>
                    <input type="date" id="exam_date" name="exam_date" class="form-control" value="<?= e($form['exam_date']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="start_time" class="form-label">Start Time <span class="required-star">*</span></label>
                    <input type="time" id="start_time" name="start_time" class="form-control" value="<?= e($form['start_time']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="end_time" class="form-label">End Time <span class="required-star">*</span></label>
                    <input type="time" id="end_time" name="end_time" class="form-control" value="<?= e($form['end_time']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="hall_id" class="form-label">Examination Hall <span class="required-star">*</span></label>
                    <select id="hall_id" name="hall_id" class="form-control" required>
                        <option value="">-- Select Active Hall --</option>
                        <?php foreach ($activeHalls as $hall): ?>
                            <option value="<?= e((string) $hall['hall_id']) ?>" <?= (string) $form['hall_id'] === (string) $hall['hall_id'] ? 'selected' : '' ?>>
                                <?= e($hall['hall_name']) ?> (Capacity: <?= e((string) $hall['capacity']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="Scheduled" <?= $form['status'] === 'Scheduled' ? 'selected' : '' ?>>Scheduled</option>
                        <option value="Cancelled" <?= $form['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Update Examination</button>
                <a href="<?= e(route_url('examinations/index')) ?>" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require BASE_PATH . '/includes/footer.php'; ?>
