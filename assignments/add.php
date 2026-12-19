<?php
/**
 * Assign Invigilator to Examination
 *
 * Enforces all five business validation rules:
 * 1. Teacher availability (exists and Active)
 * 2. Examination validity (exists and Scheduled)
 * 3. Duplicate assignment prevention (active assignment for same teacher & exam)
 * 4. Time conflict detection (existing_start < new_end AND new_start < existing_end on same date)
 * 5. Own-subject restriction (case-insensitive, trimmed comparison)
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$selectedExamId = (int) ($_POST['exam_id'] ?? $_GET['exam_id'] ?? 0);
$selectedTeacherId = (int) ($_POST['teacher_id'] ?? $_GET['teacher_id'] ?? 0);

$errors = [];
$scheduledExams = [];
$activeTeachers = [];
$currentExamAssignments = [];

try {
    $pdo = get_db_connection();

    $scheduledExams = $pdo->query(
        "SELECT es.exam_id, es.subject, es.exam_date, es.start_time, es.end_time, eh.hall_name
         FROM exam_schedule es
         JOIN exam_halls eh ON eh.hall_id = es.hall_id
         WHERE es.status = 'Scheduled'
         ORDER BY es.exam_date ASC, es.start_time ASC"
    )->fetchAll();

    $activeTeachers = $pdo->query(
        "SELECT teacher_id, name, department, subject
         FROM teachers
         WHERE status = 'Active'
         ORDER BY name ASC"
    )->fetchAll();

    if (is_post()) {
        require_valid_csrf('assignments/add');

        if ($selectedExamId <= 0) {
            $errors[] = 'Please select a scheduled examination.';
        }
        if ($selectedTeacherId <= 0) {
            $errors[] = 'Please select an active teacher.';
        }

        if (empty($errors)) {
            // Check 1: Teacher availability (must exist and have Active status).
            $teacherStmt = $pdo->prepare(
                'SELECT teacher_id, name, subject, status FROM teachers WHERE teacher_id = :id LIMIT 1'
            );
            $teacherStmt->execute(['id' => $selectedTeacherId]);
            $teacher = $teacherStmt->fetch();

            if (!$teacher) {
                $errors[] = 'Selected teacher was not found.';
            } elseif ($teacher['status'] !== 'Active') {
                $errors[] = "Teacher '{$teacher['name']}' is currently Inactive and cannot be assigned new duties.";
            }

            // Check 2: Examination validity (must exist and have Scheduled status).
            $examStmt = $pdo->prepare(
                'SELECT exam_id, subject, exam_date, start_time, end_time, status
                 FROM exam_schedule WHERE exam_id = :id LIMIT 1'
            );
            $examStmt->execute(['id' => $selectedExamId]);
            $exam = $examStmt->fetch();

            if (!$exam) {
                $errors[] = 'Selected examination was not found.';
            } elseif ($exam['status'] !== 'Scheduled') {
                $errors[] = "Examination '{$exam['subject']}' is Cancelled and cannot receive invigilator assignments.";
            }

            if ($teacher && $exam && empty($errors)) {
                // Check 3: Duplicate active assignment for same teacher and same exam.
                $dupStmt = $pdo->prepare(
                    "SELECT assignment_id
                     FROM duty_assignments
                     WHERE teacher_id = :teacher_id
                       AND exam_id = :exam_id
                       AND status = 'Assigned'
                     LIMIT 1"
                );
                $dupStmt->execute([
                    'teacher_id' => $selectedTeacherId,
                    'exam_id'    => $selectedExamId,
                ]);
                if ($dupStmt->fetch()) {
                    $errors[] = "Duplicate assignment: {$teacher['name']} is already assigned to this examination.";
                }

                // Check 4: Time conflict with teacher's other active assignments on scheduled exams.
                $conflictStmt = $pdo->prepare(
                    "SELECT es.exam_id, es.subject, es.exam_date, es.start_time, es.end_time, eh.hall_name
                     FROM duty_assignments da
                     JOIN exam_schedule es ON es.exam_id = da.exam_id
                     JOIN exam_halls eh ON eh.hall_id = es.hall_id
                     WHERE da.teacher_id = :teacher_id
                       AND da.status = 'Assigned'
                       AND es.status = 'Scheduled'
                       AND es.exam_id <> :exam_id
                       AND es.exam_date = :exam_date
                       AND es.start_time < :new_end
                       AND :new_start < es.end_time
                     LIMIT 1"
                );
                $conflictStmt->execute([
                    'teacher_id' => $selectedTeacherId,
                    'exam_id'    => $selectedExamId,
                    'exam_date'  => $exam['exam_date'],
                    'new_start'  => $exam['start_time'],
                    'new_end'    => $exam['end_time'],
                ]);
                $conflict = $conflictStmt->fetch();

                if ($conflict) {
                    $errors[] = sprintf(
                        'Time conflict: %s is already assigned to "%s" in %s (%s - %s) on %s.',
                        $teacher['name'],
                        $conflict['subject'],
                        $conflict['hall_name'],
                        format_time($conflict['start_time']),
                        format_time($conflict['end_time']),
                        format_date($conflict['exam_date'])
                    );
                }

                // Check 5: Own-subject restriction (case-insensitive, trimmed).
                if (subjects_match((string) $teacher['subject'], (string) $exam['subject'])) {
                    $errors[] = sprintf(
                        'Own-subject restriction: %s teaches "%s" and cannot invigilate the "%s" examination.',
                        $teacher['name'],
                        $teacher['subject'],
                        $exam['subject']
                    );
                }
            }

            if (empty($errors)) {
                try {
                    $insertStmt = $pdo->prepare(
                        "INSERT INTO duty_assignments (teacher_id, exam_id, assigned_date, status)
                         VALUES (:teacher_id, :exam_id, CURRENT_DATE, 'Assigned')"
                    );
                    $insertStmt->execute([
                        'teacher_id' => $selectedTeacherId,
                        'exam_id'    => $selectedExamId,
                    ]);

                    set_flash('success', "Assigned {$teacher['name']} to '{$exam['subject']}' successfully.");
                    redirect('assignments/index', ['exam_id' => $selectedExamId]);
                } catch (PDOException $pdoEx) {
                    // Handle PostgreSQL unique_violation (23505) on duty_active_pair_idx cleanly.
                    if ($pdoEx->getCode() === '23505') {
                        $errors[] = 'This teacher already has an active assignment for the selected examination.';
                    } else {
                        throw $pdoEx;
                    }
                }
            }
        }
    }

    if ($selectedExamId > 0) {
        $assignedStmt = $pdo->prepare(
            "SELECT da.assignment_id, t.name, t.department, t.subject
             FROM duty_assignments da
             JOIN teachers t ON t.teacher_id = da.teacher_id
             WHERE da.exam_id = :exam_id AND da.status = 'Assigned'
             ORDER BY t.name ASC"
        );
        $assignedStmt->execute(['exam_id' => $selectedExamId]);
        $currentExamAssignments = $assignedStmt->fetchAll();
    }
} catch (Throwable $e) {
    error_log('Assign invigilator error: ' . $e->getMessage());
    $errors[] = safe_db_error_message();
}

$pageTitle = 'Assign Invigilator';
require BASE_PATH . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Assign Invigilator to Examination</h2>
        <a href="<?= e(route_url('assignments/index')) ?>" class="btn btn-secondary">Back to Assignments</a>
    </div>

    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <div>
                    <strong>Assignment could not be saved:</strong>
                    <ul class="error-list">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($scheduledExams) || empty($activeTeachers)): ?>
            <div class="alert alert-warning" role="alert">
                <span>
                    Ensure there is at least one <strong>Scheduled</strong> examination and one <strong>Active</strong> teacher before assigning duties.
                </span>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(route_url('assignments/add')) ?>">
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="form-group full-width">
                    <label for="exam_id" class="form-label">Select Examination <span class="required-star">*</span></label>
                    <select id="exam_id" name="exam_id" class="form-control" required>
                        <option value="">-- Select Scheduled Examination --</option>
                        <?php foreach ($scheduledExams as $exam): ?>
                            <option value="<?= e((string) $exam['exam_id']) ?>" <?= $selectedExamId === (int) $exam['exam_id'] ? 'selected' : '' ?>>
                                <?= e($exam['subject']) ?> — <?= e(format_date($exam['exam_date'])) ?> (<?= e(format_time($exam['start_time'])) ?> - <?= e(format_time($exam['end_time'])) ?>) | <?= e($exam['hall_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="teacher_id" class="form-label">Select Invigilator (Active Teachers) <span class="required-star">*</span></label>
                    <select id="teacher_id" name="teacher_id" class="form-control" required>
                        <option value="">-- Select Active Teacher --</option>
                        <?php foreach ($activeTeachers as $teacher): ?>
                            <option value="<?= e((string) $teacher['teacher_id']) ?>" <?= $selectedTeacherId === (int) $teacher['teacher_id'] ? 'selected' : '' ?>>
                                <?= e($teacher['name']) ?><?= $teacher['department'] ? ' — ' . e($teacher['department']) : '' ?> (Subject: <?= e($teacher['subject']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-hint">
                        Validation checks: active status, duplicate assignment, overlapping exam times, and own-subject restriction.
                    </span>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Assign Invigilator</button>
                <a href="<?= e(route_url('assignments/index')) ?>" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php if ($selectedExamId > 0): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Currently Assigned Invigilators for Selected Examination</h2>
        </div>
        <div class="card-body">
            <?php if (empty($currentExamAssignments)): ?>
                <div class="empty-state">No invigilators assigned to this examination yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Teacher Name</th>
                                <th>Department</th>
                                <th>Subject Taught</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($currentExamAssignments as $item): ?>
                                <tr>
                                    <td><strong><?= e($item['name']) ?></strong></td>
                                    <td><?= e($item['department'] ?: '-') ?></td>
                                    <td><?= e($item['subject']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php require BASE_PATH . '/includes/footer.php'; ?>
