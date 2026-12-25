
<?php
// pages/patient/book.php — PART B · TASK 2
// Patient appointment booking.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

require_role('patient');

$errors = [];
$freeTimes = [];
$schedule = null;

$selectedDepartment = (int) (
    $_POST['department_id'] ?? $_GET['department_id'] ?? 0
);

$selectedDoctor = (int) (
    $_POST['doctor_id'] ?? $_GET['doctor_id'] ?? 0
);

$selectedDate = $_POST['appointment_date']
    ?? $_GET['appointment_date']
    ?? '';

$selectedTime = $_POST['appointment_time'] ?? '';
$reason = trim($_POST['reason'] ?? '');

// Validate appointment date.
function validBookingDate(string $date): bool
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    if (!$parsed || $parsed->format('Y-m-d') !== $date) {
        return false;
    }

    $today = new DateTimeImmutable('today');
    $lastDay = $today->modify('+30 days');

    return $parsed > $today && $parsed <= $lastDay;
}

// Get active departments.
$stmt = $pdo->query(
    "SELECT id, name
     FROM departments
     WHERE is_active = 1
     ORDER BY name"
);

$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get active doctors for the selected department.
$doctors = [];

if ($selectedDepartment > 0) {
    $stmt = $pdo->prepare(
        "SELECT
            d.id,
            d.specialization,
            u.full_name
         FROM doctors AS d
         INNER JOIN users AS u ON u.id = d.user_id
         WHERE d.department_id = ?
         AND u.is_active = 1
         ORDER BY u.full_name"
    );

    $stmt->execute([$selectedDepartment]);
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Check that selected doctor belongs to selected department.
$doctorExists = false;

foreach ($doctors as $doctor) {
    if ((int) $doctor['id'] === $selectedDoctor) {
        $doctorExists = true;
        break;
    }
}

// Handle booking form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_csrf();

    if ($selectedDepartment < 1 || !$doctorExists) {
        $errors[] = 'Please select a valid department and doctor.';
    }

    if (!validBookingDate($selectedDate)) {
        $errors[] = 'Choose a date within the next 30 days.';
    }

    if (
        $selectedTime === '' ||
        !preg_match('/^\d{2}:\d{2}$/', $selectedTime)
    ) {
        $errors[] = 'Please select an available time.';
    }

    if (strlen($reason) > 255) {
        $errors[] = 'The reason must not exceed 255 characters.';
    }

    // Find logged-in patient.
    $stmt = $pdo->prepare(
        'SELECT id FROM patients WHERE user_id = ?'
    );

    $stmt->execute([$_SESSION['user_id']]);
    $patientId = $stmt->fetchColumn();

    if (!$patientId) {
        $errors[] = 'Patient profile not found.';
    }

    // Check doctor's working day.
    if (!$errors) {
        $dayNumber = (int) date('N', strtotime($selectedDate));

        $stmt = $pdo->prepare(
            'SELECT start_time, end_time, slot_minutes
             FROM doctor_schedules
             WHERE doctor_id = ?
             AND day_of_week = ?'
        );

        $stmt->execute([$selectedDoctor, $dayNumber]);
        $schedule = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$schedule) {
            $errors[] = 'This doctor does not work on the selected day.';
        }
    }

    // Check selected time against working hours.
    if (!$errors && $schedule) {
        $start = strtotime($schedule['start_time']);
        $end = strtotime($schedule['end_time']);
        $chosen = strtotime($selectedTime . ':00');
        $interval = (int) $schedule['slot_minutes'] * 60;

        if (
            $interval < 1 ||
            $chosen < $start ||
            $chosen >= $end ||
            (($chosen - $start) % $interval !== 0)
        ) {
            $errors[] = 'The selected time is outside the available working slots.';
        }
    }

    // Appointment must be in the future.
    if (!$errors) {
        $appointmentDateTime = strtotime(
            $selectedDate . ' ' . $selectedTime
        );

        if ($appointmentDateTime <= time()) {
            $errors[] = 'Please select a future appointment time.';
        }
    }

    // Check that the selected slot is not already booked.
    if (!$errors) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM appointments
             WHERE doctor_id = ?
             AND appointment_date = ?
             AND appointment_time = ?
             AND slot_active = 1'
        );

        $stmt->execute([
            $selectedDoctor,
            $selectedDate,
            $selectedTime . ':00'
        ]);

        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'This appointment time has already been taken. Please choose another time.';
        }
    }

    // Save appointment.
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO appointments
                (
                    patient_id,
                    doctor_id,
                    appointment_date,
                    appointment_time,
                    reason,
                    status,
                    slot_active
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $patientId,
                $selectedDoctor,
                $selectedDate,
                $selectedTime . ':00',
                $reason !== '' ? $reason : null,
                'booked',
                1
            ]);

            $pdo->commit();

            flash(
                'success',
                'Your appointment has been booked successfully.'
            );

            redirect('/pages/patient/my-appointments.php');
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e->getCode() === '23000') {
                $errors[] = 'This appointment time has already been taken. Please choose another time.';
            } else {
                $errors[] = 'Something went wrong while booking. Please try again.';
            }
        }
    }
}

