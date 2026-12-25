<?php
// pages/admin/doctors/edit.php — UPDATE: change a doctor (users row + doctors row)
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

// 1. Find the doctor by the id in the link: edit.php?id=1
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT d.id, d.user_id, d.department_id, d.specialization, u.full_name, u.phone
     FROM doctors d JOIN users u ON u.id = d.user_id
     WHERE d.id = ?'
);
$stmt->execute([$id]);
$doctor = $stmt->fetch();

if (!$doctor) {
    flash('error', 'Doctor not found.');
    redirect('/pages/admin/doctors/index.php');
}

$departments = $pdo->query('SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name')->fetchAll();

$errors = [];
$old = [   // the form starts with the saved values
    'full_name'      => $doctor['full_name'],
    'phone'          => $doctor['phone'],
    'department_id'  => $doctor['department_id'],
    'specialization' => $doctor['specialization'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($old as $key => $v) {
        $old[$key] = trim($_POST[$key] ?? '');
    }

    // 2. Validate
    if (mb_strlen($old['full_name']) < 3) {
        $errors[] = 'Enter the doctor\'s full name.';
    }
    if (!preg_match('/^0[0-9]{9}$/', $old['phone'])) {
        $errors[] = 'Enter a phone number of 10 digits, starting with 0.';
    }
    if (!in_array((int) $old['department_id'], array_column($departments, 'id'))) {
        $errors[] = 'Choose a department.';
    }
    $check = $pdo->prepare('SELECT id FROM users WHERE phone = ? AND id <> ?');
    $check->execute([$old['phone'], $doctor['user_id']]);
    if ($check->fetch()) {
        $errors[] = 'Another account already uses this phone number.';
    }

    // 3. Save both rows together
    if (!$errors) {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?');
        $stmt->execute([$old['full_name'], $old['phone'], $doctor['user_id']]);

        $stmt = $pdo->prepare('UPDATE doctors SET department_id = ?, specialization = ? WHERE id = ?');
        $stmt->execute([$old['department_id'], $old['specialization'] ?: null, $id]);
        $pdo->commit();

        flash('success', $old['full_name'] . ' was updated.');
        redirect('/pages/admin/doctors/index.php');
    }
}

$pageTitle = 'Edit doctor';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="card form-card">
    <h1>Edit doctor</h1>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>
        <label>Full name
            <input name="full_name" value="<?= e($old['full_name']) ?>" required>
        </label>
        <label>Phone (to log in)
            <input name="phone" value="<?= e($old['phone']) ?>" required>
        </label>
        <label>Department
            <select name="department_id" required>
                <?php foreach ($departments as $dep): ?>
                    <option value="<?= $dep['id'] ?>" <?= $old['department_id'] == $dep['id'] ? 'selected' : '' ?>>
                        <?= e($dep['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Specialization
            <input name="specialization" value="<?= e($old['specialization']) ?>">
        </label>
        <button class="btn btn-primary">Save changes</button>
        <a class="btn btn-light" href="index.php">Cancel</a>
    </form>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
