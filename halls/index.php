<?php
/**
 * Examination Halls Listing & Search
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$search = trim((string) ($_GET['search'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
if (!in_array($statusFilter, ['', 'Active', 'Inactive'], true)) {
    $statusFilter = '';
}

$halls = [];
$dbError = null;

try {
    $pdo = get_db_connection();

    $sql = 'SELECT hall_id, hall_name, capacity, location, status FROM exam_halls WHERE 1=1';
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (hall_name ILIKE :q OR COALESCE(location, \'\') ILIKE :q)';
        $params['q'] = '%' . $search . '%';
    }

    if ($statusFilter !== '') {
        $sql .= ' AND status = :status';
        $params['status'] = $statusFilter;
    }

    $sql .= ' ORDER BY hall_id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $halls = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('Hall list error: ' . $e->getMessage());
    $dbError = safe_db_error_message();
}

$pageTitle = 'Examination Halls';
require BASE_PATH . '/includes/header.php';
?>

<?php if ($dbError !== null): ?>
    <div class="alert alert-error" role="alert">
        <span><?= e($dbError) ?></span>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Manage Examination Halls</h2>
        <a href="<?= e(route_url('halls/add')) ?>" class="btn btn-primary">+ Add Hall</a>
    </div>

    <div class="card-body">
        <div class="toolbar">
            <form method="get" action="index.php" class="filter-bar">
    <input type="hidden" name="route" value="halls/index">

                <div class="filter-group">
                    <label for="search">Search</label>
                    <input
                        type="text"
                        id="search"
                        name="search"
                        class="form-control"
                        placeholder="Hall name or location..."
                        value="<?= e($search) ?>"
                    >
                </div>

                <div class="filter-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="">All Statuses</option>
                        <option value="Active" <?= $statusFilter === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Inactive" <?= $statusFilter === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="filter-group">
                    <button type="submit" class="btn btn-secondary">Filter</button>
                </div>

                <?php if ($search !== '' || $statusFilter !== ''): ?>
                    <div class="filter-group">
                        <a href="<?= e(route_url('halls/index')) ?>" class="btn btn-secondary">Reset</a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($halls)): ?>
            <div class="empty-state">
                No examination halls found matching the current criteria.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Hall Name</th>
                            <th>Capacity</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($halls as $hall): ?>
                            <tr>
                                <td>#<?= e((string) $hall['hall_id']) ?></td>
                                <td><strong><?= e($hall['hall_name']) ?></strong></td>
                                <td><?= e((string) $hall['capacity']) ?> seats</td>
                                <td><?= e($hall['location'] ?: '-') ?></td>
                                <td>
                                    <span class="badge <?= e(status_badge_class($hall['status'])) ?>">
                                        <?= e($hall['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <a href="<?= e(route_url('halls/edit', ['id' => $hall['hall_id']])) ?>" class="btn btn-sm btn-secondary">Edit</a>
                                        <form
                                            method="post"
                                            action="<?= e(route_url('halls/status')) ?>"
                                            class="inline-form"
                                            data-confirm="<?= $hall['status'] === 'Active' ? 'Deactivate this hall? Inactive halls cannot be selected for new examinations.' : 'Activate this hall?' ?>"
                                        >
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="hall_id" value="<?= e((string) $hall['hall_id']) ?>">
                                            <?php if ($hall['status'] === 'Active'): ?>
                                                <button type="submit" class="btn btn-sm btn-danger">Deactivate</button>
                                            <?php else: ?>
                                                <button type="submit" class="btn btn-sm btn-success">Activate</button>
                                            <?php endif; ?>
                                        </form>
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
