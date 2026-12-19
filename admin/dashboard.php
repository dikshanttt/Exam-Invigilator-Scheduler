<?php
/**
 * Administrator Dashboard
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$stats = [
    'active_teachers'    => 0,
    'active_halls'       => 0,
    'scheduled_exams'    => 0,
    'active_assignments' => 0,
];
$upcomingExams = [];
$recentAssignments = [];
$dbError = null;

try {
    $pdo = get_db_connection();

    $stats['active_teachers'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM teachers WHERE status = 'Active'"
    )->fetchColumn();

    $stats['active_halls'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM exam_halls WHERE status = 'Active'"
    )->fetchColumn();

    $stats['scheduled_exams'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM exam_schedule WHERE status = 'Scheduled'"
    )->fetchColumn();

    $stats['active_assignments'] = (int) $pdo->query(
        "SELECT COUNT(*)
         FROM duty_assignments da
         JOIN exam_schedule es ON es.exam_id = da.exam_id
         WHERE da.status = 'Assigned' AND es.status = 'Scheduled'"
    )->fetchColumn();

    $upcomingExams = $pdo->query(
        "SELECT es.exam_id, es.subject, es.exam_date, es.start_time, es.end_time, eh.hall_name,
                COUNT(da.assignment_id) FILTER (WHERE da.status = 'Assigned') AS invigilator_count
         FROM exam_schedule es
         JOIN exam_halls eh ON eh.hall_id = es.hall_id
         LEFT JOIN duty_assignments da ON da.exam_id = es.exam_id
         WHERE es.status = 'Scheduled' AND es.exam_date >= CURRENT_DATE
         GROUP BY es.exam_id, eh.hall_name
         ORDER BY es.exam_date ASC, es.start_time ASC
         LIMIT 8"
    )->fetchAll();

    $recentAssignments = $pdo->query(
        "SELECT da.assignment_id, da.assigned_date, da.status AS assignment_status,
                t.name AS teacher_name, es.subject AS exam_subject,
                es.exam_date, es.start_time, eh.hall_name
         FROM duty_assignments da
         JOIN teachers t ON t.teacher_id = da.teacher_id
         JOIN exam_schedule es ON es.exam_id = da.exam_id
         JOIN exam_halls eh ON eh.hall_id = es.hall_id
         ORDER BY da.assigned_date DESC, da.assignment_id DESC
         LIMIT 8"
    )->fetchAll();
} catch (Throwable $e) {
    error_log('Dashboard load error: ' . $e->getMessage());
    $dbError = safe_db_error_message();
}

$pageTitle = 'Dashboard';
require BASE_PATH . '/includes/header.php';
?>

<?php if ($dbError !== null): ?>
    <div class="alert alert-error" role="alert">
        <span><?= e($dbError) ?></span>
    </div>
<?php endif; ?>

<section class="stats-grid" aria-label="System Summary">
    <div class="stat-card">
        <div class="stat-label">Active Teachers</div>
        <div class="stat-value"><?= e($dbError !== null ? '--' : (string) $stats['active_teachers']) ?></div>
        <a href="<?= e(route_url('teachers/index', ['status' => 'Active'])) ?>" class="stat-link">Manage Teachers &rarr;</a>
    </div>

    <div class="stat-card">
        <div class="stat-label">Active Examination Halls</div>
        <div class="stat-value"><?= e($dbError !== null ? '--' : (string) $stats['active_halls']) ?></div>
        <a href="<?= e(route_url('halls/index', ['status' => 'Active'])) ?>" class="stat-link">Manage Halls &rarr;</a>
    </div>

    <div class="stat-card">
        <div class="stat-label">Scheduled Examinations</div>
        <div class="stat-value"><?= e($dbError !== null ? '--' : (string) $stats['scheduled_exams']) ?></div>
        <a href="<?= e(route_url('examinations/index', ['status' => 'Scheduled'])) ?>" class="stat-link">View Schedule &rarr;</a>
    </div>

    <div class="stat-card">
        <div class="stat-label">Active Duty Assignments</div>
        <div class="stat-value"><?= e($dbError !== null ? '--' : (string) $stats['active_assignments']) ?></div>
        <a href="<?= e(route_url('assignments/index')) ?>" class="stat-link">Manage Duties &rarr;</a>
    </div>
</section>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Quick Actions</h2>
    </div>
    <div class="card-body">
        <div class="quick-actions">
            <a href="<?= e(route_url('teachers/add')) ?>" class="btn btn-secondary">+ Add Teacher</a>
            <a href="<?= e(route_url('halls/add')) ?>" class="btn btn-secondary">+ Add Hall</a>
            <a href="<?= e(route_url('examinations/add')) ?>" class="btn btn-secondary">+ Schedule Exam</a>
            <a href="<?= e(route_url('assignments/add')) ?>" class="btn btn-primary">+ Assign Invigilator</a>
            <a href="<?= e(route_url('reports/examination_roster')) ?>" class="btn btn-secondary">Print Exam Roster</a>
            <a href="<?= e(route_url('reports/teacher_duties')) ?>" class="btn btn-secondary">Teacher Duty Report</a>
        </div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Upcoming Examinations</h2>
            <a href="<?= e(route_url('examinations/index')) ?>" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <div class="card-body">
            <?php if (empty($upcomingExams)): ?>
                <div class="empty-state">No upcoming scheduled examinations found.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Date &amp; Time</th>
                                <th>Hall</th>
                                <th>Assigned</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcomingExams as $exam): ?>
                                <tr>
                                    <td><strong><?= e($exam['subject']) ?></strong></td>
                                    <td>
                                        <?= e(format_date($exam['exam_date'])) ?><br>
                                        <span class="form-hint"><?= e(format_time($exam['start_time'])) ?> - <?= e(format_time($exam['end_time'])) ?></span>
                                    </td>
                                    <td><?= e($exam['hall_name']) ?></td>
                                    <td><?= e((string) $exam['invigilator_count']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Duty Assignments</h2>
            <a href="<?= e(route_url('assignments/index')) ?>" class="btn btn-sm btn-secondary">View All</a>
        </div>
        <div class="card-body">
            <?php if (empty($recentAssignments)): ?>
                <div class="empty-state">No duty assignments recorded yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Teacher</th>
                                <th>Examination</th>
                                <th>Hall</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentAssignments as $item): ?>
                                <tr>
                                    <td><strong><?= e($item['teacher_name']) ?></strong></td>
                                    <td>
                                        <?= e($item['exam_subject']) ?><br>
                                        <span class="form-hint"><?= e(format_date($item['exam_date'])) ?> (<?= e(format_time($item['start_time'])) ?>)</span>
                                    </td>
                                    <td><?= e($item['hall_name']) ?></td>
                                    <td>
                                        <span class="badge <?= e(status_badge_class($item['assignment_status'])) ?>">
                                            <?= e($item['assignment_status']) ?>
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
</div>

<?php require BASE_PATH . '/includes/footer.php'; ?>
