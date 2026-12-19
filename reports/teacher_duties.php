<?php
/**
 * Report 2: Teacher-Wise Duty Report (Printable with Date Filtering)
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$fromDate = trim((string) ($_GET['from_date'] ?? ''));
$toDate = trim((string) ($_GET['to_date'] ?? ''));
$teacherFilter = (int) ($_GET['teacher_id'] ?? 0);

if ($fromDate !== '' && !is_valid_date($fromDate)) {
    $fromDate = '';
}
if ($toDate !== '' && !is_valid_date($toDate)) {
    $toDate = '';
}

$teachers = [];
$dutyRecords = [];
$teacherActiveCounts = [];
$totalActiveDuties = 0;
$dbError = null;

try {
    $pdo = get_db_connection();

    $teachers = $pdo->query(
        'SELECT teacher_id, name, department FROM teachers ORDER BY name ASC'
    )->fetchAll();

    $sql = "SELECT da.assignment_id, da.status AS assignment_status,
                   t.teacher_id, t.name AS teacher_name, t.department,
                   es.subject AS exam_subject, es.exam_date, es.start_time, es.end_time,
                   es.status AS exam_status, eh.hall_name
            FROM duty_assignments da
            JOIN teachers t ON t.teacher_id = da.teacher_id
            JOIN exam_schedule es ON es.exam_id = da.exam_id
            JOIN exam_halls eh ON eh.hall_id = es.hall_id
            WHERE 1=1";
    $params = [];

    if ($fromDate !== '') {
        $sql .= ' AND es.exam_date >= :from_date';
        $params['from_date'] = $fromDate;
    }

    if ($toDate !== '') {
        $sql .= ' AND es.exam_date <= :to_date';
        $params['to_date'] = $toDate;
    }

    if ($teacherFilter > 0) {
        $sql .= ' AND t.teacher_id = :teacher_id';
        $params['teacher_id'] = $teacherFilter;
    }

    $sql .= ' ORDER BY t.name ASC, es.exam_date ASC, es.start_time ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $dutyRecords = $stmt->fetchAll();

    foreach ($dutyRecords as $record) {
        $tid = (int) $record['teacher_id'];
        if (!isset($teacherActiveCounts[$tid])) {
            $teacherActiveCounts[$tid] = [
                'name'         => $record['teacher_name'],
                'department'   => $record['department'] ?: '-',
                'active_count' => 0,
            ];
        }

        if ($record['assignment_status'] === 'Assigned' && $record['exam_status'] === 'Scheduled') {
            $teacherActiveCounts[$tid]['active_count']++;
            $totalActiveDuties++;
        }
    }
} catch (Throwable $e) {
    error_log('Teacher duty report error: ' . $e->getMessage());
    $dbError = safe_db_error_message();
}

$pageTitle = 'Teacher-Wise Duty Report';
require BASE_PATH . '/includes/header.php';
?>

<div class="print-only-header">
    <h2><?= e(APP_NAME) ?></h2>
    <p>
        <strong>Teacher-Wise Invigilation Duty Report</strong>
        <?php if ($fromDate !== '' || $toDate !== ''): ?>
            | Period: <?= e($fromDate !== '' ? format_date($fromDate) : 'Start') ?> to <?= e($toDate !== '' ? format_date($toDate) : 'End') ?>
        <?php endif; ?>
        | Printed on: <?= e(date('d M Y, h:i A')) ?>
    </p>
</div>

<?php if ($dbError !== null): ?>
    <div class="alert alert-error" role="alert">
        <span><?= e($dbError) ?></span>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header no-print">
        <h2 class="card-title">Teacher-Wise Duty Report</h2>
        <div class="action-group">
            <a href="<?= e(route_url('reports/examination_roster')) ?>" class="btn btn-secondary">Examination Roster</a>
            <button type="button" class="btn btn-primary" data-print-page>Print Report</button>
        </div>
    </div>

    <div class="card-body">
        <div class="toolbar no-print">
            <form method="get" action="index.php" class="filter-bar">
    <input type="hidden" name="route" value="reports/teacher_duties">

                <div class="filter-group">
                    <label for="teacher_id">Teacher</label>
                    <select id="teacher_id" name="teacher_id" class="form-control">
                        <option value="0">All Teachers</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?= e((string) $teacher['teacher_id']) ?>" <?= $teacherFilter === (int) $teacher['teacher_id'] ? 'selected' : '' ?>>
                                <?= e($teacher['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="from_date">From Date</label>
                    <input type="date" id="from_date" name="from_date" class="form-control" value="<?= e($fromDate) ?>">
                </div>

                <div class="filter-group">
                    <label for="to_date">To Date</label>
                    <input type="date" id="to_date" name="to_date" class="form-control" value="<?= e($toDate) ?>">
                </div>

                <div class="filter-group">
                    <button type="submit" class="btn btn-secondary">Filter</button>
                </div>

                <?php if ($fromDate !== '' || $toDate !== '' || $teacherFilter > 0): ?>
                    <div class="filter-group">
                        <a href="<?= e(route_url('reports/teacher_duties')) ?>" class="btn btn-secondary">Reset</a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <div class="summary-strip">
            <div><strong>Total Records Shown:</strong> <?= e((string) count($dutyRecords)) ?></div>
            <div><strong>Total Active Duties (Scheduled Exams):</strong> <?= e((string) $totalActiveDuties) ?></div>
        </div>

        <?php if (empty($dutyRecords)): ?>
            <div class="empty-state">
                No duty records found matching the selected filters.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Teacher Name</th>
                            <th>Department</th>
                            <th>Examination Subject</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Hall</th>
                            <th>Assignment Status</th>
                            <th>Teacher Active Duties</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dutyRecords as $record): ?>
                            <?php $tid = (int) $record['teacher_id']; ?>
                            <tr>
                                <td><strong><?= e($record['teacher_name']) ?></strong></td>
                                <td><?= e($record['department'] ?: '-') ?></td>
                                <td>
                                    <?= e($record['exam_subject']) ?>
                                    <?php if ($record['exam_status'] === 'Cancelled'): ?>
                                        <span class="badge badge-danger">Exam Cancelled</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(format_date($record['exam_date'])) ?></td>
                                <td><?= e(format_time($record['start_time'])) ?> - <?= e(format_time($record['end_time'])) ?></td>
                                <td><?= e($record['hall_name']) ?></td>
                                <td>
                                    <span class="badge <?= e(status_badge_class($record['assignment_status'])) ?>">
                                        <?= e($record['assignment_status']) ?>
                                    </span>
                                </td>
                                <td><strong><?= e((string) ($teacherActiveCounts[$tid]['active_count'] ?? 0)) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require BASE_PATH . '/includes/footer.php'; ?>
