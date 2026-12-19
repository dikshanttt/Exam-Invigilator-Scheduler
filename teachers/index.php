<?php
/**
 * Teacher Listing & Search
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

$teachers = [];
$dbError = null;

try {
    $pdo = get_db_connection();

    $sql = 'SELECT teacher_id, name, email, phone, department, subject, status FROM teachers WHERE 1=1';
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (name ILIKE :q OR COALESCE(email, \'\') ILIKE :q OR COALESCE(department, \'\') ILIKE :q OR subject ILIKE :q)';
        $params['q'] = '%' . $search . '%';
    }

    if ($statusFilter !== '') {
        $sql .= ' AND status = :status';
        $params['status'] = $statusFilter;
    }

    $sql .= ' ORDER BY teacher_id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $teachers = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('Teacher list error: ' . $e->getMessage());
    $dbError = safe_db_error_message();
}

$pageTitle = 'Teachers';
require BASE_PATH . '/includes/header.php';
?>

<?php if ($dbError !== null): ?>
    <div class="alert alert-error" role="alert">
        <span><?= e($dbError) ?></span>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Manage Teachers</h2>
        <a href="<?= e(route_url('teachers/add')) ?>" class="btn btn-primary">+ Add Teacher</a>
    </div>

    <div class="card-body">
        <div class="toolbar">
            <form method="get" action="index.php" class="filter-bar">
    <input type="hidden" name="route" value="teachers/index">

                <div class="filter-group">
                    <label for="search">Search</label>
                    <input
                        type="text"
                        id="search"
                        name="search"
                        class="form-control"
                        placeholder="Name, email, department, subject..."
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
                        <a href="<?= e(route_url('teachers/index')) ?>" class="btn btn-secondary">Reset</a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($teachers)): ?>
            <div class="empty-state">
                No teachers found matching the current criteria.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Department</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teachers as $teacher): ?>
                            <tr>
                                <td>#<?= e((string) $teacher['teacher_id']) ?></td>
                                <td><strong><?= e($teacher['name']) ?></strong></td>
                                <td><?= e($teacher['email'] ?: '-') ?></td>
                                <td><?= e($teacher['phone'] ?: '-') ?></td>
                                <td><?= e($teacher['department'] ?: '-') ?></td>
                                <td><?= e($teacher['subject']) ?></td>
                                <td>
                                    <span class="badge <?= e(status_badge_class($teacher['status'])) ?>">
                                        <?= e($teacher['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <a href="<?= e(route_url('teachers/view', ['id' => $teacher['teacher_id']])) ?>" class="btn btn-sm btn-secondary">View</a>
                                        <a href="<?= e(route_url('teachers/edit', ['id' => $teacher['teacher_id']])) ?>" class="btn btn-sm btn-secondary">Edit</a>
                                        <form
                                            method="post"
                                            action="<?= e(route_url('teachers/delete')) ?>"
                                            class="inline-form"
                                            data-confirm="<?= $teacher['status'] === 'Active' ? 'Deactivate this teacher? Historical duty records will be preserved.' : 'Reactivate this teacher?' ?>"
                                        >
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="teacher_id" value="<?= e((string) $teacher['teacher_id']) ?>">
                                            <?php if ($teacher['status'] === 'Active'): ?>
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
