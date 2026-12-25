<?php
// pages/admin/doctors/create.php — CREATE: a doctor = one row in users + one row in doctors
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

// Only active departments can get new doctors (for the drop-down list)
$departments = $pdo->query('SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name')->fetchAll();

$errors = [];
$old = ['full_name' => '', 'phone' => '', 'department_id' => '', 'specialization' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($old as $key => $v) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $password = $_POST['password'] ?? '';

    // 1. Validate
    if (mb_strlen($old['full_name']) < 3) {
        $errors[] = 'Enter the doctor\'s full name.';
    }
    if (!preg_match('/^0[0-9]{9}$/', $old['phone'])) {
        $errors[] = 'Enter a phone number of 10 digits, starting with 0.';
    }
    if (!in_array((int) $old['department_id'], array_column($departments, 'id'))) {
        $errors[] = 'Choose a department.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'The first password must have at least 8 characters.';
    }
    $check = $pdo->prepare('SELECT id FROM users WHERE phone = ?');
    $check->execute([$old['phone']]);
    if ($check->fetch()) {
        $errors[] = 'This phone number already has an account.';
    }

    // 2. Save both rows together (transaction): all or nothing
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('INSERT INTO users (full_name, phone, password_hash, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$old['full_name'], $old['phone'], password_hash($password, PASSWORD_DEFAULT), 'doctor']);
            $userId = $pdo->lastInsertId();

            $stmt = $pdo->prepare('INSERT INTO doctors (user_id, department_id, specialization) VALUES (?, ?, ?)');
            $stmt->execute([$userId, $old['department_id'], $old['specialization'] ?: null]);

            $pdo->commit();
            flash('success', $old['full_name'] . ' was added. He or she can now log in.');
            redirect('/pages/admin/doctors/index.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'The doctor could not be saved. Please try again.';
        }
    }
}

$pageTitle = 'Add doctor';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="card form-card">
    <h1>Add doctor</h1>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>
        <label>Full name
            <input name="full_name" value="<?= e($old['full_name']) ?>" placeholder="e.g. Dr. Hodan Yusuf" required>
        </label>
        <div class="grid2">
            <label>Phone (to log in)
                <input name="phone" value="<?= e($old['phone']) ?>" placeholder="09xxxxxxxx" required>
            </label>
            <label>First password
                <input type="password" name="password" required>
            </label>
        </div>
        <label>Department
            <select name="department_id" required>
                <option value="">Choose…</option>
                <?php foreach ($departments as $dep): ?>
                    <option value="<?= $dep['id'] ?>" <?= $old['department_id'] == $dep['id'] ? 'selected' : '' ?>>
                        <?= e($dep['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Specialization
            <input name="specialization" value="<?= e($old['specialization']) ?>" placeholder="e.g. Children's doctor">
        </label>
        <button class="btn btn-primary">Save</button>
        <a class="btn btn-light" href="index.php">Cancel</a>
    </form>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
