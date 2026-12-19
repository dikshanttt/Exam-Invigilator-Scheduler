<?php
/**
 * Examination Schedule Listing & Date Filter
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$examDateFilter = trim((string) ($_GET['exam_date'] ?? ''));
if ($examDateFilter !== '' && !is_valid_date($examDateFilter)) {
    $examDateFilter = '';
}

$search = trim((string) ($_GET['search'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
if (!in_array($statusFilter, ['', 'Scheduled', 'Cancelled'], true)) {
    $statusFilter = '';
}

$examinations = [];
$dbError = null;

try {
    $pdo = get_db_connection();

    $sql = "SELECT es.exam_id, es.subject, es.exam_date, es.start_time, es.end_time, es.status,
                   eh.hall_id, eh.hall_name,
                   COUNT(da.assignment_id) FILTER (WHERE da.status = 'Assigned') AS assigned_count
            FROM exam_schedule es
            JOIN exam_halls eh ON eh.hall_id = es.hall_id
            LEFT JOIN duty_assignments da ON da.exam_id = es.exam_id
            WHERE 1=1";
    $params = [];

    if ($examDateFilter !== '') {
        $sql .= ' AND es.exam_date = :exam_date';
        $params['exam_date'] = $examDateFilter;
    }

    if ($search !== '') {
        $sql .= ' AND (es.subject ILIKE :q OR eh.hall_name ILIKE :q)';
        $params['q'] = '%' . $search . '%';
    }

    if ($statusFilter !== '') {
        $sql .= ' AND es.status = :status';
        $params['status'] = $statusFilter;
    }

    $sql .= ' GROUP BY es.exam_id, eh.hall_id, eh.hall_name
              ORDER BY es.exam_date ASC, es.start_time ASC, es.exam_id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $examinations = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('Examination list error: ' . $e->getMessage());
    $dbError = safe_db_error_message();
}

$pageTitle = 'Examination Schedule';
require BASE_PATH . '/includes/header.php';
?>

<?php if ($dbError !== null): ?>
    <div class="alert alert-error" role="alert">
        <span><?= e($dbError) ?></span>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Examination Schedule</h2>
        <a href="<?= e(route_url('examinations/add')) ?>" class="btn btn-primary">+ Schedule Examination</a>
    </div>

    <div class="card-body">
        <div class="toolbar">
            <form method="get" action="index.php" class="filter-bar">
    <input type="hidden" name="route" value="examinations/index">

                <div class="filter-group">
                    <label for="exam_date">Exam Date</label>
                    <input
                        type="date"
                        id="exam_date"
                        name="exam_date"
                        class="form-control"
                        value="<?= e($examDateFilter) ?>"
                    >
                </div>

                <div class="filter-group">
                    <label for="search">Subject / Hall</label>
                    <input
                        type="text"
                        id="search"
                        name="search"
                        class="form-control"
                        placeholder="Search subject or hall..."
                        value="<?= e($search) ?>"
                    >
                </div>

                <div class="filter-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">All Statuses</option>
                        <option value="Scheduled" <?= $statusFilter === 'Scheduled' ? 'selected' : '' ?>>Scheduled</option>
                        <option value="Cancelled" <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>

                <div class="filter-group">
                    <button type="submit" class="btn btn-secondary">Filter</button>
                </div>

                <?php if ($examDateFilter !== '' || $search !== '' || $statusFilter !== ''): ?>
                    <div class="filter-group">
                        <a href="<?= e(route_url('examinations/index')) ?>" class="btn btn-secondary">Reset</a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($examinations)): ?>
            <div class="empty-state">
                No examinations found matching the selected filters.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Subject</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Hall</th>
                            <th>Invigilators</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($examinations as $exam): ?>
                            <tr>
                                <td>#<?= e((string) $exam['exam_id']) ?></td>
                                <td><strong><?= e($exam['subject']) ?></strong></td>
                                <td><?= e(format_date($exam['exam_date'])) ?></td>
                                <td><?= e(format_time($exam['start_time'])) ?> - <?= e(format_time($exam['end_time'])) ?></td>
                                <td><?= e($exam['hall_name']) ?></td>
                                <td><?= e((string) $exam['assigned_count']) ?></td>
                                <td>
                                    <span class="badge <?= e(status_badge_class($exam['status'])) ?>">
                                        <?= e($exam['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <a href="<?= e(route_url('examinations/edit', ['id' => $exam['exam_id']])) ?>" class="btn btn-sm btn-secondary">Edit</a>
                                        <?php if ($exam['status'] === 'Scheduled'): ?>
                                            <a href="<?= e(route_url('assignments/add', ['exam_id' => $exam['exam_id']])) ?>" class="btn btn-sm btn-primary">Assign</a>
                                            <form
                                                method="post"
                                                action="<?= e(route_url('examinations/cancel')) ?>"
                                                class="inline-form"
                                                data-confirm="Cancel this examination? Existing duty history will be preserved and hall conflicts will be released."
                                            >
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="exam_id" value="<?= e((string) $exam['exam_id']) ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Cancel</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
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
