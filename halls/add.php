<?php
/**
 * Add Examination Hall
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$form = [
    'hall_name' => '',
    'capacity'  => '',
    'location'  => '',
    'status'    => 'Active',
];
$errors = [];

if (is_post()) {
    require_valid_csrf('halls/add');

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
        try {
            $pdo = get_db_connection();

            $dupStmt = $pdo->prepare('SELECT hall_id FROM exam_halls WHERE LOWER(hall_name) = LOWER(:hall_name) LIMIT 1');
            $dupStmt->execute(['hall_name' => $form['hall_name']]);
            if ($dupStmt->fetch()) {
                $errors[] = 'An examination hall with this name already exists.';
            }

            if (empty($errors)) {
                $insertStmt = $pdo->prepare(
                    'INSERT INTO exam_halls (hall_name, capacity, location, status)
                     VALUES (:hall_name, :capacity, :location, :status)'
                );
                $insertStmt->execute([
                    'hall_name' => $form['hall_name'],
                    'capacity'  => $capacityInt,
                    'location'  => $form['location'] !== '' ? $form['location'] : null,
                    'status'    => $form['status'],
                ]);

                set_flash('success', 'Examination hall added successfully.');
                redirect('halls/index');
            }
        } catch (Throwable $e) {
            error_log('Add hall error: ' . $e->getMessage());
            $errors[] = safe_db_error_message();
        }
    }
}

$pageTitle = 'Add Examination Hall';
require BASE_PATH . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Add New Examination Hall</h2>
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

        <form method="post" action="<?= e(route_url('halls/add')) ?>">
            <?= csrf_field() ?>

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
                <button type="submit" class="btn btn-primary">Save Hall</button>
                <a href="<?= e(route_url('halls/index')) ?>" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require BASE_PATH . '/includes/footer.php'; ?>
