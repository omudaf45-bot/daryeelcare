
<?php
// pages/admin/schedules/create.php
// ADMIN: Create a doctor's working schedule.

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

// Get active doctors.
$doctors = $pdo->query(
    'SELECT d.id, u.full_name
     FROM doctors d
     JOIN users u ON u.id = d.user_id
     WHERE u.is_active = 1
     ORDER BY u.full_name'
)->fetchAll(PDO::FETCH_ASSOC);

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
    'doctor_id' => '',
    'day_of_week' => '',
    'start_time' => '',
    'end_time' => '',
    'slot_minutes' => '20'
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

    // 1. Validate doctor.
    if (!in_array($doctorId, $doctorIds, true)) {
        $errors[] = 'Please choose a valid doctor.';
    }

    // 2. Validate working day.
    if (!array_key_exists($day, $days)) {
        $errors[] = 'Please choose a valid working day.';
    }

    // 3. Validate start and end times.
    $startTime = $old['start_time'];
    $endTime = $old['end_time'];

    $validStart = preg_match(
        '/^(?:[01]\d|2[0-3]):[0-5]\d$/',
        $startTime
    );

    $validEnd = preg_match(
        '/^(?:[01]\d|2[0-3]):[0-5]\d$/',
        $endTime
    );

    if (!$validStart || !$validEnd) {
        $errors[] = 'Please enter valid start and end times.';
    } else {
        $startMinutes =
            ((int) substr($startTime, 0, 2) * 60) +
            (int) substr($startTime, 3, 2);

        $endMinutes =
            ((int) substr($endTime, 0, 2) * 60) +
            (int) substr($endTime, 3, 2);

        if ($startMinutes >= $endMinutes) {
            $errors[] = 'The start time must be before the end time.';
        }
    }

    // 4. Validate slot length.
    if ($slot < 1 || $slot > 127) {
        $errors[] = 'Slot minutes must be between 1 and 127.';
    }

    // 5. Check for an existing schedule.
    if (
        in_array($doctorId, $doctorIds, true) &&
        array_key_exists($day, $days)
    ) {
        $check = $pdo->prepare(
            'SELECT id
             FROM doctor_schedules
             WHERE doctor_id = ?
               AND day_of_week = ?
             LIMIT 1'
        );

        $check->execute([$doctorId, $day]);

        if ($check->fetch()) {
            $errors[] = 'This doctor already has a schedule for this day.';
        }
    }

    // 6. Save schedule if validation passes.
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO doctor_schedules
                 (doctor_id, day_of_week, start_time, end_time, slot_minutes)
                 VALUES (?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $doctorId,
                $day,
                $startTime,
                $endTime,
                $slot
            ]);

            flash('success', 'Doctor schedule was added successfully.');
            redirect('/pages/admin/schedules/index.php');

        } catch (PDOException $e) {
            $errors[] = 'The schedule could not be saved. Please try again.';
        }
    }
}

$pageTitle = 'Add schedule';
require __DIR__ . '/../../../includes/header.php';
?>

<div class="card form-card">
    <h1>Add schedule</h1>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error">
            <?= e($error) ?>
        </div>
    <?php endforeach; ?>

    <?php if (!$doctors): ?>
        <div class="alert alert-error">
            No active doctors are available. Add or activate a doctor first.
        </div>
    <?php else: ?>

        <form method="post">
            <?= csrf_field() ?>

            <label>Doctor
                <select name="doctor_id" required>
                    <option value="">Choose a doctor...</option>

                    <?php foreach ($doctors as $doctor): ?>
                        <option
                            value="<?= e($doctor['id']) ?>"
                            <?= $old['doctor_id'] == $doctor['id'] ? 'selected' : '' ?>>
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
                            <?= $old['day_of_week'] == $number ? 'selected' : '' ?>>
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
                        required>
                </label>

                <label>End time
                    <input
                        type="time"
                        name="end_time"
                        value="<?= e($old['end_time']) ?>"
                        required>
                </label>
            </div>

            <label>Slot minutes
                <input
                    type="number"
                    name="slot_minutes"
                    min="1"
                    max="127"
                    value="<?= e($old['slot_minutes']) ?>"
                    required>
            </label>

            <button class="btn btn-primary" type="submit">
                Save schedule
            </button>

            <a class="btn btn-light" href="index.php">
                Cancel
            </a>
        </form>

    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../../includes/footer.php'; ?>
