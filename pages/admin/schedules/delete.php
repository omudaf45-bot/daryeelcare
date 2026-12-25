
<?php
// pages/admin/schedules/delete.php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

// Only POST requests are allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/schedules/index.php');
}

check_csrf();

// Read schedule ID
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    flash('error', 'Invalid schedule ID.');
    redirect('/pages/admin/schedules/index.php');
}

// Check if schedule exists
$check = $pdo->prepare(
    'SELECT id FROM doctor_schedules WHERE id = ?'
);
$check->execute([$id]);

if (!$check->fetch()) {
    flash('error', 'Schedule not found.');
    redirect('/pages/admin/schedules/index.php');
}

// Delete schedule
try {
    $delete = $pdo->prepare(
        'DELETE FROM doctor_schedules WHERE id = ?'
    );

    $delete->execute([$id]);

    flash('success', 'Doctor schedule was deleted successfully.');

} catch (PDOException $e) {
    flash('error', 'Could not delete this schedule. Please try again.');
}

redirect('/pages/admin/schedules/index.php');
