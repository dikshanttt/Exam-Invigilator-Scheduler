<?php
/**
 * View Individual Teacher Details & Duty History
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$teacherId = (int) ($_GET['id'] ?? 0);
if ($teacherId <= 0) {
    set_flash('error', 'Invalid teacher selected.');
    redirect('teachers/index');
}

$teacher = null;
$duties = [];
$activeDutyCount = 0;
$dbError = null;

try {
    $pdo = get_db_connection();

    $stmt = $pdo->prepare(
        'SELECT teacher_id, name, email, phone, department, subject, status
         FROM teachers WHERE teacher_id = :id LIMIT 1'
    );
    $stmt->execute(['id' => $teacherId]);
    $teacher = $stmt->fetch();

    if (!$teacher) {
        set_flash('error', 'Teacher record not found.');
        redirect('teachers/index');
    }

    $dutyStmt = $pdo->prepare(
        'SELECT da.assignment_id, da.assigned_date, da.status AS assignment_status,
                es.exam_id, es.subject AS exam_subject, es.exam_date, es.start_time, es.end_time,
                es.status AS exam_status, eh.hall_name
         FROM duty_assignments da
         JOIN exam_schedule es ON es.exam_id = da.exam_id
         JOIN exam_halls eh ON eh.hall_id = es.hall_id
         WHERE da.teacher_id = :id
         ORDER BY es.exam_date DESC, es.start_time DESC, da.assignment_id DESC'
    );
    $dutyStmt->execute(['id' => $teacherId]);
    $duties = $dutyStmt->fetchAll();

    foreach ($duties as $duty) {
        if ($duty['assignment_status'] === 'Assigned' && $duty['exam_status'] === 'Scheduled') {
            $activeDutyCount++;
        }
    }
} catch (Throwable $e) {
    error_log('View teacher error: ' . $e->getMessage());
    $dbError = safe_db_error_message();
}

$pageTitle = 'Teacher Details';
require BASE_PATH . '/includes/header.php';
?>

<?php if ($dbError !== null): ?>
    <div class="alert alert-error" role="alert">
        <span><?= e($dbError) ?></span>
    </div>
<?php elseif ($teacher !== null): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><?= e($teacher['name']) ?> (#<?= e((string) $teacher['teacher_id']) ?>)</h2>
            <div class="action-group">
                <a href="<?= e(route_url('teachers/edit', ['id' => $teacher['teacher_id']])) ?>" class="btn btn-primary">Edit Teacher</a>
                <a href="<?= e(route_url('teachers/index')) ?>" class="btn btn-secondary">Back to Teachers</a>
            </div>
        </div>
        <div class="card-body">
            <div class="detail-grid">
                <div>
                    <div class="detail-item-label">Full Name</div>
                    <div class="detail-item-value"><?= e($teacher['name']) ?></div>
                </div>
                <div>
                    <div class="detail-item-label">Email</div>
                    <div class="detail-item-value"><?= e($teacher['email'] ?: '-') ?></div>
                </div>
                <div>
                    <div class="detail-item-label">Phone</div>
                    <div class="detail-item-value"><?= e($teacher['phone'] ?: '-') ?></div>
                </div>
                <div>
                    <div class="detail-item-label">Department</div>
                    <div class="detail-item-value"><?= e($teacher['department'] ?: '-') ?></div>
                </div>
                <div>
                    <div class="detail-item-label">Subject</div>
                    <div class="detail-item-value"><?= e($teacher['subject']) ?></div>
                </div>
                <div>
                    <div class="detail-item-label">Status</div>
                    <div class="detail-item-value">
                        <span class="badge <?= e(status_badge_class($teacher['status'])) ?>">
                            <?= e($teacher['status']) ?>
                        </span>
                    </div>
                </div>
                <div>
                    <div class="detail-item-label">Active Duties</div>
                    <div class="detail-item-value"><?= e((string) $activeDutyCount) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Invigilation Duty History</h2>
            <?php if ($teacher['status'] === 'Active'): ?>
                <a href="<?= e(route_url('assignments/add', ['teacher_id' => $teacher['teacher_id']])) ?>" class="btn btn-sm btn-primary">+ Assign Duty</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($duties)): ?>
                <div class="empty-state">No invigilation duties recorded for this teacher yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Assignment ID</th>
                                <th>Exam Subject</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Hall</th>
                                <th>Exam Status</th>
                                <th>Duty Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($duties as $duty): ?>
                                <tr>
                                    <td>#<?= e((string) $duty['assignment_id']) ?></td>
                                    <td><?= e($duty['exam_subject']) ?></td>
                                    <td><?= e(format_date($duty['exam_date'])) ?></td>
                                    <td><?= e(format_time($duty['start_time'])) ?> - <?= e(format_time($duty['end_time'])) ?></td>
                                    <td><?= e($duty['hall_name']) ?></td>
                                    <td>
                                        <span class="badge <?= e(status_badge_class($duty['exam_status'])) ?>">
                                            <?= e($duty['exam_status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= e(status_badge_class($duty['assignment_status'])) ?>">
                                            <?= e($duty['assignment_status']) ?>
                                        </span>
                                    </td>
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
