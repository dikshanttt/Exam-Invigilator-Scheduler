<?php
/**
 * Edit Teacher
 */

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

$teacherId = (int) ($_GET['id'] ?? $_POST['teacher_id'] ?? 0);
if ($teacherId <= 0) {
    set_flash('error', 'Invalid teacher selected.');
    redirect('teachers/index');
}

$errors = [];
$form = [
    'name'       => '',
    'email'      => '',
    'phone'      => '',
    'department' => '',
    'subject'    => '',
    'status'     => 'Active',
];

try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare(
        'SELECT teacher_id, name, email, phone, department, subject, status
         FROM teachers WHERE teacher_id = :id LIMIT 1'
    );
    $stmt->execute(['id' => $teacherId]);
    $existing = $stmt->fetch();

    if (!$existing) {
        set_flash('error', 'Teacher record not found.');
        redirect('teachers/index');
    }

    $form = [
        'name'       => (string) $existing['name'],
        'email'      => (string) ($existing['email'] ?? ''),
        'phone'      => (string) ($existing['phone'] ?? ''),
        'department' => (string) ($existing['department'] ?? ''),
        'subject'    => (string) $existing['subject'],
        'status'     => (string) $existing['status'],
    ];

    if (is_post()) {
        require_valid_csrf('teachers/index');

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

        if (empty($errors) && $form['email'] !== '') {
            $dupStmt = $pdo->prepare(
                'SELECT teacher_id FROM teachers
                 WHERE LOWER(email) = LOWER(:email) AND teacher_id <> :id LIMIT 1'
            );
            $dupStmt->execute([
                'email' => $form['email'],
                'id'    => $teacherId,
            ]);
            if ($dupStmt->fetch()) {
                $errors[] = 'Another teacher already uses this email address.';
            }
        }

        if (empty($errors)) {
            $updateStmt = $pdo->prepare(
                'UPDATE teachers
                 SET name = :name,
                     email = :email,
                     phone = :phone,
                     department = :department,
                     subject = :subject,
                     status = :status
                 WHERE teacher_id = :id'
            );
            $updateStmt->execute([
                'name'       => $form['name'],
                'email'      => $form['email'] !== '' ? $form['email'] : null,
                'phone'      => $form['phone'] !== '' ? $form['phone'] : null,
                'department' => $form['department'] !== '' ? $form['department'] : null,
                'subject'    => $form['subject'],
                'status'     => $form['status'],
                'id'         => $teacherId,
            ]);

            set_flash('success', 'Teacher details updated successfully.');
            redirect('teachers/index');
        }
    }
} catch (Throwable $e) {
    error_log('Edit teacher error: ' . $e->getMessage());
    $errors[] = safe_db_error_message();
}

$pageTitle = 'Edit Teacher';
require BASE_PATH . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Edit Teacher #<?= e((string) $teacherId) ?></h2>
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

        <form method="post" action="<?= e(route_url('teachers/edit', ['id' => $teacherId])) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="teacher_id" value="<?= e((string) $teacherId) ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label for="name" class="form-label">Teacher Name <span class="required-star">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" maxlength="100" value="<?= e($form['name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="subject" class="form-label">Subject <span class="required-star">*</span></label>
                    <input type="text" id="subject" name="subject" class="form-control" maxlength="100" value="<?= e($form['subject']) ?>" required>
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
                <button type="submit" class="btn btn-primary">Update Teacher</button>
                <a href="<?= e(route_url('teachers/index')) ?>" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require BASE_PATH . '/includes/footer.php'; ?>
