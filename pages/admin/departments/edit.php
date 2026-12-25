<?php
// pages/admin/departments/edit.php — UPDATE: change one department
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

// 1. Which department? The id comes in the link: edit.php?id=3
$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM departments WHERE id = ?');
$stmt->execute([$id]);
$department = $stmt->fetch();

if (!$department) {
    flash('error', 'Department not found.');
    redirect('/pages/admin/departments/index.php');
}

$errors = [];
$name = $department['name'];                 // the form starts with the saved values
$description = $department['description'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // 2. Validate (the name may stay the same, but not copy another department)
    if (mb_strlen($name) < 3) {
        $errors[] = 'Enter a name of at least 3 letters.';
    }
    $check = $pdo->prepare('SELECT id FROM departments WHERE name = ? AND id <> ?');
    $check->execute([$name, $id]);
    if ($check->fetch()) {
        $errors[] = 'Another department already has this name.';
    }

    // 3. Save the changes
    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE departments SET name = ?, description = ? WHERE id = ?');
        $stmt->execute([$name, $description, $id]);
        flash('success', 'Department "' . $name . '" was updated.');
        redirect('/pages/admin/departments/index.php');
    }
}

$pageTitle = 'Edit department';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="card form-card">
    <h1>Edit department</h1>
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>
        <label>Name
            <input name="name" value="<?= e($name) ?>" required>
        </label>
        <label>Description
            <textarea name="description" rows="3"><?= e($description) ?></textarea>
        </label>
        <button class="btn btn-primary">Save changes</button>
        <a class="btn btn-light" href="index.php">Cancel</a>
    </form>
</div>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