// Get available times.
if (
    $selectedDoctor > 0 &&
    $doctorExists &&
    validBookingDate($selectedDate)
) {
    $dayNumber = (int) date('N', strtotime($selectedDate));

    $stmt = $pdo->prepare(
        'SELECT start_time, end_time, slot_minutes
         FROM doctor_schedules
         WHERE doctor_id = ?
         AND day_of_week = ?'
    );

    $stmt->execute([$selectedDoctor, $dayNumber]);
    $schedule = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($schedule) {
        $stmt = $pdo->prepare(
            'SELECT appointment_time
             FROM appointments
             WHERE doctor_id = ?
             AND appointment_date = ?
             AND slot_active = 1'
        );

        $stmt->execute([$selectedDoctor, $selectedDate]);

        $taken = array_map(
            fn($time) => substr($time, 0, 5),
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );

        $time = strtotime($schedule['start_time']);
        $end = strtotime($schedule['end_time']);
        $interval = (int) $schedule['slot_minutes'] * 60;

        if ($interval > 0) {
            while ($time < $end) {
                $slot = date('H:i', $time);

                if (
                    !in_array($slot, $taken, true) &&
                    strtotime($selectedDate . ' ' . $slot) > time()
                ) {
                    $freeTimes[] = $slot;
                }

                $time += $interval;
            }
        }
    }
}

$pageTitle = 'Book an appointment';
require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>Book an appointment</h1>
    <p>Choose your department, doctor and preferred appointment time.</p>
</div>

<div class="card">

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2>1. Find an appointment</h2>

    <form method="GET" action="">

        <div class="form-group">
            <label for="department_id">Department</label>

            <select
                name="department_id"
                id="department_id"
                required
                onchange="document.getElementById('doctor_id').value=''; this.form.submit();"
            >
                <option value="">Choose department</option>

                <?php foreach ($departments as $department): ?>
                    <option
                        value="<?= (int) $department['id'] ?>"
                        <?= $selectedDepartment === (int) $department['id']
                            ? 'selected'
                            : '' ?>
                    >
                        <?= e($department['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="doctor_id">Doctor</label>

            <select
                name="doctor_id"
                id="doctor_id"
                required
                <?= empty($doctors) ? 'disabled' : '' ?>
            >
                <option value="">Choose doctor</option>

                <?php foreach ($doctors as $doctor): ?>
                    <option
                        value="<?= (int) $doctor['id'] ?>"
                        <?= $selectedDoctor === (int) $doctor['id']
                            ? 'selected'
                            : '' ?>
                    >
                        <?= e($doctor['full_name']) ?>
                        <?= !empty($doctor['specialization'])
                            ? ' - ' . e($doctor['specialization'])
                            : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if ($selectedDepartment > 0 && empty($doctors)): ?>
                <p>No active doctors found in this department.</p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="appointment_date">Appointment date</label>

            <input
                type="date"
                name="appointment_date"
                id="appointment_date"
                min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                max="<?= date('Y-m-d', strtotime('+30 days')) ?>"
                value="<?= e($selectedDate) ?>"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary">
            Show free times
        </button>

    </form>

    <hr>

    <h2>2. Available appointment times</h2>

    <?php if ($selectedDoctor > 0 && $selectedDate !== ''): ?>

        <?php if (!$doctorExists || !validBookingDate($selectedDate)): ?>

            <p>Please choose a valid doctor and future date.</p>

        <?php elseif (!$schedule): ?>

            <p>This doctor does not work on the selected day.</p>

        <?php elseif (empty($freeTimes)): ?>

            <p>No available times. Please choose another date.</p>

        <?php else: ?>

            <form method="POST">

                <?= csrf_field() ?>

                <input
                    type="hidden"
                    name="department_id"
                    value="<?= $selectedDepartment ?>"
                >

                <input
                    type="hidden"
                    name="doctor_id"
                    value="<?= $selectedDoctor ?>"
                >

                <input
                    type="hidden"
                    name="appointment_date"
                    value="<?= e($selectedDate) ?>"
                >

                <div class="form-group">
                    <label>Choose an available time</label>

                    <?php foreach ($freeTimes as $slot): ?>
                        <label>
                            <input
                                type="radio"
                                name="appointment_time"
                                value="<?= e($slot) ?>"
                                <?= $selectedTime === $slot ? 'checked' : '' ?>
                                required
                            >
                            <?= e($slot) ?>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="form-group">
                    <label for="reason">Reason for appointment</label>

                    <textarea
                        name="reason"
                        id="reason"
                        maxlength="255"
                        rows="4"
                        placeholder="Write the reason for your visit..."
                    ><?= e($reason) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Confirm appointment
                </button>

            </form>

        <?php endif; ?>

    <?php else: ?>

        <p>Select a department, doctor and date to see available times.</p>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
