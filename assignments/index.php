<?php
/**
 * Duty Assignments Listing (All / Examination-wise / Teacher-wise)
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$examFilter = (int) ($_GET['exam_id'] ?? 0);
$teacherFilter = (int) ($_GET['teacher_id'] ?? 0);
$statusFilter = trim((string) ($_GET['status'] ?? 'Assigned'));
if (!in_array($statusFilter, ['All', 'Assigned', 'Cancelled'], true)) {
    $statusFilter = 'Assigned';
}

$assignments = [];
$exams = [];
$teachers = [];
$dbError = null;

try {
    $pdo = get_db_connection();

    $exams = $pdo->query(
        'SELECT es.exam_id, es.subject, es.exam_date, es.start_time, eh.hall_name, es.status
         FROM exam_schedule es
         JOIN exam_halls eh ON eh.hall_id = es.hall_id
         ORDER BY es.exam_date DESC, es.start_time ASC'
    )->fetchAll();

    $teachers = $pdo->query(
        'SELECT teacher_id, name, department, status
         FROM teachers
         ORDER BY name ASC'
    )->fetchAll();

    $sql = 'SELECT da.assignment_id, da.assigned_date, da.status AS assignment_status,
                   t.teacher_id, t.name AS teacher_name, t.department, t.subject AS teacher_subject,
                   es.exam_id, es.subject AS exam_subject, es.exam_date, es.start_time, es.end_time,
                   es.status AS exam_status, eh.hall_name
            FROM duty_assignments da
            JOIN teachers t ON t.teacher_id = da.teacher_id
            JOIN exam_schedule es ON es.exam_id = da.exam_id
            JOIN exam_halls eh ON eh.hall_id = es.hall_id
            WHERE 1=1';
    $params = [];

    if ($examFilter > 0) {
        $sql .= ' AND da.exam_id = :exam_id';
        $params['exam_id'] = $examFilter;
    }

    if ($teacherFilter > 0) {
        $sql .= ' AND da.teacher_id = :teacher_id';
        $params['teacher_id'] = $teacherFilter;
    }

    if ($statusFilter !== 'All') {
        $sql .= ' AND da.status = :status';
        $params['status'] = $statusFilter;
    }

    $sql .= ' ORDER BY es.exam_date DESC, es.start_time ASC, da.assignment_id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $assignments = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('Assignment list error: ' . $e->getMessage());
    $dbError = safe_db_error_message();
}

$pageTitle = 'Duty Assignments';
require BASE_PATH . '/includes/header.php';
?>

<?php if ($dbError !== null): ?>
    <div class="alert alert-error" role="alert">
        <span><?= e($dbError) ?></span>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Invigilator Duty Assignments</h2>
        <a href="<?= e(route_url('assignments/add')) ?>" class="btn btn-primary">+ Assign Invigilator</a>
    </div>

    <div class="card-body">
        <div class="toolbar">
            <form method="get" action="index.php" class="filter-bar">
    <input type="hidden" name="route" value="assignments/index">

                <div class="filter-group">
                    <label for="exam_id">Examination</label>
                    <select id="exam_id" name="exam_id" class="form-control">
                        <option value="0">All Examinations</option>
                        <?php foreach ($exams as $exam): ?>
                            <option value="<?= e((string) $exam['exam_id']) ?>" <?= $examFilter === (int) $exam['exam_id'] ? 'selected' : '' ?>>
                                <?= e($exam['subject']) ?> (<?= e(format_date($exam['exam_date'])) ?> — <?= e($exam['hall_name']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="teacher_id">Teacher</label>
                    <select id="teacher_id" name="teacher_id" class="form-control">
                        <option value="0">All Teachers</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?= e((string) $teacher['teacher_id']) ?>" <?= $teacherFilter === (int) $teacher['teacher_id'] ? 'selected' : '' ?>>
                                <?= e($teacher['name']) ?><?= $teacher['department'] ? ' (' . e($teacher['department']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="status">Assignment Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="Assigned" <?= $statusFilter === 'Assigned' ? 'selected' : '' ?>>Assigned (Active)</option>
                        <option value="Cancelled" <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>>Cancelled (History)</option>
                        <option value="All" <?= $statusFilter === 'All' ? 'selected' : '' ?>>All Records</option>
                    </select>
                </div>

                <div class="filter-group">
                    <button type="submit" class="btn btn-secondary">Filter</button>
                </div>

                <?php if ($examFilter > 0 || $teacherFilter > 0 || $statusFilter !== 'Assigned'): ?>
                    <div class="filter-group">
                        <a href="<?= e(route_url('assignments/index')) ?>" class="btn btn-secondary">Reset</a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($assignments)): ?>
            <div class="empty-state">
                No duty assignments found matching the selected filters.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Teacher</th>
                            <th>Department</th>
                            <th>Exam Subject</th>
                            <th>Exam Date &amp; Time</th>
                            <th>Hall</th>
                            <th>Assigned On</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assignments as $row): ?>
                            <tr>
                                <td>#<?= e((string) $row['assignment_id']) ?></td>
                                <td>
                                    <a href="<?= e(route_url('teachers/view', ['id' => $row['teacher_id']])) ?>">
                                        <strong><?= e($row['teacher_name']) ?></strong>
                                    </a>
                                    <div class="form-hint">Subject: <?= e($row['teacher_subject']) ?></div>
                                </td>
                                <td><?= e($row['department'] ?: '-') ?></td>
                                <td>
                                    <strong><?= e($row['exam_subject']) ?></strong>
                                    <?php if ($row['exam_status'] === 'Cancelled'): ?>
                                        <div><span class="badge badge-danger">Exam Cancelled</span></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= e(format_date($row['exam_date'])) ?><br>
                                    <span class="form-hint"><?= e(format_time($row['start_time'])) ?> - <?= e(format_time($row['end_time'])) ?></span>
                                </td>
                                <td><?= e($row['hall_name']) ?></td>
                                <td><?= e(format_date($row['assigned_date'])) ?></td>
                                <td>
                                    <span class="badge <?= e(status_badge_class($row['assignment_status'])) ?>">
                                        <?= e($row['assignment_status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($row['assignment_status'] === 'Assigned'): ?>
                                        <form
                                            method="post"
                                            action="<?= e(route_url('assignments/cancel')) ?>"
                                            class="inline-form"
                                            data-confirm="Cancel this invigilation duty assignment? The record will remain in history."
                                        >
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="assignment_id" value="<?= e((string) $row['assignment_id']) ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Cancel Duty</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="form-hint">No actions</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require BASE_PATH . '/includes/footer.php'; ?>
