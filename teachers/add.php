<?php
/**
 * Add Teacher
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$form = [
    'name'       => '',
    'email'      => '',
    'phone'      => '',
    'department' => '',
    'subject'    => '',
    'status'     => 'Active',
];
$errors = [];

if (is_post()) {
    require_valid_csrf('teachers/add');

    $form['name'] = trim((string) ($_POST['name'] ?? ''));
    $form['email'] = trim((string) ($_POST['email'] ?? ''));
    $form['phone'] = trim((string) ($_POST['phone'] ?? ''));
    $form['department'] = trim((string) ($_POST['department'] ?? ''));
    $form['subject'] = trim((string) ($_POST['subject'] ?? ''));
    $form['status'] = trim((string) ($_POST['status'] ?? 'Active'));

    if ($form['name'] === '') {
        $errors[] = 'Teacher name is required.';
    } elseif (mb_strlen($form['name']) > 100) {
        $errors[] = 'Teacher name must not exceed 100 characters.';
    }

    if ($form['subject'] === '') {
        $errors[] = 'Subject is required.';
    } elseif (mb_strlen($form['subject']) > 100) {
        $errors[] = 'Subject must not exceed 100 characters.';
    }

    if ($form['email'] !== '') {
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (mb_strlen($form['email']) > 100) {
            $errors[] = 'Email address must not exceed 100 characters.';
        }
    }

    if (mb_strlen($form['phone']) > 20) {
        $errors[] = 'Phone number must not exceed 20 characters.';
    }

    if (mb_strlen($form['department']) > 100) {
        $errors[] = 'Department must not exceed 100 characters.';
    }

    if (!in_array($form['status'], ['Active', 'Inactive'], true)) {
        $errors[] = 'Invalid status selected.';
    }

    if (empty($errors)) {
        try {
            $pdo = get_db_connection();

            if ($form['email'] !== '') {
                $dupStmt = $pdo->prepare('SELECT teacher_id FROM teachers WHERE LOWER(email) = LOWER(:email) LIMIT 1');
                $dupStmt->execute(['email' => $form['email']]);
                if ($dupStmt->fetch()) {
                    $errors[] = 'A teacher with this email address already exists.';
                }
            }

            if (empty($errors)) {
                $insertStmt = $pdo->prepare(
                    'INSERT INTO teachers (name, email, phone, department, subject, status)
                     VALUES (:name, :email, :phone, :department, :subject, :status)'
                );
                $insertStmt->execute([
                    'name'       => $form['name'],
                    'email'      => $form['email'] !== '' ? $form['email'] : null,
                    'phone'      => $form['phone'] !== '' ? $form['phone'] : null,
                    'department' => $form['department'] !== '' ? $form['department'] : null,
                    'subject'    => $form['subject'],
                    'status'     => $form['status'],
                ]);

                set_flash('success', 'Teacher added successfully.');
                redirect('teachers/index');
            }
        } catch (Throwable $e) {
            error_log('Add teacher error: ' . $e->getMessage());
            $errors[] = safe_db_error_message();
        }
    }
}

$pageTitle = 'Add Teacher';
require BASE_PATH . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Add New Teacher</h2>
        <a href="<?= e(route_url('teachers/index')) ?>" class="btn btn-secondary">Back to Teachers</a>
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

        <form method="post" action="<?= e(route_url('teachers/add')) ?>">
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="form-group">
                    <label for="name" class="form-label">Teacher Name <span class="required-star">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" maxlength="100" value="<?= e($form['name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="subject" class="form-label">Subject <span class="required-star">*</span></label>
                    <input type="text" id="subject" name="subject" class="form-control" maxlength="100" value="<?= e($form['subject']) ?>" required>
                    <span class="form-hint">Teachers cannot be assigned to invigilate exams matching their own subject.</span>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" maxlength="100" value="<?= e($form['email']) ?>">
                </div>

                <div class="form-group">
                    <label for="phone" class="form-label">Phone Number</label>
                    <input type="text" id="phone" name="phone" class="form-control" maxlength="20" value="<?= e($form['phone']) ?>">
                </div>

                <div class="form-group">
                    <label for="department" class="form-label">Department</label>
                    <input type="text" id="department" name="department" class="form-control" maxlength="100" value="<?= e($form['department']) ?>">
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
                <button type="submit" class="btn btn-primary">Save Teacher</button>
                <a href="<?= e(route_url('teachers/index')) ?>" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require BASE_PATH . '/includes/footer.php'; ?>
