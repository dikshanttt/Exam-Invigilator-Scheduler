<?php
/**
 * Report 1: Examination-Wise Duty Roster (Printable)
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$fromDate = trim((string) ($_GET['from_date'] ?? ''));
$toDate = trim((string) ($_GET['to_date'] ?? ''));

if ($fromDate !== '' && !is_valid_date($fromDate)) {
    $fromDate = '';
}
if ($toDate !== '' && !is_valid_date($toDate)) {
    $toDate = '';
}

$rosterRows = [];
$dbError = null;

try {
    $pdo = get_db_connection();

    $sql = "SELECT es.exam_id, es.subject, es.exam_date, es.start_time, es.end_time,
                   eh.hall_name, eh.location,
                   t.name AS teacher_name, t.department AS teacher_department
            FROM exam_schedule es
            JOIN exam_halls eh ON eh.hall_id = es.hall_id
            LEFT JOIN duty_assignments da ON da.exam_id = es.exam_id AND da.status = 'Assigned'
            LEFT JOIN teachers t ON t.teacher_id = da.teacher_id
            WHERE es.status = 'Scheduled'";
    $params = [];

    if ($fromDate !== '') {
        $sql .= ' AND es.exam_date >= :from_date';
        $params['from_date'] = $fromDate;
    }

    if ($toDate !== '') {
        $sql .= ' AND es.exam_date <= :to_date';
        $params['to_date'] = $toDate;
    }

    $sql .= ' ORDER BY es.exam_date ASC, es.start_time ASC, eh.hall_name ASC, t.name ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rawRows = $stmt->fetchAll();

    // Group assigned invigilators under each examination.
    foreach ($rawRows as $row) {
        $examId = (int) $row['exam_id'];
        if (!isset($rosterRows[$examId])) {
            $rosterRows[$examId] = [
                'subject'    => $row['subject'],
                'exam_date'  => $row['exam_date'],
                'start_time' => $row['start_time'],
                'end_time'   => $row['end_time'],
                'hall_name'  => $row['hall_name'],
                'location'   => $row['location'],
                'teachers'   => [],
            ];
        }

        if ($row['teacher_name'] !== null) {
            $rosterRows[$examId]['teachers'][] = [
                'name'       => $row['teacher_name'],
                'department' => $row['teacher_department'] ?: 'N/A',
            ];
        }
    }
} catch (Throwable $e) {
    error_log('Examination roster error: ' . $e->getMessage());
    $dbError = safe_db_error_message();
}

$pageTitle = 'Examination-Wise Duty Roster';
require BASE_PATH . '/includes/header.php';
?>

<div class="print-only-header">
    <h2><?= e(APP_NAME) ?></h2>
    <p>
        <strong>Examination-Wise Invigilation Duty Roster</strong>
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
        <h2 class="card-title">Examination-Wise Duty Roster</h2>
        <div class="action-group">
            <a href="<?= e(route_url('reports/teacher_duties')) ?>" class="btn btn-secondary">Teacher Duty Report</a>
            <button type="button" class="btn btn-primary" data-print-page>Print Roster</button>
        </div>
    </div>

    <div class="card-body">
        <div class="toolbar no-print">
            <form method="get" action="index.php" class="filter-bar">
    <input type="hidden" name="route" value="reports/examination_roster">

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

                <?php if ($fromDate !== '' || $toDate !== ''): ?>
                    <div class="filter-group">
                        <a href="<?= e(route_url('reports/examination_roster')) ?>" class="btn btn-secondary">Reset</a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($rosterRows)): ?>
            <div class="empty-state">
                No scheduled examinations found for the selected date range.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Examination Subject</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Hall</th>
                            <th>Assigned Invigilators &amp; Departments</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $serial = 1; ?>
                        <?php foreach ($rosterRows as $exam): ?>
                            <tr>
                                <td><?= e((string) $serial++) ?></td>
                                <td><strong><?= e($exam['subject']) ?></strong></td>
                                <td><?= e(format_date($exam['exam_date'])) ?></td>
                                <td><?= e(format_time($exam['start_time'])) ?> - <?= e(format_time($exam['end_time'])) ?></td>
                                <td>
                                    <strong><?= e($exam['hall_name']) ?></strong>
                                    <?php if (!empty($exam['location'])): ?>
                                        <div class="form-hint"><?= e($exam['location']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (empty($exam['teachers'])): ?>
                                        <span class="form-hint">No invigilator assigned yet</span>
                                    <?php else: ?>
                                        <ul class="roster-teacher-list">
                                            <?php foreach ($exam['teachers'] as $teacher): ?>
                                                <li>
                                                    <strong><?= e($teacher['name']) ?></strong>
                                                    (<?= e($teacher['department']) ?>)
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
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
