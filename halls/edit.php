<?php
/**
 * Edit Examination Hall
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$hallId = (int) ($_GET['id'] ?? $_POST['hall_id'] ?? 0);
if ($hallId <= 0) {
    set_flash('error', 'Invalid examination hall selected.');
    redirect('halls/index');
}

$errors = [];
$form = [
    'hall_name' => '',
    'capacity'  => '',
    'location'  => '',
    'status'    => 'Active',
];

try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare(
        'SELECT hall_id, hall_name, capacity, location, status FROM exam_halls WHERE hall_id = :id LIMIT 1'
    );
    $stmt->execute(['id' => $hallId]);
    $existing = $stmt->fetch();

    if (!$existing) {
        set_flash('error', 'Examination hall not found.');
        redirect('halls/index');
    }

    $form = [
        'hall_name' => (string) $existing['hall_name'],
        'capacity'  => (string) $existing['capacity'],
        'location'  => (string) ($existing['location'] ?? ''),
        'status'    => (string) $existing['status'],
    ];

    if (is_post()) {
        require_valid_csrf('halls/index');

        $form['hall_name'] = trim((string) ($_POST['hall_name'] ?? ''));
        $form['capacity'] = trim((string) ($_POST['capacity'] ?? ''));
        $form['location'] = trim((string) ($_POST['location'] ?? ''));
        $form['status'] = trim((string) ($_POST['status'] ?? 'Active'));

        if ($form['hall_name'] === '') {
            $errors[] = 'Hall name is required.';
        } elseif (mb_strlen($form['hall_name']) > 50) {
            $errors[] = 'Hall name must not exceed 50 characters.';
        }

        $capacityInt = filter_var($form['capacity'], FILTER_VALIDATE_INT);
        if ($capacityInt === false || $capacityInt <= 0) {
            $errors[] = 'Capacity must be a positive whole number greater than zero.';
        }

        if (mb_strlen($form['location']) > 100) {
            $errors[] = 'Location must not exceed 100 characters.';
        }

        if (!in_array($form['status'], ['Active', 'Inactive'], true)) {
            $errors[] = 'Invalid status selected.';
        }

        if (empty($errors)) {
            $dupStmt = $pdo->prepare(
                'SELECT hall_id FROM exam_halls
                 WHERE LOWER(hall_name) = LOWER(:hall_name) AND hall_id <> :id LIMIT 1'
            );
            $dupStmt->execute([
                'hall_name' => $form['hall_name'],
                'id'        => $hallId,
            ]);
            if ($dupStmt->fetch()) {
                $errors[] = 'Another examination hall already uses this name.';
            }
        }

        if (empty($errors)) {
            $updateStmt = $pdo->prepare(
                'UPDATE exam_halls
                 SET hall_name = :hall_name,
                     capacity = :capacity,
                     location = :location,
                     status = :status
                 WHERE hall_id = :id'
            );
            $updateStmt->execute([
                'hall_name' => $form['hall_name'],
                'capacity'  => $capacityInt,
                'location'  => $form['location'] !== '' ? $form['location'] : null,
                'status'    => $form['status'],
                'id'        => $hallId,
            ]);

            set_flash('success', 'Examination hall updated successfully.');
            redirect('halls/index');
        }
    }
} catch (Throwable $e) {
    error_log('Edit hall error: ' . $e->getMessage());
    $errors[] = safe_db_error_message();
}

$pageTitle = 'Edit Examination Hall';
require BASE_PATH . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Edit Hall #<?= e((string) $hallId) ?></h2>
        <a href="<?= e(route_url('halls/index')) ?>" class="btn btn-secondary">Back to Halls</a>
    </div>

    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <div>
                    <strong>Please correct the following errors:</strong>
                    <ul class="error-list">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(route_url('halls/edit', ['id' => $hallId])) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="hall_id" value="<?= e((string) $hallId) ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label for="hall_name" class="form-label">Hall Name <span class="required-star">*</span></label>
                    <input type="text" id="hall_name" name="hall_name" class="form-control" maxlength="50" value="<?= e($form['hall_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="capacity" class="form-label">Seating Capacity <span class="required-star">*</span></label>
                    <input type="number" id="capacity" name="capacity" class="form-control" min="1" step="1" value="<?= e($form['capacity']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="location" class="form-label">Location / Block</label>
                    <input type="text" id="location" name="location" class="form-control" maxlength="100" value="<?= e($form['location']) ?>">
                </div>

                <div class="form-group">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="Active" <?= $form['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Inactive" <?= $form['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Update Hall</button>
                <a href="<?= e(route_url('halls/index')) ?>" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require BASE_PATH . '/includes/footer.php'; ?>
