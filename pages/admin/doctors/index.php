<?php
// pages/admin/doctors/index.php — READ: all doctors, with their department (JOIN)
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

// A doctor's name and phone are in users, the department name is in departments
$doctors = $pdo->query(
    'SELECT d.id, u.full_name, u.phone, u.is_active, d.specialization, dep.name AS department
     FROM doctors d
     JOIN users u         ON u.id = d.user_id
     JOIN departments dep ON dep.id = d.department_id
     ORDER BY u.full_name'
)->fetchAll();

$pageTitle = 'Doctors';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <h1>Doctors</h1>
    <a class="btn btn-primary" href="create.php">+ Add doctor</a>
</div>

<table class="table">
    <tr><th>Name</th><th>Phone</th><th>Department</th><th>Specialization</th><th>Status</th><th></th></tr>
    <?php foreach ($doctors as $d): ?>
        <tr>
            <td><b><?= e($d['full_name']) ?></b></td>
            <td><?= e($d['phone']) ?></td>
            <td><?= e($d['department']) ?></td>
            <td><?= e($d['specialization']) ?></td>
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
                      onsubmit="return confirm('Change the status of this doctor?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                    <button class="btn btn-light btn-sm"><?= $d['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$doctors): ?>
        <tr><td colspan="6" class="muted">No doctors yet. Click "Add doctor".</td></tr>
    <?php endif; ?>
</table>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
