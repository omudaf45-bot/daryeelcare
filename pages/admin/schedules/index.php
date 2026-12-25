
<?php
// pages/admin/schedules/index.php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

// Get all doctor schedules
$stmt = $pdo->query(
    'SELECT
        ds.id,
        u.full_name,
        ds.day_of_week,
        ds.start_time,
        ds.end_time,
        ds.slot_minutes
     FROM doctor_schedules ds
     JOIN doctors d ON d.id = ds.doctor_id
     JOIN users u ON u.id = d.user_id
     ORDER BY u.full_name, ds.day_of_week'
);

$schedules = $stmt->fetchAll();

// Convert day numbers into names
$days = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];

$pageTitle = 'Doctor schedules';
require __DIR__ . '/../../../includes/header.php';
?>

<div class="page-head">
    <h1>Doctor schedules</h1>
    <a href="create.php" class="btn btn-primary">Add schedule</a>
</div>

<div class="card">
    <h2>Working days and hours</h2>

    <?php if (!$schedules): ?>
        <p>No doctor schedules have been added yet.</p>
    <?php else: ?>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Doctor</th>
                        <th>Working day</th>
                        <th>Start time</th>
                        <th>End time</th>
                        <th>Slot minutes</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($schedules as $schedule): ?>
                        <tr>
                            <td><?= e($schedule['full_name']) ?></td>

                            <td>
                                <?= e($days[(int)$schedule['day_of_week']] ?? 'Unknown') ?>
                            </td>

                            <td><?= e(substr($schedule['start_time'], 0, 5)) ?></td>

                            <td><?= e(substr($schedule['end_time'], 0, 5)) ?></td>

                            <td><?= e($schedule['slot_minutes']) ?> minutes</td>

                            <td>
                                <a
                                    href="edit.php?id=<?= (int)$schedule['id'] ?>"
                                    class="btn btn-light"
                                >Edit</a>

                                <form
                                    method="post"
                                    action="delete.php"
                                    style="display:inline;"
                                    onsubmit="return confirm('Are you sure you want to delete this schedule?');"
                                >
                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$schedule['id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-danger"
                                    >Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../../includes/footer.php'; ?>
