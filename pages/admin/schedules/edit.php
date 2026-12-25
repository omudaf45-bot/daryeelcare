
<?php
// pages/admin/schedules/edit.php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

// Get schedule ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    flash('error', 'Invalid schedule ID.');
    redirect('/pages/admin/schedules/index.php');
}

// Find existing schedule
$stmt = $pdo->prepare(
    'SELECT * FROM doctor_schedules WHERE id = ?'
);
$stmt->execute([$id]);
$schedule = $stmt->fetch();

if (!$schedule) {
    flash('error', 'Schedule not found.');
    redirect('/pages/admin/schedules/index.php');
}

// Get doctors
$doctors = $pdo->query(
    'SELECT d.id, u.full_name
     FROM doctors d
     JOIN users u ON u.id = d.user_id
     ORDER BY u.full_name'
)->fetchAll();

$days = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];

$errors = [];

$old = [
    'doctor_id' => $schedule['doctor_id'],
    'day_of_week' => $schedule['day_of_week'],
    'start_time' => substr($schedule['start_time'], 0, 5),
    'end_time' => substr($schedule['end_time'], 0, 5),
    'slot_minutes' => $schedule['slot_minutes']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    foreach ($old as $key => $value) {
        $old[$key] = trim($_POST[$key] ?? '');
    }

    $doctorId = (int) $old['doctor_id'];
    $day = (int) $old['day_of_week'];
    $slot = (int) $old['slot_minutes'];

    $doctorIds = array_map(
        'intval',
        array_column($doctors, 'id')
    );

    // Validate doctor
    if (!in_array($doctorId, $doctorIds, true)) {
        $errors[] = 'Please choose a valid doctor.';
    }

    // Validate day
    if (!array_key_exists($day, $days)) {
        $errors[] = 'Please choose a valid working day.';
    }

    // Validate times
    if (
        !preg_match('/^\d{2}:\d{2}$/', $old['start_time']) ||
        !preg_match('/^\d{2}:\d{2}$/', $old['end_time'])
    ) {
        $errors[] = 'Please enter valid start and end times.';
    } elseif ($old['start_time'] >= $old['end_time']) {
        $errors[] = 'The start time must be before the end time.';
    }

    // Validate slot minutes
    if ($slot < 1 || $slot > 127) {
        $errors[] = 'Slot minutes must be between 1 and 127.';
    }

    // Check duplicate schedule, excluding this schedule
    if (
        in_array($doctorId, $doctorIds, true) &&
        array_key_exists($day, $days)
    ) {
        $check = $pdo->prepare(
            'SELECT id FROM doctor_schedules
             WHERE doctor_id = ?
             AND day_of_week = ?
             AND id != ?'
        );
        $check->execute([$doctorId, $day, $id]);

        if ($check->fetch()) {
            $errors[] = 'This doctor already has a schedule for this day.';
        }
    }

    // Update schedule
    if (!$errors) {
        try {
            $update = $pdo->prepare(
                'UPDATE doctor_schedules
                 SET doctor_id = ?,
                     day_of_week = ?,
                     start_time = ?,
                     end_time = ?,
                     slot_minutes = ?
                 WHERE id = ?'
            );

            $update->execute([
                $doctorId,
                $day,
                $old['start_time'],
                $old['end_time'],
                $slot,
                $id
            ]);

            flash('success', 'Doctor schedule was updated successfully.');
            redirect('/pages/admin/schedules/index.php');

        } catch (PDOException $e) {
            $errors[] = 'The schedule could not be updated. Please try again.';
        }
    }
}

$pageTitle = 'Edit schedule';
require __DIR__ . '/../../../includes/header.php';
?>

<div class="page-head">
    <h1>Edit schedule</h1>
</div>

<div class="card form-card">

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>

        <label>Doctor
            <select name="doctor_id" required>
                <option value="">Choose a doctor...</option>

                <?php foreach ($doctors as $doctor): ?>
                    <option
                        value="<?= (int) $doctor['id'] ?>"
                        <?= (int) $old['doctor_id'] === (int) $doctor['id'] ? 'selected' : '' ?>
                    >
                        <?= e($doctor['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Working day
            <select name="day_of_week" required>
                <option value="">Choose a day...</option>

                <?php foreach ($days as $number => $dayName): ?>
                    <option
                        value="<?= $number ?>"
                        <?= (int) $old['day_of_week'] === $number ? 'selected' : '' ?>
                    >
                        <?= e($dayName) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div class="grid2">
            <label>Start time
                <input
                    type="time"
                    name="start_time"
                    value="<?= e($old['start_time']) ?>"
                    required
                >
            </label>

            <label>End time
                <input
                    type="time"
                    name="end_time"
                    value="<?= e($old['end_time']) ?>"
                    required
                >
            </label>
        </div>

        <label>Slot minutes
            <input
                type="number"
                name="slot_minutes"
                min="1"
                max="127"
                value="<?= e($old['slot_minutes']) ?>"
                required
            >
        </label>

        <button class="btn btn-primary" type="submit">
            Update schedule
        </button>

        <a class="btn btn-light" href="index.php">Cancel</a>
    </form>

</div>

<?php require __DIR__ . '/../../../includes/footer.php'; ?>
