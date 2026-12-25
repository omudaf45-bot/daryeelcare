<?php
// pages/admin/departments/index.php — READ: show all departments in a table
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

// No user input in this query, so query() is safe here
$departments = $pdo->query('SELECT * FROM departments ORDER BY name')->fetchAll();

$pageTitle = 'Departments';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <h1>Departments</h1>
    <a class="btn btn-primary" href="create.php">+ Add department</a>
</div>

<table class="table">
    <tr><th>Name</th><th>Description</th><th>Status</th><th></th></tr>
    <?php foreach ($departments as $d): ?>
        <tr>
            <td><b><?= e($d['name']) ?></b></td>
            <td><?= e($d['description']) ?></td>
            <td>
                <?php if ($d['is_active']): ?>
                    <span class="status on">Active</span>
                <?php else: ?>
                    <span class="status off">Inactive</span>
                <?php endif; ?>
            </td>
            <td class="row-actions">
                <a class="btn btn-light btn-sm" href="edit.php?id=<?= $d['id'] ?>">Edit</a>
                <form method="post" action="toggle.php" class="inline"
                      onsubmit="return confirm('Change the status of this department?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                    <button class="btn btn-light btn-sm"><?= $d['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$departments): ?>
        <tr><td colspan="4" class="muted">No departments yet. Click "Add department".</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
